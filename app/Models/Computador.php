<?php

namespace App\Models;

use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Computador extends Model
{
    protected $table = 'computadores';

    protected $fillable = [
        'numpat', 'tipo', 'coditmmat', 'codpes', 'responsavel', 'vinculo', 'setor', 'data_aquisicao', 'marca', 'modelo',
        'samba_hostname', 'ultimo_login', 'sistema_operacional', 'antivirus',
    ];

    protected $casts = [
        'data_aquisicao' => 'date',
        'ultimo_login' => 'datetime',
    ];

    /** Códigos de material (coditmmat) de notebooks no patrimônio USP */
    public const ITENS_NOTEBOOK = [
        12513,  // MICROCOMPUTADOR PORTÁTIL (NOTEBOOK)
        162213, // NOTEBOOK
        354384, // NOTEBOOK
    ];

    /** Códigos de material (coditmmat) de computadores de mesa */
    public const ITENS_COMPUTADOR = [
        9300,   // MICROCOMPUTADOR
        45624,  // MICROCOMPUTADOR COMPATÍVEL IBM/PC/AT
        51110,  // MICROCOMPUTADOR COMPATÍVEL IBM-PC
        57100,  // MICROCOMPUTADOR COMPATÍVEL COM MACINTOSH
        354341, // MICROCOMPUTADOR
    ];

    /**
     * Vínculos do responsável, em ordem de prioridade: cada pessoa tem um só (docente vence servidor,
     * ativo vence aposentado). "Outro" é quem não tem vínculo ativo nem aposentadoria na unidade.
     */
    public const VINCULOS = [
        'docente' => 'Docentes',
        'funcionario' => 'Funcionários',
        'aposentado' => 'Aposentados',
        'outro' => 'Outros',
    ];

    public static function tipoDoItem(int $coditmmat): string
    {
        return in_array($coditmmat, self::ITENS_NOTEBOOK) ? 'notebook' : 'computador';
    }

    /** Número de patrimônio no formato usado na USP: 8046589 -> 008.046589 */
    public function getPatrimonioAttribute(): string
    {
        return Patrimonio::formatar($this->numpat);
    }

    /**
     * Fabricante e modelo que o Fleet informa, por patrimônio: [numpat => [fabricante, modelo]]. Report de
     * hardware por cima dos hosts; textos genéricos de placa-mãe ("To Be Filled By O.E.M.") não contam.
     * Lido uma vez por requisição.
     */
    public static function modelosDoFleet(): array
    {
        return once(function () {
            $limpar = function ($texto) {
                $texto = trim((string) $texto);
                return $texto === '' || preg_match('/O\.?E\.?M|filled|system (product|manufacturer)|default string|^none$|^unknown$/i', $texto) ? null : $texto;
            };
            $modelos = [];
            $guardar = function ($numpat, $fabricante, $modelo) use (&$modelos, $limpar) {
                if ($numpat && ($modelo = $limpar($modelo))) {
                    $modelos[$numpat] = [$limpar($fabricante), $modelo];
                }
            };
            foreach (rescue(fn () => FleetHost::whereNotNull('numpat')->whereNotNull('modelo')->get(['numpat', 'fabricante', 'modelo']), collect(), false) as $h) {
                $guardar($h->numpat, $h->fabricante, $h->modelo);
            }
            foreach (rescue(fn () => FleetResultado::where('report', config('dashboard.fleet_report_hardware'))->whereNotNull('numpat')->get(['numpat', 'colunas']), collect(), false) as $r) {
                $guardar($r->numpat, $r->colunas['fabricante'] ?? null, $r->colunas['modelo'] ?? null);
            }

            return $modelos;
        });
    }

    /** Fabricante para mostrar: o do Fleet, quando ele informa o modelo; senão a marca do patrimônio */
    public function getMarcaExibidaAttribute(): ?string
    {
        $fleet = self::modelosDoFleet()[$this->numpat] ?? null;

        return $fleet ? ($fleet[0] ?? $this->marca) : $this->marca;
    }

    /** Modelo para mostrar: o do Fleet, se houver; senão o do patrimônio */
    public function getModeloExibidoAttribute(): ?string
    {
        return (self::modelosDoFleet()[$this->numpat] ?? null)[1] ?? $this->modelo;
    }

    /** "Dell Inc. OptiPlex 7010" (Fleet) ou "DELL OPTIPLEX 7010 MT" (patrimônio); sem nenhum, o tipo */
    public function getEquipamentoAttribute(): string
    {
        return trim(($this->marca_exibida ?? '') . ' ' . ($this->modelo_exibido ?? '')) ?: ucfirst($this->tipo);
    }

    /** Patrimônios que aparecem no Fleet (hosts ou reports) */
    public static function patrimoniosNoFleet(): array
    {
        return once(fn () => FleetResultado::whereNotNull('numpat')->distinct()->pluck('numpat')
            ->merge(rescue(fn () => FleetHost::whereNotNull('numpat')->pluck('numpat'), collect(), false))
            ->unique()->values()->all());
    }

    /**
     * Identificada (conhecida): sabemos que está em uso porque tem registro de login no domínio ou está no Fleet.
     * Estar só cadastrada no rede não conta.
     */
    public function scopeIdentificado($query)
    {
        return $query->where(fn ($q) => $q->whereNotNull('ultimo_login')->orWhereIn('numpat', self::patrimoniosNoFleet()));
    }

    /** Idade em anos completos desde a aquisição */
    public function getIdadeAttribute(): ?int
    {
        return $this->data_aquisicao ? (int) $this->data_aquisicao->diffInYears(now()) : null;
    }

    public function getIdadeTextoAttribute(): string
    {
        return match (true) {
            $this->idade === null => '—',
            $this->idade < 1 => 'menos de 1 ano',
            $this->idade === 1 => '1 ano',
            default => "{$this->idade} anos",
        };
    }

    public function getSemAntivirusAttribute(): bool
    {
        return $this->antivirus === null;
    }

    public function getSemLoginAttribute(): bool
    {
        return $this->ultimo_login === null;
    }

    /** Windows sem atualizações de segurança da Microsoft (o 10 perdeu o suporte em 14/10/2025) */
    public const SO_SEM_SUPORTE = ['Windows XP', 'Windows Vista', 'Windows 7', 'Windows 8', 'Windows 8.1', 'Windows 10'];

    public function getSoSemSuporteAttribute(): bool
    {
        $so = (string) $this->sistema_operacional;
        foreach (self::SO_SEM_SUPORTE as $versao) {
            if ($so === $versao || str_starts_with($so, "{$versao} ")) {
                return true;
            }
        }
        return false;
    }

    /** Filtra pelos sistemas sem suporte (mesma regra de so_sem_suporte) */
    public function scopeSoSemSuporte($query)
    {
        return $query->where(function ($q) {
            foreach (self::SO_SEM_SUPORTE as $versao) {
                $q->orWhere('sistema_operacional', $versao)->orWhere('sistema_operacional', 'like', "{$versao} %");
            }
        });
    }

    /** Tem antivírus e já logou no domínio: equipamento realmente em uso */
    public function getEmUsoAttribute(): bool
    {
        return !$this->sem_antivirus && !$this->sem_login;
    }

    /** Nem antivírus nem login no domínio da FFLCH: provavelmente fora de uso ou fora do controle */
    public function getSemControleAttribute(): bool
    {
        return $this->sem_antivirus && $this->sem_login;
    }
}
