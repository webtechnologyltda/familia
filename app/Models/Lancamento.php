<?php

namespace App\Models;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\Cartao\CardReceiptSynchronizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use OwenIt\Auditing\Contracts\Auditable;

class Lancamento extends Model implements Auditable
{
    use Concerns\RedactsSensitiveAuditData, \OwenIt\Auditing\Auditable {
        Concerns\RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }
    use HasFactory;

    protected $fillable = [
        'nome',
        'descricao',
        'comprador',
        'categoria_lancamento_id',
        'estorno_de',
        'data',
        'valor',
        'tipo',
        'status',
        'forma_pagamento',
        'quantidade_parcelas_cartao',
        'comprovante',
        'user_id',
    ];

    protected $casts = [
        'tipo' => TipoLacamento::class,
        'status' => StatusLacamento::class,
        'forma_pagamento' => FormaPagamento::class,
        'comprovante' => 'array',
        'valor' => 'integer',
    ];

    public function scopeCobrancasDeInscricoesHabilitadas(Builder $query): Builder
    {
        return $query->whereNotNull('registration_id')
            ->when(! app(GeneralSettings::class)->equipe_trabalho_habilitada,
                fn (Builder $query) => $query->where('registration_type', (new Campista)->getMorphClass()));
    }

    public function items(): HasMany
    {
        return $this->hasMany(LancamentoItem::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(self::class, 'cobranca_de')->where('status', StatusLacamento::Pago);
    }

    public function paymentOrigin(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cobranca_de');
    }

    public function isPaymentFragment(): bool
    {
        return $this->cobranca_de !== null;
    }

    private function partialAmount(): int
    {
        if (array_key_exists('payments_sum_valor', $this->attributes)) {
            return abs((int) $this->payments_sum_valor);
        }

        return abs((int) ($this->relationLoaded('payments')
            ? $this->payments->sum('valor')
            : $this->payments()->sum('valor')));
    }

    public function hasPartialPayments(): bool
    {
        return $this->partialAmount() > 0;
    }

    public function totalAmount(): int
    {
        return abs($this->valor) + $this->partialAmount();
    }

    public function paidAmount(): int
    {
        return $this->partialAmount() + ($this->status === StatusLacamento::Pago ? abs($this->valor) : 0);
    }

    public function outstandingAmount(): int
    {
        return $this->status === StatusLacamento::Pendente ? abs($this->valor) : 0;
    }

    public function settlementStatus(): ?StatusLacamento
    {
        return $this->status === StatusLacamento::Pendente && $this->hasPartialPayments()
            ? StatusLacamento::Parcial
            : $this->status;
    }

    public function paymentMethodLabel(): string
    {
        return $this->paymentMethods()->map(fn (FormaPagamento $method) => $method->getLabel())->implode(', ')
            ?: 'Não informada';
    }

    /** @return Collection<int, FormaPagamento> */
    public function paymentMethods(): Collection
    {
        $methods = $this->payments->pluck('forma_pagamento');
        if ($this->status === StatusLacamento::Pago) {
            $methods->push($this->forma_pagamento);
        }

        $methods = $methods->filter(fn (?FormaPagamento $method) => $method && $method !== FormaPagamento::NaoPago)->unique()->values();

        return $methods->isEmpty() && $this->forma_pagamento ? collect([$this->forma_pagamento]) : $methods;
    }

    public function scopeWithSettlementStatuses(Builder $query, array $statuses): Builder
    {
        if ($statuses === []) {
            return $query;
        }

        $statuses = array_map(fn ($status) => $status instanceof StatusLacamento ? $status->value : (int) $status, $statuses);
        $pending = in_array(StatusLacamento::Pendente->value, $statuses, true);
        $partial = in_array(StatusLacamento::Parcial->value, $statuses, true);
        $other = array_diff($statuses, [StatusLacamento::Pendente->value, StatusLacamento::Parcial->value]);

        return $query->where(function (Builder $query) use ($other, $pending, $partial): void {
            $query->whereIn('lancamentos.status', $other);
            if ($pending || $partial) {
                $query->orWhere(function (Builder $query) use ($pending, $partial): void {
                    $query->where('lancamentos.status', StatusLacamento::Pendente);
                    if ($pending !== $partial) {
                        $partial ? $query->whereHas('payments') : $query->whereDoesntHave('payments');
                    }
                });
            }
        });
    }

    public function scopeWithCategories(Builder $query, array $ids): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->whereIn('lancamentos.categoria_lancamento_id', $ids)
            ->orWhereHas('items', fn (Builder $items) => $items->whereIn('categoria_lancamento_id', $ids)));
    }

    public function categoryNames(): string
    {
        return $this->items->isEmpty() ? ($this->categoria?->nome ?? 'Sem categoria')
            : $this->items->map(fn (LancamentoItem $item) => $item->categoria?->nome ?? 'Sem categoria')->unique()->implode(', ');
    }

    public function isLinkedCharge(): bool
    {
        return $this->registration_id || $this->estorno_de || $this->cobranca_de;
    }

    public function hasLockedFinancialDetails(): bool
    {
        return $this->isPaymentFragment()
            || $this->estorno_de !== null
            || ($this->registration_id !== null && ! in_array($this->status, [StatusLacamento::Pendente, StatusLacamento::Cancelado], true))
            || $this->hasPartialPayments();
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaLancamento::class, 'categoria_lancamento_id');
    }

    public function recebimentosCartao(): HasMany
    {
        return $this->hasMany(RecebimentoCartao::class)->orderBy('numero_repasse');
    }

    protected static function booted(): void
    {
        static::saving(function (self $entry) {
            if ($entry->cartao_revisao_pendente && $entry->forma_pagamento === FormaPagamento::Cartao) {
                return;
            }
            $details = app(CardReceiptSynchronizer::class)
                ->applyConfigurationDefaults($entry->getAttributes());
            foreach ($details as $key => $value) {
                if (str_contains($key, 'cartao')) {
                    $entry->setAttribute($key, $value);
                }
            }
        });
        static::saved(function (self $entry) {
            if (! $entry->cartao_revisao_pendente) {
                app(CardReceiptSynchronizer::class)->sync($entry);
            }
        });
    }
}
