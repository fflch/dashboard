<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Model;

/** Um MAC alocado numa rede do rede.fflch.usp.br, copiado pelo computadores:sync */
class RedeEquipamento extends Model
{
    protected $table = 'rede_equipamentos';

    protected $fillable = ['mac', 'patrimonio', 'numpat', 'ip', 'vlan', 'rede'];

    protected $casts = ['numpat' => 'integer', 'vlan' => 'integer'];

    /** Endereço do equipamento no rede (busca pelo MAC) */
    public function getUrlAttribute(): ?string
    {
        $base = rtrim((string) config('dashboard.rede_url'), '/');

        return $base ? "{$base}/equipamentos?search=" . urlencode($this->mac) : null;
    }

    /** Patrimônio formatado, se o texto do rede tiver um; senão o próprio texto */
    public function getPatrimonioTextoAttribute(): ?string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : $this->patrimonio;
    }

    /** "70:85:c2:60:42:a5", "70-85-C2-60-42-A5", "7085c26042a5" -> "70:85:C2:60:42:A5"; null se não for um MAC */
    public static function normalizarMac(?string $mac): ?string
    {
        $hex = strtoupper(preg_replace('/[^0-9a-fA-F]/', '', (string) $mac));
        if (strlen($hex) !== 12 || $hex === '000000000000' || $hex === 'FFFFFFFFFFFF') {
            return null;
        }

        return implode(':', str_split($hex, 2));
    }
}
