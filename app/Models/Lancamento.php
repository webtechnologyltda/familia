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
