<?php

namespace App\Models;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Support\Financeiro\Cartao\CardReceiptSynchronizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lancamento extends Model
{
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
            $details = app(CardReceiptSynchronizer::class)
                ->applyConfigurationDefaults($entry->getAttributes());
            foreach ($details as $key => $value) {
                if (str_contains($key, 'cartao')) {
                    $entry->setAttribute($key, $value);
                }
            }
        });
        static::saved(fn (self $entry) => app(CardReceiptSynchronizer::class)->sync($entry));
    }
}
