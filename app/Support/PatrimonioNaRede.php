<?php

namespace App\Support;

use App\Models\Computador;
use App\Models\DominioComputador;
use App\Models\FleetHost;
use App\Models\FleetResultado;
use App\Models\RedeEquipamento;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Cruza as máquinas (Fleet e domínio samba) com o cadastro do rede.fflch.usp.br, onde cada MAC tem um patrimônio
 * e um IP reservado:
 * - pelo MAC da máquina (Fleet: o principal e os do report de rede);
 * - se nenhum MAC estiver no rede, pelo IP (Fleet) ou pelo IP que a máquina registrou no DNS do domínio (só as que
 *   não estão no Fleet). O IP é uma pista mais fraca: a máquina pode estar com IP fixo, ou o registro no DNS ser antigo.
 *
 * Situações (veja SITUACOES): o nome não tem patrimônio ativo e o rede tem um (resolvido: o sync passa a usar o
 * do rede em todo o dashboard, menos em Necessário ação, onde o nome continua errado); ou o nome e o rede não
 * batem (inconsistências, para investigar).
 */
class PatrimonioNaRede
{
    /** Situações das inconsistências, na ordem da página */
    public const SITUACOES = [
        'conflito' => 'Nome com um patrimônio, rede com outro',
        'rede_sem_patrimonio' => 'Nome com patrimônio ativo, mas no rede sem patrimônio de computador ativo',
        'ambiguo' => 'Sem patrimônio ativo no nome, e o rede tem mais de um para a máquina',
        'nenhum' => 'Nem o nome nem o rede têm patrimônio de computador ativo',
    ];

    /** Registro no DNS mais antigo que isso não serve de pista */
    private const DIAS_DNS = 180;

    /**
     * Máquinas com o MAC ou o IP no rede, com o que foi achado lá.
     *
     * @return Collection<int, object{nome: string, nomes: array<int, string>, fleet: ?FleetHost,
     *   dominio: ?DominioComputador, numpat_nome: ?int, nome_valido: bool, achados: array, numpat_rede: ?int,
     *   situacao: string}>  situacao: resolvido, ok ou uma de SITUACOES
     */
    public static function maquinas(): Collection
    {
        if (!Schema::hasTable('rede_equipamentos')) {
            return collect();
        }
        $rede = RedeEquipamento::all();
        if ($rede->isEmpty()) {
            return collect();
        }
        $porMac = $rede->groupBy('mac');
        $porIp = $rede->whereNotNull('ip')->groupBy('ip');

        $maquinas = collect();
        foreach (self::candidatas() as $m) {
            $achados = [];
            foreach ($m->macs as $mac) {
                foreach ($porMac[$mac] ?? [] as $r) {
                    $achados[$r->id] = self::achado($r, 'mac');
                }
            }
            if (!$achados) {
                foreach ($m->ips as $ip => $por) {
                    foreach ($porIp[$ip] ?? [] as $r) {
                        $achados[$r->id] = self::achado($r, $por);
                    }
                }
            }
            if (!$achados) {
                continue;
            }

            $m->achados = array_values($achados);
            $m->nome_valido = $m->numpat_nome !== null && Patrimonio::existe($m->numpat_nome);
            $validos = array_values(array_unique(array_column(array_filter($m->achados, fn ($a) => $a['valido']), 'numpat')));
            $m->numpat_rede = count($validos) === 1 ? $validos[0] : null;
            $m->situacao = match (true) {
                $m->nome_valido && !$validos => 'rede_sem_patrimonio',
                $m->nome_valido && array_diff($validos, [$m->numpat_nome]) => 'conflito',
                $m->nome_valido => 'ok',
                count($validos) === 1 => 'resolvido',
                count($validos) > 1 => 'ambiguo',
                default => 'nenhum',
            };
            $maquinas->push($m);
        }

        return $maquinas;
    }

    /**
     * Nomes que o sync deve mapear para o patrimônio do rede: [nome (chave) => [numpat, observacao]].
     * Só nomes que não têm patrimônio ativo; um nome que apareça em máquinas com patrimônios diferentes
     * (ex.: dois hosts "localhost") fica de fora.
     */
    public static function mapeamentos(?Collection $maquinas = null): array
    {
        $mapa = [];
        $ambiguos = [];
        foreach (($maquinas ?? self::maquinas())->where('situacao', 'resolvido') as $m) {
            $a = collect($m->achados)->firstWhere('numpat', $m->numpat_rede);
            $observacao = mb_substr(sprintf('%s %s cadastrado no rede como %s (rede %s%s).',
                $a['por'] === 'mac' ? 'MAC' : ($a['por'] === 'dns' ? 'IP registrado no DNS do domínio' : 'IP'),
                $a['por'] === 'mac' ? $a['mac'] : $a['ip'],
                Patrimonio::formatar($m->numpat_rede),
                $a['rede'] ?? '—',
                $a['por'] === 'mac' && $a['ip'] ? ", IP {$a['ip']}" : ''), 0, 255);

            foreach ($m->nomes as $nome) {
                $chave = Patrimonio::chave($nome);
                $numpat = Patrimonio::normalizar($nome, false);
                if ($chave === '' || ($numpat && Patrimonio::existe($numpat))) {
                    continue; // o nome já tem patrimônio ativo
                }
                if (isset($mapa[$chave]) && $mapa[$chave][0] !== $m->numpat_rede) {
                    $ambiguos[$chave] = true;
                }
                $mapa[$chave] ??= [$m->numpat_rede, $observacao];
            }
        }

        return array_diff_key($mapa, $ambiguos);
    }

    /**
     * O modelo que o Fleet informa parece com a marca/modelo do patrimônio? Compara as palavras com dígito
     * (ex.: "OptiPlex 7010" e "DELL OPTIPLEX 7010 MT": 7010). Null quando falta um dos dois.
     */
    public static function modeloConfere(?string $modeloFleet, ?Computador $computador): ?bool
    {
        $patrimonio = trim(($computador?->marca ?? '') . ' ' . ($computador?->modelo ?? ''));
        if (!$modeloFleet || $patrimonio === '') {
            return null;
        }
        $palavras = fn (string $t) => array_filter(preg_split('/[^a-z0-9]+/', mb_strtolower($t)), fn ($p) => preg_match('/\d/', $p) && strlen($p) >= 3);
        $doFleet = $palavras($modeloFleet);
        if (!$doFleet) {
            return null;
        }

        return (bool) array_intersect($doFleet, $palavras($patrimonio));
    }

    /** Fleet primeiro (MAC e IP), depois as do domínio que não estão no Fleet (IP do DNS) */
    private static function candidatas(): Collection
    {
        $dominio = DominioComputador::all();
        $porNome = [];
        foreach ($dominio as $d) {
            $porNome[mb_strtolower($d->hostname)] ??= $d;
            $porNome[mb_strtolower($d->conta)] ??= $d;
        }

        $doReport = FleetResultado::where('report', config('dashboard.fleet_report_rede'))
            ->get(['host_id', 'colunas'])->groupBy('host_id');

        $maquinas = collect();
        $noFleet = [];
        $hosts = Schema::hasTable('fleet_hosts') ? FleetHost::all() : collect();
        foreach ($hosts as $h) {
            $nomes = array_values(array_unique(array_filter([$h->nome, $h->computer_name, strtok((string) $h->hostname, '.') ?: null])));
            $d = null;
            foreach ($nomes as $nome) {
                $d ??= $porNome[mb_strtolower($nome)] ?? null;
            }
            if ($d) {
                $noFleet[$d->id] = true;
                $nomes = array_values(array_unique(array_merge($nomes, [$d->hostname, $d->conta])));
            }

            $macs = [RedeEquipamento::normalizarMac($h->mac)];
            $ips = [self::ip($h->ip) => 'ip'];
            foreach ($doReport[$h->host_id] ?? [] as $r) {
                $macs[] = RedeEquipamento::normalizarMac($r->colunas['mac'] ?? null);
                $ips[self::ip($r->colunas['ip'] ?? null)] = 'ip';
            }
            unset($ips['']);

            $maquinas->push((object) [
                'nome' => $h->nome,
                'nomes' => $nomes,
                'fleet' => $h,
                'dominio' => $d,
                'numpat_nome' => Patrimonio::normalizar($h->nome, false),
                'macs' => array_values(array_unique(array_filter($macs))),
                'ips' => $ips,
            ]);
        }

        $limite = now()->subDays(self::DIAS_DNS);
        foreach ($dominio as $d) {
            if (isset($noFleet[$d->id]) || $d->controlador || !self::ip($d->ip)) {
                continue;
            }
            // registro do DNS recente; sem data (estático), vale se a máquina logou no domínio há pouco
            $recente = $d->ip_registrado_em ? $d->ip_registrado_em->gte($limite) : $d->ultimo_login?->gte($limite);
            if (!$recente) {
                continue;
            }
            $maquinas->push((object) [
                'nome' => $d->hostname,
                'nomes' => array_values(array_unique([$d->hostname, $d->conta])),
                'fleet' => null,
                'dominio' => $d,
                'numpat_nome' => Patrimonio::normalizar($d->conta, false) ?? Patrimonio::normalizar($d->hostname, false),
                'macs' => [],
                'ips' => [self::ip($d->ip) => 'dns'],
            ]);
        }

        return $maquinas;
    }

    private static function achado(RedeEquipamento $r, string $por): array
    {
        return [
            'por' => $por, // mac, ip (Fleet) ou dns (IP registrado no DNS do domínio)
            'mac' => $r->mac,
            'ip' => $r->ip,
            'rede' => $r->rede,
            'vlan' => $r->vlan,
            'patrimonio' => $r->patrimonio,
            'numpat' => $r->numpat,
            'valido' => $r->numpat !== null && Patrimonio::existe($r->numpat),
            'url' => $r->url,
        ];
    }

    /** IPv4 que pode estar no rede (sem loopback, link-local nem vazio) */
    private static function ip(?string $ip): string
    {
        $ip = trim((string) $ip);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !preg_match('/^(127\.|169\.254\.|0\.)/', $ip) ? $ip : '';
    }
}
