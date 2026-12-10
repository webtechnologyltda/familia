<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use OwenIt\Auditing\Contracts\Auditable;

class LancamentoItem extends Model implements Auditable
{
    use Concerns\RedactsSensitiveAuditData, \OwenIt\Auditing\Auditable {
        Concerns\RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }

    public $timestamps = false;

    protected $fillable = ['nome', 'valor', 'categoria_lancamento_id', 'campista_id'];

    protected $casts = ['valor' => 'integer', 'valor_original' => 'integer'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaLancamento::class, 'categoria_lancamento_id');
    }

    public function campista(): BelongsTo
    {
        return $this->belongsTo(Campista::class);
    }
}
