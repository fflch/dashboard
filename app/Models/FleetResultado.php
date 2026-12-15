<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma linha de resultado de um report do Fleet, copiada pelo computadores:sync */
class FleetResultado extends Model
{
    protected $table = 'fleet_resultados';

    protected $fillable = ['report_id', 'report', 'host_id', 'host_name', 'numpat', 'colunas', 'coletado_em'];

    protected $casts = [
        'colunas' => 'array',
        'coletado_em' => 'datetime',
    ];

    public function computador()
    {
        return $this->belongsTo(Computador::class, 'numpat', 'numpat');
    }
}
