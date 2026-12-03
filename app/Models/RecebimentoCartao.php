<?php

namespace App\Models;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use Database\Factories\RecebimentoCartaoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use OwenIt\Auditing\Contracts\Auditable;

class RecebimentoCartao extends Model implements Auditable
{
    use Concerns\RedactsSensitiveAuditData, \OwenIt\Auditing\Auditable {
        Concerns\RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }

    /** @use HasFactory<RecebimentoCartaoFactory> */
    use HasFactory;

    protected $table = 'recebimentos_cartao';

    protected $fillable = ['lancamento_id', 'numero_repasse', 'total_repasses', 'valor', 'previsto_em', 'recebido_em', 'status', 'modo_conciliacao', 'conciliado_por', 'observacao'];

    protected $casts = [
        'numero_repasse' => 'integer',
        'total_repasses' => 'integer',
        'valor' => 'integer',
        'previsto_em' => 'date',
        'recebido_em' => 'datetime',
        'status' => CardReceiptStatus::class,
        'modo_conciliacao' => CardReconciliationMode::class,
    ];

    /** @return BelongsTo<Lancamento, $this> */
    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class);
    }

    /** @return BelongsTo<User, $this> */
    public function conciliadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conciliado_por');
    }
}
