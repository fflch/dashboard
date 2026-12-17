# Dashboard

Painéis de acompanhamento da FFLCH. A home lista os dashboards disponíveis.

## Dashboards

### Computadores (`/computadores`, público)

Computadores e notebooks ativos do patrimônio, cruzados com outras fontes:

| Fonte | O que traz |
|---|---|
| Replicado (`BEMPATRIMONIADO`, `PESSOA`, `LOCALIZAPESSOA`) | patrimônio, tipo, responsável, vínculo, data de aquisição, marca/modelo |
| Samba (LDAP, só leitura) | último login da máquina no domínio da FFLCH e sistema operacional |
| WithSecure (`withsecure.csv`) | antivírus instalado e versão |
| Fleet (API, só leitura) | resultados dos reports do osquery: logins em cada máquina (aba *Usado por outros*), IP, MAC, programas instalados |

Os vínculos nunca aparecem juntos: escolha no topo da página (o padrão é **Funcionários**). O vínculo é o do responsável no `LOCALIZAPESSOA` da unidade: **Docentes** e **Funcionários** ativos, **Aposentados** (docentes e servidores) e **Outros** (sem vínculo ativo nem aposentadoria na FFLCH, ex.: docentes de outras unidades). Quem tem mais de um fica com o primeiro dessa ordem.

Pessoas falecidas (`COMPLPESSOA.dtaflc`) nunca aparecem: nem na lista de pessoas nem como responsáveis (os equipamentos delas ficam fora do dashboard). Há seis abas:

- **Resumo** (página inicial): quantos computadores e notebooks cada setor e cada pessoa têm. Na tabela por pessoa, que porcentagem dos equipamentos dela é usada por outras pessoas, com contas genéricas (mais de 25% dos logins, como na aba *Usado por outros*) e sem nenhum login registrado (uso desconhecido).
- **Por pessoa:** em ordem alfabética, com quantos computadores e notebooks cada pessoa tem.
- **Por setor:** os equipamentos agrupados pelo setor do responsável (`LOCALIZAPESSOA`).
- **Lista:** todos os equipamentos, dos mais antigos para os mais novos. A subaba **No domínio, fora do patrimônio** mostra as máquinas do domínio samba que não identificamos entre os computadores ativos do patrimônio (sem patrimônio no nome, ou com um baixado/transferido/de outro tipo de bem), com o filtro **sem login há X meses ou mais** (inclui as que nunca logaram): candidatas a serem apagadas do domínio. Essa lista não depende do vínculo.
- **Usado por outros:** equipamentos em que mais de 25% dos logins (report *todos logins* do Fleet; o limite é ajustável) não são do responsável no patrimônio. O filtro **Quem entrou** separa o tipo de acesso: **funcionários**, **docentes**, **estagiários**, **outros vínculos** (alunos, pós-doutorandos etc.) e **contas genéricas**. A conta do domínio de uma pessoa é o número USP (`SMBDOMAIN\5385361` → codpes `5385361`), e o vínculo dela vem do replicado; as demais contas (ex.: `SMBDOMAIN\ti`) são genéricas. O mesmo login repetido pelo Windows conta uma vez. Mostra quem mais entrou em cada máquina, com o vínculo.
- **Sem computador:** docentes ou funcionários ativos sem nenhum equipamento no nome, com os computadores em que entraram (logins do Fleet) e o responsável por eles.

Os filtros valem para todas as abas: tipo, sistema operacional (incluindo *sem suporte*), *em uso*, *sem antivírus*, *sem login no domínio* e *com X anos ou mais*.

Um equipamento está **em uso** (bandeira verde) quando tem antivírus **e** já teve login no domínio.

## Instalação (desenvolvimento)

Requisitos: Docker com o plugin `docker compose`.

```bash
git clone git@github.com:fflch/dashboard.git
cd dashboard
cp .env.example .env
```

No `.env`:

- troque `APP_URL=http://dashboard` por `APP_URL=http://127.0.0.1:8000`. O valor `http://dashboard` serve para os testes Dusk, em que o selenium acessa o app pelo nome do serviço;
- preencha as credenciais do replicado (peça à STI):

```ini
REPLICADO_HOST=
REPLICADO_PORT=
REPLICADO_DATABASE=
REPLICADO_USERNAME=
REPLICADO_PASSWORD=
REPLICADO_CODUNDCLG=8
REPLICADO_SYBASE=1
```

O login usa o senhaunica-faker. Adicione esta linha ao `/etc/hosts` do seu computador:

```
127.0.0.1 auth.local
```

Suba os containers e prepare o banco:

```bash
docker compose up --build -d
docker exec -it dashboard composer install
docker exec -it dashboard php artisan key:generate
docker exec -it dashboard php artisan migrate
docker exec -it dashboard php artisan computadores:sync
```

| Serviço | Endereço |
|---|---|
| Aplicação | http://127.0.0.1:8000 |
| phpMyAdmin | http://127.0.0.1:8081 |
| Senha única (faker) | http://auth.local:3141 |
| Mailpit | http://127.0.0.1:8025 |
| Selenium (senha `secret`) | http://127.0.0.1:7900 |

O `../rede` usa as mesmas portas, então os dois não sobem juntos.

## Sincronização dos dados

A consulta ao Sybase do replicado é lenta, então o dashboard trabalha com uma cópia local, atualizada por:

```bash
php artisan computadores:sync
# no docker:
docker exec -it dashboard php artisan computadores:sync
```

O comando:

1. busca no replicado os computadores e notebooks ativos e os docentes e funcionários ativos da unidade;
2. junta os dados do samba e do WithSecure;
3. grava tudo nas tabelas `computadores` e `pessoas`, e apaga os equipamentos que deixaram de estar ativos;
4. copia os resultados dos reports do Fleet para a tabela `fleet_resultados` (esse passo roda mesmo se o replicado falhar).
5. busca no replicado (`LOCALIZAPESSOA` de qualquer unidade e `PESSOA`) o nome e o vínculo de cada número USP que aparece nos logins, e grava na tabela `contas_login`. O tipo segue esta ordem: docente ativo, servidor ativo (funcionário), estagiário; senão *outro vínculo* (ex.: Aluno de Graduação) ou *sem vínculo ativo*.

Ele roda sozinho **a cada 15 minutos** (veja `routes/console.php`). Em desenvolvimento, quem dispara o agendamento é o container `scheduler` (`php artisan schedule:work`). Em produção, use o mesmo container ou uma entrada no cron:

```cron
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```

Se o replicado não responder, o comando para sem alterar nada. Se uma das fontes (samba ou CSV) falhar, as colunas dela ficam como estavam no último sync.

### Samba (LDAP)

O sync lê os objetos `computer` do domínio pelo LDAP (só busca, nunca escreve). Preencha as variáveis `LDAP_*` no `.env` (peça à STI). A imagem docker já instala a extensão `ldap` do PHP; fora do docker, instale `php-ldap`.

O hostname é casado pelo `sAMAccountName` (nome da conta da máquina, que mantém o patrimônio mesmo se ela for renomeada) e, se não tiver patrimônio, pelo `cn`. O samba **não** registra qual usuário entrou em cada máquina: o último login é o da própria máquina no domínio.

Além de casar com o patrimônio, o sync copia todas as máquinas do domínio para `dominio_computadores` (nome, conta, último login, data de entrada no domínio, sistema, OU e se a conta está desativada), trocando a cópia inteira a cada vez: máquina apagada no domínio some do dashboard no sync seguinte. Se o LDAP falhar, a cópia anterior fica.

### Fleet

O sync lê pela API do Fleet 5 (https://fleet.fflch.usp.br) todos os reports salvos (`GET /api/v1/fleet/reports`) e os últimos resultados de cada um (`GET /api/v1/fleet/reports/{id}/report`). Os reports são os criados na tela **Reports** do Fleet (hoje: *hostname e macaddress*, *programas instalados*, *todos logins* e *últimos logins*); um report novo entra no próximo sync sem mudar o código.

Configure no `.env`:

```ini
FLEET_URL=https://fleet.fflch.usp.br
FLEET_TOKEN=
```

O token é de um usuário *API-only* do Fleet (`fleetctl user create --api-only ...`); para só ler, basta o papel *Observer*. Ele aparece uma vez só ao criar o usuário; guarde-o só no `.env`, nunca no git.

A aba *Usado por outros* lê o report `todos logins`, que precisa ter as colunas `username` e `login`. Se ele for renomeado no Fleet, informe o nome novo em `FLEET_REPORT_LOGINS` no `.env`. IP e MAC vêm do report *hostname e macaddress* e, por enquanto, ficam só no banco (o copaco não é mais usado).

Cada linha de resultado vira uma linha em `fleet_resultados`:

| Coluna | Conteúdo |
|---|---|
| `report_id`, `report` | id e nome do report no Fleet |
| `host_id`, `host_name` | host no Fleet (ex.: `008-049408`) |
| `numpat` | patrimônio extraído do `host_name`, com a mesma regra das outras fontes; liga com `computadores.numpat` |
| `colunas` | json com as colunas da consulta (variam de report para report) |
| `coletado_em` | quando o osquery coletou o resultado (`last_fetched`) |

A cada sync as linhas de cada report são trocadas pelas atuais, e as de reports apagados no Fleet somem. Se o Fleet não responder, a cópia anterior fica como estava. O Fleet guarda no máximo 1000 linhas por report; quando passa disso o sync avisa (`cortado pelo Fleet`).

### Histórico de logins (só admin)

O menu **Admin > Logins dos funcionários** (`/admin/logins`) lista os funcionários ativos e, para cada um, os logins do mês por dia e computador, com exportação para Excel (do mês ou de todo o histórico). Um gráfico mostra o primeiro login de cada dia do mês, com a média e a mediana do horário (acesso remoto por RDP não conta). Só entra quem tem a permissão `admin` da senha única (`SENHAUNICA_ADMINS`).

Os logins ficam na tabela `logins`, que só acumula: o que sai do Fleet continua guardado aqui. Ela é alimentada a cada 15 minutos pelo `scheduler`, e também pelo `computadores:sync`:

```bash
docker exec -it dashboard php artisan logins:sync
```

Qualquer report do Fleet com estas colunas entra no histórico:

| `origem` | Colunas do report | Conteúdo |
|---|---|---|
| `evento` | `username`, `login` | todos os logins do log de segurança do Windows |
| `sessao` | `ultimo_usuario`, `ultimo_login` | última sessão aberta na máquina |
| `registro` | `username`, `ultimo_login` | último usuário no registro do Windows (horário aproximado) |

Todas as fontes ficam guardadas, mas a tela, a lista e o Excel só mostram **logins reais**: eventos com `origem = evento` e tipo `Local` ou `Remoto (RDP)`. Ficam de fora os de tipo `Local (cache)`, que o Windows também registra sozinho com a sessão já aberta (ex.: a pessoa foi embora e deixou o computador ligado), e os de `sessao` e `registro`, que só repetem o último login da máquina enquanto a sessão continua aberta.

### Fontes CSV

O CSV do WithSecure fica em `ANTIGO/data`, ou na pasta indicada em `DASHBOARD_CSV_PATH`. Para atualizar os dados, substitua o arquivo e rode o sync.

O hostname é casado com o patrimônio ignorando o separador. Assim `200-052821`, `200.052821`, `200052821` e `LINUX200052821` são o mesmo patrimônio. Um nome com só 6 dígitos (ex.: `CEDHAL-048491`) recebe o prefixo `008`.

Cada fonte é uma classe em `app/Services/Fontes/` que implementa `FonteComputadores`. Para trocar um CSV pela conexão com o serviço real, escreva outra classe com a mesma interface e troque o nome dela em `config/dashboard.php`.

## Testes

```bash
docker exec -it dashboard php artisan dusk
```

O workflow `.github/workflows/dusk.yml` roda os testes a cada push.

## Deploy

A cada tag enviada ao GitHub, o workflow `.github/workflows/docker.yml` gera a imagem e a publica em `ghcr.io/fflch/dashboard:<tag>`:

```bash
git tag 1.0.0
git push origin 1.0.0
```

Depois de atualizar o container em produção:

```bash
php artisan migrate --force
php artisan computadores:sync
```

### Atrás de um proxy (Traefik)

No `.env` de produção, use a URL pública (o menu é montado com ela):

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dashboard.exemplo.br
SESSION_SECURE_COOKIE=true
```

O app aceita os cabeçalhos `X-Forwarded-*` de proxies em redes privadas, o que inclui as do docker. Se o Traefik chegar por outro IP, informe-o em `TRUSTED_PROXIES` (IPs ou redes separados por vírgula, ou `*`). Não deixe a porta do container acessível por fora do proxy.

Exemplo de serviço, com o Traefik na rede externa `traefik`, o entrypoint `websecure` e o certresolver `letsencrypt` (ajuste aos nomes do seu Traefik):

```yaml
services:
  dashboard:
    image: ghcr.io/fflch/dashboard:<tag>
    networks:
      - traefik
      - default   # rede do banco
    labels:
      - traefik.enable=true
      - traefik.docker.network=traefik
      - traefik.http.routers.dashboard.rule=Host(`dashboard.exemplo.br`)
      - traefik.http.routers.dashboard.entrypoints=websecure
      - traefik.http.routers.dashboard.tls.certresolver=letsencrypt
      - traefik.http.services.dashboard.loadbalancer.server.port=80

networks:
  traefik:
    external: true
```

Se usar cache de configuração, rode `php artisan config:cache` depois de mudar o `.env`.
