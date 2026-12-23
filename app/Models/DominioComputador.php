<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Um objeto computer do domínio samba, copiado pelo computadores:sync */
class DominioComputador extends Model
{
    protected $table = 'dominio_computadores';

    protected $fillable = ['hostname', 'conta', 'numpat', 'ip', 'ip_registrado_em', 'patrimonio_situacao', 'patrimonio_computador', 'patrimonio_descricao',
        'patrimonio_codpes', 'patrimonio_responsavel', 'ultimo_login', 'criado_em', 'sistema_operacional', 'desativado', 'dn'];

    protected $casts = [
        'ultimo_login' => 'datetime',
        'criado_em' => 'datetime',
        'ip_registrado_em' => 'datetime',
        'desativado' => 'boolean',
        'patrimonio_computador' => 'boolean',
    ];

    /** O número do nome existe no patrimônio (só preenchido para os que não são computadores ativos) */
    public function getPatrimonioConhecidoAttribute(): bool
    {
        return $this->patrimonio_situacao !== null;
    }

    /** Ex.: "Baixado", "Ativo, mas não é computador/notebook" */
    public function getPatrimonioSituacaoTextoAttribute(): ?string
    {
        if ($this->patrimonio_situacao === null) {
            return null;
        }
        if ($this->patrimonio_situacao === 'Ativo' && $this->patrimonio_computador === false) {
            return 'Ativo, mas não é computador nem notebook';
        }

        return $this->patrimonio_situacao;
    }

    /** O nome tem o patrimônio de um bem ativo que não é computador nem notebook: o número foi digitado errado */
    public function getOutroBemAttribute(): bool
    {
        return $this->patrimonio_situacao === 'Ativo' && $this->patrimonio_computador === false;
    }

    /** Não identificados: sem patrimônio no nome ou com um patrimônio que não está entre os computadores ativos */
    public function scopeForaDoPatrimonio(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNull('numpat')
            ->orWhereNotIn('numpat', Computador::select('numpat')));
    }

    /** Controladores do domínio (a própria máquina do samba), que ficam na OU Domain Controllers */
    public function getControladorAttribute(): bool
    {
        return stripos((string) $this->dn, 'OU=Domain Controllers,') !== false;
    }

    /** Não é estação: controlador do domínio ou cadastrada pelo admin em DominioIgnorado. Nunca aparece em Necessário ação */
    public function getIgnoradoAttribute(): bool
    {
        return $this->controlador || DominioIgnorado::contem($this->hostname) || DominioIgnorado::contem($this->conta);
    }

    /** Último login há $meses meses ou mais, ou nunca logou */
    public function scopeSemLoginHa(Builder $query, int $meses): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNull('ultimo_login')
            ->orWhere('ultimo_login', '<=', now()->subMonths($meses)));
    }

    /** Patrimônio do próprio nome (conta ou cn), sem o que veio do rede: o que diz se o nome está errado */
    public function getNumpatNomeAttribute(): ?int
    {
        return Patrimonio::normalizar($this->conta, false) ?? Patrimonio::normalizar($this->hostname, false);
    }

    public function getPatrimonioAttribute(): ?string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : null;
    }
}
