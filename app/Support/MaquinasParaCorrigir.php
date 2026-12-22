<?php

namespace App\Support;

use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\DominioComputador;
use App\Models\FleetHost;
use App\Models\FleetResultado;
use App\Models\Login;
use App\Models\Pessoa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Máquinas cujo nome não é um patrimônio ativo (aba "Necessário ação"):
 * - as do Fleet: estão no domínio com o nome errado e precisam ser renomeadas na própria máquina;
 * - as do domínio samba que nem estão no Fleet: candidatas a sair do domínio.
 * O controlador do domínio nunca aparece.
 */
class MaquinasParaCorrigir
{
    /** Grupos, na ordem em que aparecem */
    public const GRUPOS = [
        'pessoa' => 'Usadas por pessoas',
        'generica' => 'Só com contas genéricas',
        'sem_login' => 'No Fleet, sem login registrado',
        'repetida' => 'Conta repetida no domínio: a mesma máquina tem outra conta, mais recente; candidatas a sair do domínio',
        'dominio_conhecido' => 'Só no domínio, com patrimônio conhecido (baixado ou que não é computador): candidatas a sair do domínio',
        'dominio' => 'Só no domínio, sem patrimônio válido no nome: candidatas a sair do domínio',
    ];

    /** Quantas são, sem calcular quem usou cada uma (para o número da aba) */
    public static function contar(): int
    {
        return self::maquinas()->count();
    }

    /**
     * As máquinas com quem usou cada uma, das usadas por pessoas para as só do domínio.
     *
     * @return Collection<int, object{nome: string, fleet: ?object, dominio: ?DominioComputador, numpat: ?int,
     *   redes: array, usuarios: array, ultimo: ?string, grupo: string}>
     */
    public static function listar(): Collection
    {
        $maquinas = self::maquinas();
        self::anexarRedes($maquinas);
        self::anexarPatrimonioDoRede($maquinas);
        self::anexarUsuarios($maquinas);

        $ordem = array_flip(array_keys(self::GRUPOS));

        return $maquinas
            ->sort(function ($a, $b) use ($ordem) {
                if ($a->grupo !== $b->grupo) {
                    return $ordem[$a->grupo] <=> $ordem[$b->grupo];
                }
                // só no domínio: nunca logou primeiro, depois o login mais antigo (como na aba do domínio)
                if (in_array($a->grupo, ['repetida', 'dominio_conhecido', 'dominio'])) {
                    return [(string) $a->dominio->ultimo_login, $a->nome] <=> [(string) $b->dominio->ultimo_login, $b->nome];
                }
                // as demais: uso mais recente primeiro
                return [(string) $b->ultimo, $a->nome] <=> [(string) $a->ultimo, $b->nome];
            })
            ->values();
    }

    /** Máquinas do Fleet e do domínio sem patrimônio ativo no nome, sem quem usou */
    private static function maquinas(): Collection
    {
        $ativos = array_flip(Computador::pluck('numpat')->all());
        $valido = fn ($numpat) => $numpat && isset($ativos[(int) $numpat]);

        // Domínio, indexado pelos nomes (cn e conta) em minúsculas
        $dominio = DominioComputador::all();
        $porNome = [];
        foreach ($dominio as $d) {
            $porNome[mb_strtolower($d->hostname)] ??= $d;
            $porNome[mb_strtolower($d->conta)] ??= $d;
        }

        // Hosts do Fleet: os cadastrados e, se a tabela ainda estiver vazia, os que aparecem nos reports
        $hosts = [];
        if (Schema::hasTable('fleet_hosts')) {
            foreach (FleetHost::all() as $h) {
                // o patrimônio do próprio nome: o guardado em numpat pode ter vindo do rede (MAC), e o nome continua errado
                $hosts[$h->host_id] = (object) ['host_id' => $h->host_id, 'nome' => $h->nome, 'numpat' => Patrimonio::normalizar($h->nome, false), 'host' => $h];
            }
        }
        $vistos = array_flip(array_map(fn ($h) => mb_strtolower($h->nome), $hosts));
        foreach (FleetResultado::select('host_id', 'host_name', 'numpat')->distinct()->get() as $r) {
            // host apagado e cadastrado de novo no Fleet fica com outro id: vale o cadastrado
            if (isset($hosts[$r->host_id]) || isset($vistos[mb_strtolower($r->host_name)])) {
                continue;
            }
            $vistos[mb_strtolower($r->host_name)] = true;
            $hosts[$r->host_id] = (object) ['host_id' => $r->host_id, 'nome' => $r->host_name, 'numpat' => Patrimonio::normalizar($r->host_name, false), 'host' => null];
        }

        $maquinas = collect();
        $noFleet = []; // ids das máquinas do domínio que já entraram pelo Fleet
        foreach ($hosts as $h) {
            $nomes = array_filter([$h->nome, $h->host?->computer_name, $h->host ? strtok($h->host->hostname, '.') : null]);
            $d = null;
            foreach ($nomes as $nome) {
                $d ??= $porNome[mb_strtolower($nome)] ?? null;
            }
            if ($d) {
                $noFleet[$d->id] = true;
            }
            if ($valido($h->numpat) || $d?->controlador) {
                continue;
            }
            $maquinas->push((object) [
                'nome' => $h->nome,
                'fleet' => $h,
                'dominio' => $d,
                'numpat' => $h->numpat,
                'redes' => [],
                'usuarios' => [],
                'ultimo' => null,
                'grupo' => 'sem_login',
            ]);
        }

        // Mesma máquina (patrimônio ativo) com mais de uma conta no domínio: fica a que está no Fleet ou, se
        // nenhuma estiver, a de login mais recente; as outras são repetidas
        $repetidas = [];
        $grupos = $dominio->filter(fn ($d) => $valido($d->numpat_nome) && !$d->controlador)->groupBy(fn ($d) => $d->numpat_nome)->filter(fn ($g) => $g->count() > 1);
        foreach ($grupos as $doPatrimonio) {
            $principal = $doPatrimonio->sortByDesc(fn ($d) => [isset($noFleet[$d->id]), (string) $d->ultimo_login, (string) $d->criado_em])->first();
            foreach ($doPatrimonio as $d) {
                if ($d->id !== $principal->id && !isset($noFleet[$d->id])) {
                    $repetidas[$d->id] = $principal;
                }
            }
        }
        $responsaveis = Computador::whereIn('numpat', $dominio->whereIn('id', array_keys($repetidas))->map(fn ($d) => $d->numpat_nome))->get()->keyBy('numpat');

        foreach ($dominio as $d) {
            if (isset($repetidas[$d->id])) {
                $maquinas->push((object) [
                    'nome' => $d->hostname,
                    'fleet' => null,
                    'dominio' => $d,
                    'numpat' => $d->numpat_nome,
                    'outra' => $repetidas[$d->id],
                    // a conta que fica também não está no Fleet: a máquina vai para "Com login no domínio, mas fora do Fleet"
                    'outra_sem_fleet' => !isset($noFleet[$repetidas[$d->id]->id]),
                    'computador' => $responsaveis[$d->numpat_nome] ?? null,
                    'redes' => [],
                    'usuarios' => [],
                    'ultimo' => null,
                    'grupo' => 'repetida',
                ]);
                continue;
            }
            if (isset($noFleet[$d->id]) || $d->controlador || $valido($d->numpat_nome)) {
                continue;
            }
            $maquinas->push((object) [
                'nome' => $d->hostname,
                'fleet' => null,
                'dominio' => $d,
                'numpat' => $d->numpat_nome,
                'redes' => [],
                'usuarios' => [],
                'ultimo' => null,
                'grupo' => 'dominio',
            ]);
        }

        return $maquinas;
    }

    /**
     * O que o rede.fflch.usp.br diz de cada máquina (PatrimonioNaRede): $m->rede = null ou o objeto de lá, com
     * numpat_rede (o patrimônio, se o MAC ou o IP estiver lá com um só computador ativo), achados e situacao.
     * Também traz o computador desse patrimônio ($m->computador_rede) e, para as só do domínio, o IP do DNS.
     */
    private static function anexarPatrimonioDoRede(Collection $maquinas): void
    {
        $doRede = rescue(fn () => PatrimonioNaRede::maquinas(), collect(), false);
        $porHost = $doRede->filter(fn ($r) => $r->fleet)->keyBy(fn ($r) => $r->fleet->host_id);
        $porDominio = $doRede->filter(fn ($r) => !$r->fleet && $r->dominio)->keyBy(fn ($r) => $r->dominio->id);
        $computadores = Computador::whereIn('numpat', $doRede->pluck('numpat_rede')->filter()->unique())->get()->keyBy('numpat');

        foreach ($maquinas as $m) {
            $m->rede = $m->fleet ? ($porHost[$m->fleet->host_id] ?? null) : ($m->dominio ? ($porDominio[$m->dominio->id] ?? null) : null);
            $m->computador_rede = $m->rede?->numpat_rede ? ($computadores[$m->rede->numpat_rede] ?? null) : null;
            if (!$m->fleet && $m->dominio?->ip && !$m->redes) {
                $m->redes = [['ip' => $m->dominio->ip, 'mac' => null, 'dns' => true]];
            }
        }
    }

    /** IPs e MACs das máquinas do Fleet: do report de rede (todas as placas) ou, se faltar, os do host */
    private static function anexarRedes(Collection $maquinas): void
    {
        $ids = $maquinas->pluck('fleet.host_id')->filter()->all();
        $doReport = FleetResultado::where('report', config('dashboard.fleet_report_rede'))
            ->whereIn('host_id', $ids)->get()->groupBy('host_id');

        foreach ($maquinas as $m) {
            if (!$m->fleet) {
                continue;
            }
            $redes = [];
            foreach ($doReport[$m->fleet->host_id] ?? [] as $r) {
                $ip = trim((string) ($r->colunas['ip'] ?? ''));
                $mac = trim((string) ($r->colunas['mac'] ?? ''));
                if ($ip !== '' || $mac !== '') {
                    $redes["{$ip}|{$mac}"] = ['ip' => $ip ?: null, 'mac' => $mac ?: null];
                }
            }
            if (!$redes && ($m->fleet->host?->ip || $m->fleet->host?->mac)) {
                $redes[] = ['ip' => $m->fleet->host->ip, 'mac' => $m->fleet->host->mac];
            }
            $m->redes = array_values($redes);
        }
    }

    /**
     * Quem entrou em cada máquina, pelo histórico de logins (todas as origens: aqui interessa saber
     * quem usa, não a hora exata): [codpes ou conta genérica => [logins, ultimo, nome, tipo, vinculo, setor]],
     * pessoas primeiro, quem mais entrou primeiro. Define também o grupo e o último login da máquina.
     */
    private static function anexarUsuarios(Collection $maquinas): void
    {
        // nomes pelos quais a máquina pode aparecer nos logins
        $nomesDe = fn ($m) => array_unique(array_filter([
            $m->nome, $m->dominio?->hostname, $m->dominio?->conta, $m->fleet?->host?->computer_name,
        ]));
        $nomes = $maquinas->flatMap(fn ($m) => collect($nomesDe($m))->flatMap(fn ($n) => [$n, mb_strtoupper($n), mb_strtolower($n)]))
            ->unique()->values();

        $logins = collect();
        foreach ($nomes->chunk(500) as $lote) {
            $logins = $logins->concat(Login::whereIn('host_name', $lote->all())->get(['codpes', 'usuario', 'host_name', 'login_em']));
        }
        $logins = $logins->groupBy(fn ($l) => mb_strtolower($l->host_name));

        $codpes = $logins->flatten()->pluck('codpes')->filter()->unique()->values();
        $contas = ContaLogin::whereIn('codpes', $codpes)->get()->keyBy('codpes');
        $pessoas = Pessoa::whereIn('codpes', $codpes)->get()->keyBy('codpes');

        foreach ($maquinas as $m) {
            $vistos = [];
            $usuarios = [];
            foreach ($nomesDe($m) as $nome) {
                foreach ($logins[mb_strtolower($nome)] ?? [] as $l) {
                    $quem = $l->codpes ? (int) $l->codpes : LoginsFleet::conta($l->usuario);
                    $quando = $l->login_em->format('Y-m-d H:i:s');
                    if ($quem === '' || isset($vistos[$quem][$quando])) {
                        continue;
                    }
                    $vistos[$quem][$quando] = true;
                    $usuarios[$quem] ??= ['logins' => 0, 'ultimo' => null];
                    $usuarios[$quem]['logins']++;
                    $usuarios[$quem]['ultimo'] = max($usuarios[$quem]['ultimo'], $quando);
                }
            }

            foreach ($usuarios as $quem => &$u) {
                if (is_int($quem)) {
                    $conta = $contas[$quem] ?? null;
                    $pessoa = $pessoas[$quem] ?? null;
                    $u += [
                        'nome' => $conta?->nome ?? $pessoa?->nome ?? (string) $quem,
                        'tipo' => $conta?->tipo ?? match ($pessoa?->vinculo) {
                            'docente' => 'docente', 'funcionario' => 'funcionario', default => 'outro',
                        },
                        'vinculo' => $conta?->vinculo,
                        'setor' => $conta?->setor ?? $pessoa?->setor,
                    ];
                } else {
                    $u += ['nome' => $quem, 'tipo' => 'generica', 'vinculo' => null, 'setor' => null];
                }
            }
            unset($u);
            uksort($usuarios, fn ($a, $b) => [is_string($a), -$usuarios[$a]['logins']] <=> [is_string($b), -$usuarios[$b]['logins']]);

            $m->usuarios = $usuarios;
            $m->ultimo = $usuarios ? max(array_column($usuarios, 'ultimo')) : null;
            $m->grupo = match (true) {
                $m->grupo === 'repetida' => 'repetida',
                (bool) array_filter(array_keys($usuarios), 'is_int') => 'pessoa',
                (bool) $usuarios => 'generica',
                (bool) $m->fleet => 'sem_login',
                default => $m->dominio?->patrimonio_conhecido ? 'dominio_conhecido' : 'dominio',
            };
        }
    }
}
