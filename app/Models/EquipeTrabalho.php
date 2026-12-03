<?php

namespace App\Models;

use App\Enums\StatusInscricaoEquipeTrabalho;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class EquipeTrabalho extends Model implements Auditable
{
    use Concerns\RedactsSensitiveAuditData, \OwenIt\Auditing\Auditable {
        Concerns\RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }
    use HasFactory;

    protected $table = 'equipe_trabalho';

    protected $fillable = [
        'nome',
        'avatar_url',
        'grupo_equipe_trabalho_id',
        'form_data',
        'descricao',
        'status',
    ];

    protected $casts = [
        'form_data' => 'array',
        'avatar_url' => 'string',
        'status' => StatusInscricaoEquipeTrabalho::class,
    ];

    public function tribo(): BelongsTo
    {
        return $this->belongsTo(Tribo::class);
    }

    public function grupoEquipeTrabalho(): BelongsTo
    {
        return $this->belongsTo(GrupoEquipeTrabalho::class);
    }
}
