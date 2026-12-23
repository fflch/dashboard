<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Model;

/** Máquina do domínio que não é estação (ex.: antigo controlador): o admin cadastra e ela some de Necessário ação */
class DominioIgnorado extends Model
{
    protected $table = 'dominio_ignorados';

    protected $fillable = ['nome', 'motivo', 'codpes'];

    /** [nome em minúsculas => true], lido uma vez por requisição */
    public static function nomes(): array
    {
        return once(fn () => rescue(fn () => array_flip(self::pluck('nome')->all()), [], false));
    }

    public static function contem(?string $nome): bool
    {
        return $nome !== null && isset(self::nomes()[Patrimonio::chave($nome)]);
    }
}
