<?php

namespace App\Models;

use App\Models\Concerns\RedactsSensitiveAuditData;
use Database\Factories\TriboFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class Tribo extends Model implements Auditable
{
    /** @use HasFactory<TriboFactory> */
    use HasFactory;

    use \OwenIt\Auditing\Auditable, RedactsSensitiveAuditData {
        RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'cor',
        'cor_hex',
    ];

    /** @return HasMany<Campista, $this> */
    public function campistas(): HasMany
    {
        return $this->hasMany(Campista::class);
    }

    /** @return HasMany<EquipeTrabalho, $this> */
    public function equipeTrabalhos(): HasMany
    {
        return $this->hasMany(EquipeTrabalho::class);
    }
}
