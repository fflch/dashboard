<?php

namespace App\Models;

use App\Support\LoginsFleet;
use App\Support\Patrimonio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Um login numa máquina, guardado para sempre a partir dos reports do Fleet */
class Login extends Model
{
    protected $table = 'logins';

    protected $fillable = ['codpes', 'usuario', 'host_id', 'host_name', 'numpat', 'login_em', 'tipo', 'origem'];

    protected $casts = ['login_em' => 'datetime'];

    /**
     * De onde veio o login, pelas colunas do report: [origem => [coluna do usuário, coluna do horário]].
     * evento = log de segurança do Windows (todos os logins); sessao e registro só trazem o último de
     * cada máquina, mas cobrem as que o Fleet cortou do report de eventos.
     */
    public const ORIGENS = [
        'evento' => ['username', 'login'],
        'sessao' => ['ultimo_usuario', 'ultimo_login'],
        'registro' => ['username', 'ultimo_login'],
    ];

    /**
     * Tipos de evento que são alguém entrando de fato na máquina. "Local (cache)" fica de fora: o
     * Windows também o registra sozinho, com a sessão já aberta (ex.: a pessoa foi embora e deixou o
     * computador ligado), então não indica presença.
     */
    public const TIPOS_REAIS = ['Local', 'Remoto (RDP)'];

    /** Fontes diferentes marcam o mesmo login com alguns segundos ou minutos de diferença */
    private const TOLERANCIA_SEGUNDOS = 300;

    /**
     * Acrescenta ao histórico os logins de um report do Fleet, ignorando os já guardados.
     * Reports sem colunas de login não acrescentam nada.
     *
     * @param  array  $resultados  "results" da API: [[host_id, host_name, columns => [...]], ...]
     * @return int quantos eram novos
     */
    public static function registrar(array $resultados): int
    {
        $agora = now();
        $linhas = [];
        foreach ($resultados as $r) {
            $colunas = $r['columns'] ?? [];
            foreach (self::ORIGENS as $origem => [$colunaUsuario, $colunaQuando]) {
                $usuario = trim((string) ($colunas[$colunaUsuario] ?? ''));
                $quando = (string) ($colunas[$colunaQuando] ?? '');
                if ($usuario === '' || !Carbon::canBeCreatedFromFormat($quando, 'Y-m-d H:i:s')) {
                    continue;
                }
                $linhas[] = [
                    'codpes' => LoginsFleet::codpes($usuario),
                    'usuario' => mb_substr($usuario, 0, 150),
                    'host_id' => (int) $r['host_id'],
                    'host_name' => mb_substr($r['host_name'], 0, 100),
                    'numpat' => Patrimonio::normalizar($r['host_name']),
                    'login_em' => $quando,
                    'tipo' => $colunas['tipo'] ?? null,
                    'origem' => $origem,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        $novos = 0;
        foreach (array_chunk($linhas, 300) as $lote) {
            $novos += self::insertOrIgnore($lote);
        }

        return $novos;
    }

    /**
     * Recalcula o patrimônio guardado nos logins com a regra atual de Patrimonio::normalizar (o histórico
     * guarda o número de quando o login entrou). Só mexe nos nomes de máquina cujo número mudou.
     *
     * @return int quantos logins foram corrigidos
     */
    public static function corrigirPatrimonios(): int
    {
        $corrigidos = 0;
        foreach (self::select('host_name', 'numpat')->distinct()->get() as $l) {
            $numpat = Patrimonio::normalizar($l->host_name);
            if ($numpat !== $l->numpat) {
                $corrigidos += self::where('host_name', $l->host_name)
                    ->where(fn ($q) => $l->numpat === null ? $q->whereNull('numpat') : $q->where('numpat', $l->numpat))
                    ->update(['numpat' => $numpat]);
            }
        }

        return $corrigidos;
    }

    /**
     * Tira as repetições do mesmo login vindo de fontes diferentes: os eventos ficam sempre; os das
     * outras fontes só se não houver outro da mesma conta e máquina em volta do mesmo horário.
     *
     * @param  Collection<int, Login>  $logins
     * @return Collection<int, Login> em ordem de horário
     */
    public static function semRepeticoes(Collection $logins): Collection
    {
        $prioridade = array_flip(array_keys(self::ORIGENS));
        $aceitos = [];

        return $logins->sortBy(fn ($l) => $prioridade[$l->origem])
            ->filter(function ($l) use (&$aceitos) {
                $chave = mb_strtolower($l->usuario . '|' . $l->host_name);
                $segundos = $l->login_em->getTimestamp();
                if ($l->origem !== 'evento') {
                    foreach ($aceitos[$chave] ?? [] as $outro) {
                        if (abs($outro - $segundos) <= self::TOLERANCIA_SEGUNDOS) {
                            return false;
                        }
                    }
                }
                $aceitos[$chave][] = $segundos;

                return true;
            })
            ->sortBy('login_em')
            ->values();
    }

    /**
     * Só logins reais: eventos do log do Windows de quem entrou na máquina (local ou RDP). Ficam de fora
     * os de cache e o "último login" informado pela máquina (sessão e registro), que se repete a cada
     * coleta enquanto a sessão continua aberta. Tudo continua guardado na tabela.
     */
    public function scopeReais(Builder $query): Builder
    {
        return $query->where('origem', 'evento')->whereIn('tipo', self::TIPOS_REAIS);
    }

    /** Patrimônio formatado ou, se o nome da máquina não tiver um, o próprio nome */
    public function getMaquinaAttribute(): string
    {
        return $this->numpat ? Patrimonio::formatar($this->numpat) : $this->host_name;
    }

    public function getTipoTextoAttribute(): string
    {
        return $this->tipo ?? 'Último login da máquina';
    }
}
