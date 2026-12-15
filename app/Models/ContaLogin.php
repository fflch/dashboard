<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pessoa que aparece nos logins das máquinas, com o vínculo do replicado */
class ContaLogin extends Model
{
    protected $table = 'contas_login';

    protected $fillable = ['codpes', 'nome', 'tipo', 'vinculo', 'setor'];

    /** Tipos de acesso de quem entra numa máquina; "generica" é conta que não é número USP (ex.: ti) */
    public const TIPOS = [
        'funcionario' => 'Funcionários',
        'docente' => 'Docentes',
        'estagiario' => 'Estagiários',
        'outro' => 'Outros vínculos',
        'generica' => 'Contas genéricas',
    ];

    /** Singular, para rotular cada pessoa */
    public const TIPO_SINGULAR = [
        'funcionario' => 'Funcionário',
        'docente' => 'Docente',
        'estagiario' => 'Estagiário',
        'outro' => 'Outro vínculo',
        'generica' => 'Conta genérica',
    ];

    /**
     * Tipo e vínculo principal a partir das linhas de LOCALIZAPESSOA de uma pessoa.
     * Ordem: docente ativo, servidor ativo, estagiário; senão "outro" com o primeiro vínculo encontrado.
     *
     * @return array{tipo: string, vinculo: ?string, setor: ?string}
     */
    public static function classificar(array $linhas): array
    {
        $ordem = [
            'docente' => fn ($l) => $l['tipvinext'] === 'Docente',
            'funcionario' => fn ($l) => str_starts_with($l['tipvinext'], 'Servidor') && $l['tipvinext'] !== 'Servidor Aposentado',
            'estagiario' => fn ($l) => $l['tipvinext'] === 'Estagiário',
        ];
        foreach ($ordem as $tipo => $teste) {
            foreach ($linhas as $l) {
                if ($teste($l)) {
                    return ['tipo' => $tipo, 'vinculo' => $l['tipvinext'], 'setor' => $l['nomabvset'] ?: null];
                }
            }
        }
        $l = $linhas[0] ?? null;

        return ['tipo' => 'outro', 'vinculo' => $l['tipvinext'] ?? 'Sem vínculo ativo', 'setor' => ($l['nomabvset'] ?? null) ?: null];
    }
}
