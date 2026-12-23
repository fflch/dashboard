# Dashboard

Painéis de acompanhamento da FFLCH. A home lista os dashboards disponíveis. O cartão de Computadores mostra, para computadores e notebooks, o total e a porcentagem de **identificados**: os que sabemos que estão em uso, porque têm login no domínio ou estão no Fleet (estar só cadastrado no rede não conta).

## Dashboards

### Computadores (`/computadores`, público)

Computadores e notebooks ativos do patrimônio, cruzados com outras fontes:

| Fonte | O que traz |
|---|---|
| Replicado (`BEMPATRIMONIADO`, `PESSOA`, `LOCALIZAPESSOA`) | patrimônio, tipo, responsável, vínculo, data de aquisição, marca/modelo |
| Samba (LDAP, só leitura) | último login da máquina no domínio da FFLCH e sistema operacional |
| WithSecure (`withsecure.csv`) | antivírus instalado e versão |
| Rede (`rede.fflch.usp.br`, API, só leitura) | MAC de cada equipamento com o patrimônio cadastrado, IP reservado e rede |
| Fleet (API, só leitura) | hosts cadastrados (IP, MAC, CPU, memória, disco, sistema) e resultados dos reports do osquery: logins em cada máquina (aba *Usado por outros*), IP, MAC, hardware, programas instalados |

Escolha o vínculo no topo da página (o padrão é **Funcionários**), ou **Todos** para ver os equipamentos de todos os vínculos juntos; o título da página mostra o vínculo escolhido. O vínculo é o do responsável no `LOCALIZAPESSOA` da unidade: **Docentes** e **Funcionários** ativos, **Aposentados** (docentes e servidores) e **Outros** (sem vínculo ativo nem aposentadoria na FFLCH, ex.: docentes de outras unidades). Quem tem mais de um fica com o primeiro dessa ordem.

Pessoas falecidas (`COMPLPESSOA.dtaflc`) nunca aparecem: nem na lista de pessoas nem como responsáveis (os equipamentos delas ficam fora do dashboard). Há seis abas, mais a página **Necessário ação**, que fica no menu **Computadores** do topo (subitens *Computadores* e *Necessário ação*) por não depender do vínculo:

- **Resumo** (página inicial): quantos computadores e notebooks cada setor e cada pessoa têm. Na tabela por pessoa, que porcentagem dos equipamentos dela é usada por outras pessoas, com contas genéricas (mais de 25% dos logins, como na aba *Usado por outros*) e sem nenhum login registrado (uso desconhecido).
- **Por pessoa:** em ordem alfabética, com quantos computadores e notebooks cada pessoa tem.
- **Por setor:** os equipamentos agrupados pelo setor do responsável (`LOCALIZAPESSOA`).
- **Para o gestor** (`/computadores/lista`): painel para decidir o que fazer com cada equipamento, sem termos técnicos. Uso = o último acesso registrado (login de alguém pelo Fleet ou da máquina no domínio, o mais recente). Cada equipamento cai em uma seção: **troca urgente** (em uso com Windows 7 ou anterior), **candidatos a troca** (em uso, estado ruim pelo indicador de qualidade), **usados fora da rede da FFLCH** (sem uso há mais de um ano, mas com antivírus: estão ligados em outro lugar; o responsável deve procurar a TI para instalar o Fleet), **localizar** (sem uso nem antivírus, mas com menos de 8 anos: perguntar onde está e, se estiver em uso, instalar antivírus e Fleet), **sugestão de baixa patrimonial** (sem uso nem antivírus e com 8 anos ou mais) e **em uso e em bom estado**. À parte, **usados por quem não é o responsável** (mais de 25% dos acessos de outra pessoa): recomenda transferir para quem usa, e pode repetir equipamentos das outras seções. Clicar numa linha abre o detalhe do estado. A lista técnica **No domínio, fora do patrimônio** (`/computadores/lista/dominio`) tem link em Necessário ação.
- **Usado por outros:** equipamentos em que mais de 25% dos logins (report *todos logins* do Fleet; o limite é ajustável) não são do responsável no patrimônio. O filtro **Quem entrou** separa o tipo de acesso: **funcionários**, **docentes**, **estagiários**, **outros vínculos** (alunos, pós-doutorandos etc.) e **contas genéricas**. A conta do domínio de uma pessoa é o número USP (`SMBDOMAIN\5385361` → codpes `5385361`), e o vínculo dela vem do replicado; as demais contas (ex.: `SMBDOMAIN\ti`) são genéricas. O mesmo login repetido pelo Windows conta uma vez. Mostra quem mais entrou em cada máquina, com o vínculo.
- **Sem computador:** docentes ou funcionários ativos sem nenhum equipamento no nome, com os computadores em que entraram (logins do Fleet) e o responsável por eles.
- **Necessário ação** (menu Computadores, `/computadores/acao`): máquinas cujo nome não é um patrimônio ativo. As do Fleet estão no domínio com o nome errado e precisam ser renomeadas na própria máquina: mostra hostname, IP, quem entrou nela (histórico de logins, com nome e vínculo), modelo e número de série. O MAC só aparece para admin. As que estão só no domínio samba (não aparecem no Fleet) são candidatas a sair do domínio. Quando o número do nome não existe no patrimônio, a máquina é marcada como **digitado errado**, com os prováveis patrimônios certos: o mesmo número com dois dígitos vizinhos trocados (049831 → 049381) ou com o outro prefixo (008 ↔ 200), que sejam computadores ativos; os que ainda não estão no domínio nem no Fleet vêm primeiro. É só uma sugestão: confira a plaqueta antes de renomear. Quando a mesma máquina (patrimônio ativo) tem mais de uma conta no domínio, fica a que está no Fleet ou, se nenhuma estiver, a de login mais recente; as outras aparecem como **conta repetida**, candidatas a sair do domínio. Ordem: corrigir o nome no domínio (usadas por pessoas), só com contas genéricas, no Fleet sem login, contas repetidas, só no domínio com o patrimônio de outro bem no nome (ativo, mas não é computador nem notebook: o número foi **digitado errado**, então a ação é corrigir o nome, com os prováveis patrimônios certos; as de login da máquina mais recente primeiro), só no domínio com patrimônio conhecido (baixado, por exemplo, com link para o Mercúrio e o responsável) e só no domínio sem patrimônio válido no nome. As usadas por pessoas ou por contas genéricas também são para renomear, mesmo que não estejam no Fleet. Também vão para **corrigir o nome no domínio** as que o rede diz qual é o patrimônio (pelo MAC ou pelo IP registrado no DNS), mesmo sem login registrado: a ação é renomear para ele. Também vão para lá as máquinas cujo nome só tem patrimônio pelo mapeamento automático ou do admin (nome fora do padrão, ex.: `049951`, `0008-046955`): o resto do dashboard usa o mapeamento, mas aqui elas aparecem com **patrimônio pelo mapeamento** e a ação de renomear para ele. E as só no domínio sem patrimônio válido no nome nem no rede, mas com login da máquina nos últimos 6 meses: estão em uso, então a ação é renomear com o patrimônio da plaqueta; só as sem login há 6 meses ou mais (ou que nunca logaram) continuam candidatas a sair do domínio. Os controladores do domínio (OU *Domain Controllers*) não aparecem, nem as **máquinas ignoradas** que o admin cadastra em `/admin/dominio-ignorados` (menu Admin, ou o botão *ignorar* em cada linha de Necessário ação): máquinas que não são estações, como antigos controladores e servidores. A tabela já vem com `SAMBADCDEBIAN11`, um antigo controlador. Não depende do vínculo. Quando o MAC da máquina (ou o IP) está cadastrado no rede com um computador ativo, a linha mostra esse **patrimônio no rede** e a ação passa a ser renomear para ele (veja *Patrimônio pelo rede*). Abaixo, a seção **Com login no domínio, mas fora do Fleet**: computadores ativos do patrimônio (de todos os vínculos) que logaram no domínio e não aparecem no Fleet, do login mais recente para o mais antigo, com filtro de 1, 3, 6 ou 12 meses. Estão em uso, mas sem o Fleet: investigar e instalar. Essa seção não entra no número do título.

- **Inconsistências no rede** (seção de **Necessário ação**, `/computadores/acao#rede`; o antigo `/computadores/rede` redireciona para lá): máquinas cujo MAC (ou IP) está no rede, mas o patrimônio do nome e o do rede não batem: **nome com um patrimônio, rede com outro**, **nome com patrimônio ativo e rede sem patrimônio de computador ativo** (cadastrar no rede), **rede com mais de um patrimônio ativo para a máquina** e **nem o nome nem o rede com patrimônio ativo**. A plaqueta decide qual está certo. O MAC só aparece para admin. Não depende do vínculo.
- **No rede, mas fora do domínio** (seção de **Necessário ação**, `/computadores/acao#fora-dominio`): computadores e notebooks ativos do patrimônio cadastrados no rede com MAC, IP e rede, mas que não estão no domínio (nenhuma conta do domínio tem o patrimônio e nenhuma máquina do domínio foi achada pelo MAC ou IP do cadastro). Marcados como **fora do domínio**, com a ação **colocar no domínio** com o patrimônio como nome. Mostra o responsável, os IPs e redes do cadastro e, se houver, a máquina no Fleet (avisa quando não é Windows). Primeiro os que estão no Fleet. O MAC só aparece para admin.

#### Patrimônio pelo rede

O `rede:sync` (roda dentro do `computadores:sync`) copia a API `/api/equipamentos` do rede para a tabela `rede_equipamentos` e cruza com as máquinas:

1. pelo MAC: o principal do host no Fleet e os do report de rede (`FLEET_REPORT_REDE`);
2. se nenhum MAC estiver no rede, pelo IP: o do Fleet ou, para as máquinas que estão só no domínio, o IP que a máquina registrou no DNS do samba (registros A da zona em `DC=DomainDnsZones`; o LDAP não tem MAC). Registro no DNS com mais de 180 dias não vale.

Se o nome da máquina não tem patrimônio ativo (ex.: `DESKTOP-A4093RS`) e o rede tem um só computador ativo para ela, o nome entra no mapeamento de patrimônios com origem **rede**: a partir daí, Fleet, domínio, antivírus, listas e histórico de logins (inclusive `/admin/logins`) mostram esse patrimônio. Só **Necessário ação** continua mostrando a máquina, porque o nome ainda precisa ser corrigido. Os mapeamentos do rede são refeitos a cada sync (somem quando deixam de se confirmar), nunca passam por cima dos gravados pelo admin e ignoram nomes repetidos em máquinas diferentes (ex.: dois `localhost`). Quando o nome já tem um patrimônio ativo, o rede nunca o troca: se discordar, a máquina vai para **Inconsistências no rede**.

#### Indicador de qualidade

Nota de 0 a 100 (`app/Support/QualidadeMaquina.php`): média ponderada de idade (30%), processador (35%), memória (20%) e sistema (15%). Idade: até 3 anos vale 100 e chega a 0 com 11 anos. Processador: pela geração equivalente à da Intel (2ª ≈ 0, 8ª ≈ 60-75, 12ª em diante = 100; Ryzen N000 ≈ Intel N+6; Celeron, Pentium e Atom = 10). Memória: 4 GB = 0, 8 GB = 50, 16 GB ou mais = 100. Sistema: Windows 11 = 100, Windows 10 = 30. Abaixo de 40 é *ruim*, abaixo de 70 *regular*, senão *boa*. O hardware vem da lista de hosts do Fleet e do report *hardware* (que vale mais quando tem). Parte que falta sai da conta: máquina fora do Fleet é avaliada só pela idade e pelo sistema do samba, e fica marcada como *sem hardware*.

No topo, um quadro com computadores e notebooks: total, no domínio (com conta de máquina no samba) e com 10 anos ou mais, além de quantos têm antivírus; cada número abre a lista filtrada.

Os filtros valem para todas as abas: tipo, sistema operacional (incluindo *sem suporte*), *em uso*, *sem antivírus*, *sem login no domínio*, *no domínio*, *com antivírus* e *com X anos ou mais*.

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
4. roda o `rede:sync` (veja *Patrimônio pelo rede*; sem `REDE_CONSUMER_DEPLOY_KEY` no `.env`, é pulado);
5. copia os resultados dos reports do Fleet para a tabela `fleet_resultados` e os hosts cadastrados para `fleet_hosts` (esses passos rodam mesmo se o replicado falhar).
6. busca no replicado (`LOCALIZAPESSOA` de qualquer unidade e `PESSOA`) o nome e o vínculo de cada número USP que aparece nos logins (report atual e histórico), e grava na tabela `contas_login`. O tipo segue esta ordem: docente ativo, servidor ativo (funcionário), estagiário; senão *outro vínculo* (ex.: Aluno de Graduação) ou *sem vínculo ativo*.

Ele roda sozinho **a cada 15 minutos** (veja `routes/console.php`). Em desenvolvimento, quem dispara o agendamento é o container `scheduler` (`php artisan schedule:work`). Em produção, use o mesmo container ou uma entrada no cron:

```cron
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```

Se o replicado não responder, o comando para sem alterar nada. Se uma das fontes (samba ou CSV) falhar, as colunas dela ficam como estavam no último sync.

### Rede

Preencha `REDE_URL` e `REDE_CONSUMER_DEPLOY_KEY` (a `CONSUMER_DEPLOY_KEY` do rede) no `.env`. Para rodar só esta parte:

```bash
docker exec -it dashboard php artisan rede:sync
```

Se o rede não responder, ficam a cópia e os mapeamentos anteriores. O comando sempre termina com sucesso.

### Samba (LDAP)

O sync lê os objetos `computer` do domínio pelo LDAP (só busca, nunca escreve). Preencha as variáveis `LDAP_*` no `.env` (peça à STI). A imagem docker já instala a extensão `ldap` do PHP; fora do docker, instale `php-ldap`.

O hostname é casado pelo `sAMAccountName` (nome da conta da máquina, que mantém o patrimônio mesmo se ela for renomeada) e, se não tiver patrimônio, pelo `cn`. O samba **não** registra qual usuário entrou em cada máquina: o último login é o da própria máquina no domínio.

Além de casar com o patrimônio, o sync copia todas as máquinas do domínio para `dominio_computadores` (nome, conta, último login, data de entrada no domínio, sistema, OU e se a conta está desativada), trocando a cópia inteira a cada vez. Para as que têm no nome um patrimônio que não é computador ativo, guarda também o que o replicado diz desse número (situação, como *Baixado*, se é computador, marca/modelo e responsável), mostrado em *Necessário ação* e na subaba *No domínio, fora do patrimônio*: máquina apagada no domínio some do dashboard no sync seguinte. Se o LDAP falhar, a cópia anterior fica.

### Fleet

O sync lê pela API do Fleet 5 (https://fleet.fflch.usp.br) todos os reports salvos (`GET /api/v1/fleet/reports`) e os últimos resultados de cada um (`GET /api/v1/fleet/reports/{id}/report`). Os reports são os criados na tela **Reports** do Fleet (hoje: *hardware*, *hostname e macaddress*, *programas instalados*, *todos logins* e *últimos logins*); um report novo entra no próximo sync sem mudar o código.

Onde o dashboard mostra marca e modelo de um computador, usa os do Fleet (report de hardware ou host) quando ele informa o modelo; senão, os do patrimônio. Diferença entre os dois não gera ação.

O sync também copia todos os hosts cadastrados (`GET /api/v1/fleet/hosts`, inclusive offline) para `fleet_hosts`: nome, patrimônio extraído do nome, IP e MAC principais, status, último contato, sistema, fabricante, modelo, número de série e o host inteiro em json (`dados`, sem o inventário de software). A cópia é trocada inteira a cada sync; se o Fleet falhar, fica a anterior.

Configure no `.env`:

```ini
FLEET_URL=https://fleet.fflch.usp.br
FLEET_TOKEN=
```

O token é de um usuário *API-only* do Fleet (`fleetctl user create --api-only ...`); para só ler, basta o papel *Observer*. Ele aparece uma vez só ao criar o usuário; guarde-o só no `.env`, nunca no git.

A aba *Usado por outros* lê o report `todos logins`, que precisa ter as colunas `username` e `login`. Se ele for renomeado no Fleet, informe o nome novo em `FLEET_REPORT_LOGINS` no `.env`. IP e MAC vêm do report *hostname e macaddress* (ou, se faltar, do host) e aparecem em *Necessário ação*; o hardware do indicador de qualidade vem do report *hardware* e dos hosts. Se esses reports forem renomeados, informe os nomes novos em `FLEET_REPORT_REDE` e `FLEET_REPORT_HARDWARE`.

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

### Investigar logins (só admin)

O menu **Admin > Investigar logins** (`/admin/investigar`) tem duas buscas, com período opcional (de/até):

- **Por pessoa:** digite o número USP (só números; contas genéricas e números que não são de uma pessoa são recusados). Mostra todos os logins dela, de qualquer vínculo (funcionário, docente, aluno...), por dia e computador, com ou sem patrimônio no nome, e o responsável pelo patrimônio de cada máquina. Nome e vínculo vêm das cópias locais ou, se a pessoa não estiver nelas, do replicado.
- **Por computador:** patrimônio em qualquer formato ou o nome da máquina. Mostra todos os logins nela, de todas as contas (números USP e contas genéricas), por dia e conta.

Aqui entram todas as origens do histórico, cada horário marcado com o tipo: local, remoto (RDP), por cache e o último login informado pela máquina (horário aproximado). O mesmo login vindo de fontes diferentes aparece uma vez.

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

### Mapeamento de patrimônios (só admin)

Alguns nomes não dizem qual é o patrimônio: `049951` pode ser 008.049951 ou 200.049951. A tabela `patrimonio_mapeamentos` (nome da máquina → patrimônio) vale **antes** da regra abaixo, em todas as fontes (Fleet, domínio, WithSecure, histórico de logins, buscas).

- O `computadores:sync` verifica sozinho, **uma vez**, os nomes que a regra não resolve mas têm candidatos: só 6 dígitos (`049951`: procura 008.049951 e 200.049951) ou um dígito a mais (`2000-031567`, `200-0052833`: procura cada número de 9 dígitos que sobra tirando um). A busca é no patrimônio (replicado, os mesmos dados do Mercúrio). Se só um candidato existe, ou só um é computador ativo, ele entra na tabela. Se nenhum ou os dois existem, o nome fica registrado sem patrimônio, com o motivo, e só é testado de novo depois de 30 dias. Se o replicado não responder, nada é registrado.
- O menu **Admin > Máquinas ignoradas** (`/admin/dominio-ignorados`) lista as máquinas do domínio que não são estações (antigos controladores, servidores), com motivo e quem cadastrou, e permite incluir e excluir. Elas não aparecem em Necessário ação nem no cruzamento com o rede. Vale na hora.
- O menu **Admin > Mapeamento de patrimônios** (`/admin/patrimonios`) mostra a tabela (os que estão a resolver primeiro) e permite incluir, trocar e excluir mapeamentos de qualquer nome. O que o admin grava nunca é mudado pelo sync. Vale a partir da próxima sincronização.

O hostname é casado com o patrimônio ignorando o separador: patrimônio é "3 dígitos, qualquer separador (ou nenhum), 6 dígitos", com qualquer texto em volta. Assim `200-052821`, `200.052821`, `200052821`, `200--052821`, `200 - 052821` e `LINUX200052821` são o mesmo patrimônio. Se o nome tiver mais de um número nesse formato, fica o que existe entre os computadores ativos (senão, o primeiro). Só um nome sem esse formato e com 6 dígitos (ex.: `CEDHAL-048491`) recebe o prefixo `008`, e não quando há 3 ou mais dígitos colados antes (`2000-031567` não é 008.031567: esses vão para o mapeamento). O histórico de logins guarda o patrimônio de quando o login entrou; se a regra mudar, o `computadores:sync` recalcula o dos logins antigos.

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
