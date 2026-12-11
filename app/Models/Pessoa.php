<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pessoa extends Model
{
    protected $fillable = ['codpes', 'nome', 'vinculo', 'setor', 'funcao'];

    public function computadores()
    {
        return $this->hasMany(Computador::class, 'codpes', 'codpes');
    }
}
