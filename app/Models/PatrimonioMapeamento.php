<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Model;

/** Nome de máquina -> patrimônio, cadastrado pelo admin ou descoberto pelo sync (veja Patrimonio::normalizar) */
class PatrimonioMapeamento extends Model
{
    protected $table = 'patrimonio_mapeamentos';

    protected $fillable = ['nome', 'numpat', 'origem', 'observacao', 'codpes', 'verificado_em'];

    protected $casts = ['verificado_em' => 'datetime'];

    public function getPatrimonioAttribute(): ?string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : null;
    }
}
