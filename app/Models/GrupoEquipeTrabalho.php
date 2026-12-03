<?php

namespace App\Models;

use App\Models\Concerns\RedactsSensitiveAuditData;
use Database\Factories\GrupoEquipeTrabalhoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class GrupoEquipeTrabalho extends Model implements Auditable
{
    /** @use HasFactory<GrupoEquipeTrabalhoFactory> */
    use HasFactory;

    use \OwenIt\Auditing\Auditable, RedactsSensitiveAuditData {
        RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }
    use SoftDeletes;

    protected $table = 'grupo_equipe_trabalhos';

    protected $fillable = [
        'nome',
        'image_path',
        'is_equipe_externa',
    ];

    protected $casts = [
        'is_equipe_externa' => 'boolean',
    ];

    public function isServo(): bool
    {
        return Str::of($this->nome)->lower()->contains('servo');
    }

    /**
     * @param  Builder<GrupoEquipeTrabalho>  $query
     * @return Builder<GrupoEquipeTrabalho>
     */
    public function scopeServos(Builder $query): Builder
    {
        return $query->where('nome', 'like', '%Servo%');
    }

    /** @return HasMany<EquipeTrabalho, $this> */
    public function equipeTrabalhos(): HasMany
    {
        return $this->hasMany(EquipeTrabalho::class);
    }
}
