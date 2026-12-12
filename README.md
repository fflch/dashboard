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
| Copaco (`copaco.csv`) | IP, MAC e local na rede |

Os vínculos nunca aparecem juntos: escolha no topo da página (o padrão é **Funcionários**). O vínculo é o do responsável no `LOCALIZAPESSOA` da unidade: **Docentes** e **Funcionários** ativos, **Aposentados** (docentes e servidores) e **Outros** (sem vínculo ativo nem aposentadoria na FFLCH, ex.: docentes de outras unidades). Quem tem mais de um fica com o primeiro dessa ordem.

Pessoas falecidas (`COMPLPESSOA.dtaflc`) nunca aparecem: nem na lista de pessoas nem como responsáveis (os equipamentos delas ficam fora do dashboard). Há cinco abas:

- **Resumo** (página inicial): quantos computadores e notebooks cada setor e cada pessoa têm.
- **Por pessoa:** em ordem alfabética, com quantos computadores e notebooks cada pessoa tem.
- **Por setor:** os equipamentos agrupados pelo setor do responsável (`LOCALIZAPESSOA`).
- **Lista:** todos os equipamentos, dos mais antigos para os mais novos.
- **Sem computador:** docentes ou funcionários ativos sem nenhum equipamento no nome.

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
2. junta os dados do samba, do WithSecure e do copaco;
3. grava tudo nas tabelas `computadores` e `pessoas`, e apaga os equipamentos que deixaram de estar ativos.

Ele roda sozinho **todo dia às 03:00** (veja `routes/console.php`). Em desenvolvimento, quem dispara o agendamento é o container `scheduler` (`php artisan schedule:work`). Em produção, use o mesmo container ou uma entrada no cron:

```cron
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```

Se o replicado não responder, o comando para sem alterar nada. Se uma das fontes (samba ou CSV) falhar, as colunas dela ficam como estavam no último sync.

### Samba (LDAP)

O sync lê os objetos `computer` do domínio pelo LDAP (só busca, nunca escreve). Preencha as variáveis `LDAP_*` no `.env` (peça à STI). A imagem docker já instala a extensão `ldap` do PHP; fora do docker, instale `php-ldap`.

O hostname é casado pelo `sAMAccountName` (nome da conta da máquina, que mantém o patrimônio mesmo se ela for renomeada) e, se não tiver patrimônio, pelo `cn`. O samba **não** registra qual usuário entrou em cada máquina: o último login é o da própria máquina no domínio.

### Fontes CSV

Os CSVs do WithSecure e do copaco ficam em `ANTIGO/data`, ou na pasta indicada em `DASHBOARD_CSV_PATH`. Para atualizar os dados, substitua os arquivos e rode o sync.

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
