<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Um objeto computer do domínio samba, copiado pelo computadores:sync */
class DominioComputador extends Model
{
    protected $table = 'dominio_computadores';

    protected $fillable = ['hostname', 'conta', 'numpat', 'ultimo_login', 'criado_em', 'sistema_operacional', 'desativado', 'dn'];

    protected $casts = [
        'ultimo_login' => 'datetime',
        'criado_em' => 'datetime',
        'desativado' => 'boolean',
    ];

    /** Não identificados: sem patrimônio no nome ou com um patrimônio que não está entre os computadores ativos */
    public function scopeForaDoPatrimonio(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNull('numpat')
            ->orWhereNotIn('numpat', Computador::select('numpat')));
    }

    /** Último login há $meses meses ou mais, ou nunca logou */
    public function scopeSemLoginHa(Builder $query, int $meses): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNull('ultimo_login')
            ->orWhere('ultimo_login', '<=', now()->subMonths($meses)));
    }

    public function getPatrimonioAttribute(): ?string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : null;
    }
}
