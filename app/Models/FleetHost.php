<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um host cadastrado no Fleet, copiado pelo computadores:sync */
class FleetHost extends Model
{
    protected $table = 'fleet_hosts';

    protected $fillable = [
        'host_id', 'hostname', 'display_name', 'computer_name', 'numpat', 'ip', 'mac', 'status', 'visto_em',
        'sistema', 'fabricante', 'modelo', 'serial', 'dados',
    ];

    protected $casts = [
        'dados' => 'array',
        'visto_em' => 'datetime',
    ];

    /** Nome usado nos reports do Fleet (host_name): o display_name ou o hostname sem o domínio */
    public function getNomeAttribute(): string
    {
        return $this->display_name ?: strtok($this->hostname, '.');
    }
}
