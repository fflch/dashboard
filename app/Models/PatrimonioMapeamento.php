<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Model;

/** Nome de máquina -> patrimônio, cadastrado pelo admin ou descoberto pelo sync (veja Patrimonio::normalizar) */
class PatrimonioMapeamento extends Model
{
    protected $table = 'patrimonio_mapeamentos';

    /**
     * Descoberto pelo sync no rede.fflch.usp.br: o MAC (ou o IP) da máquina está cadastrado lá com um computador
     * ativo e o nome dela não tem um. Refeito a cada sync; nunca passa por cima do manual nem do automático resolvido.
     */
    public const ORIGEM_REDE = 'rede';

    protected $fillable = ['nome', 'numpat', 'origem', 'observacao', 'codpes', 'verificado_em'];

    protected $casts = ['verificado_em' => 'datetime'];

    public function getPatrimonioAttribute(): ?string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : null;
    }
}
