<style>
    .resumo .card { border: 0; border-left: 4px solid #adb5bd; transition: transform .1s; }
    .resumo a:hover .card { transform: translateY(-2px); box-shadow: 0 .25rem .75rem rgba(0,0,0,.08); }
    .resumo a { color: inherit; text-decoration: none; }
    .resumo .numero { font-size: 1.75rem; font-weight: 600; line-height: 1.1; }
    .resumo .rotulo { font-size: .8rem; color: #6c757d; text-transform: uppercase; letter-spacing: .03em; }
    .resumo .borda-azul { border-left-color: #0d6efd; }
    .resumo .borda-vermelha { border-left-color: #dc3545; }
    .resumo .borda-laranja { border-left-color: #fd7e14; }
    .resumo .borda-verde { border-left-color: #198754; }
    .resumo .destaque { background: #f3faf6; }
    .resumo .borda-amarela { border-left-color: #ffc107; }
    .tabela-resumo-topo th, .tabela-resumo-topo td { vertical-align: middle; border-top: 1px solid #eef1f4; padding: .25rem .5rem; }
    .tabela-resumo-topo thead th { border-top: 0; font-size: .75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .03em; font-weight: 500; }
    .tabela-resumo-topo tbody th { font-weight: 500; white-space: nowrap; }
    .tabela-resumo-topo .numero { font-size: 1.4rem; font-weight: 600; color: #212529; }
    .tabela-resumo-topo .numero.text-warning { color: #d39e00 !important; }
    .tabela-resumo-topo a.numero:hover { color: #0d6efd; text-decoration: none; }
    .tabela-resumo-topo thead th.contexto-tabela { font-weight: 700; color: #0d6efd !important; }
    .antivirus-tipo { color: inherit; }
    .antivirus-tipo:hover { text-decoration: none; }
    .antivirus-tipo:hover .antivirus-rotulo { color: #0d6efd; }
    .antivirus-rotulo { font-weight: 500; }
    .numero-medio { font-size: 1.4rem; font-weight: 600; line-height: 1.2; }

    .tabela-computadores { font-size: .9rem; }
    .tabela-computadores th { white-space: nowrap; font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; border-top: 0; }
    .tabela-computadores td { vertical-align: middle; padding-top: .45rem; padding-bottom: .45rem; }
    .tabela-computadores .patrimonio { font-family: SFMono-Regular, Menlo, Consolas, monospace; white-space: nowrap; }
    .tabela-computadores .sub { display: block; font-size: .78rem; color: #6c757d; }
    .tabela-computadores tr.sem-controle td { background: #fff5f5; }
    .tabela-computadores tr.sem-controle td:first-child { box-shadow: inset 4px 0 0 #dc3545; }

    .pessoa { border: 1px solid #e9ecef; border-radius: .5rem; margin-bottom: 1rem; overflow: hidden; }
    .pessoa-cabecalho { background: #f8f9fa; padding: .6rem 1rem; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; border-bottom: 1px solid #e9ecef; }
    .pessoa-cabecalho .nome { font-weight: 600; font-size: 1.05rem; margin-right: auto; }
    .pessoa .table { margin-bottom: 0; }

    .tabela-resumo tfoot th { border-top: 2px solid #dee2e6; color: #212529; font-size: .85rem; text-transform: none; letter-spacing: 0; }
    .pessoa { scroll-margin-top: 1rem; }

    .filtros { background: #f8f9fa; border-radius: .5rem; padding: .75rem 1rem; }
    .filtros label { margin-bottom: 0; }
    .badge { font-weight: 500; }
    .em-uso { color: #198754; }

    /* Idade: texto colorido em vez de selo */
    .idade { white-space: nowrap; font-weight: 500; }
    .idade-novo { color: #198754; }
    .idade-medio { color: #b8860b; }
    .idade-velho { color: #dc3545; }
    .idade-nenhuma { color: #adb5bd; }

    /* Quem usa a máquina */
    .sem-registro { color: #c0c6cc; }
    .uso-rotulo { display: block; white-space: nowrap; font-size: .85rem; }
    .uso-texto-laranja { color: #c35a00; }
    .uso-texto-roxo { color: #6f42c1; }

    /* Tipo de acesso de quem entrou na máquina */
    .acesso { display: inline-block; font-size: .72rem; font-weight: 600; padding: .1rem .45rem; border-radius: 1rem; white-space: nowrap; }
    .acesso-funcionario { background: #e7f1ff; color: #0b5ed7; }
    .acesso-docente { background: #e6f6ee; color: #146c43; }
    .acesso-estagiario { background: #fff3e0; color: #b35c00; }
    .acesso-outro { background: #f1f3f5; color: #495057; }
    .acesso-generica { background: #f1ebfa; color: #6f42c1; }
    .quem { white-space: nowrap; margin: .1rem 0; }
    .acessos .custom-control-label { cursor: pointer; }

    /* Contagens no cabeçalho de cada pessoa/setor */
    .contagens { display: flex; flex-wrap: wrap; gap: .25rem 1rem; font-size: .85rem; }

    /* Colunas de uso do resumo por pessoa: barrinha + porcentagem */
    .tabela-resumo .coluna-uso { min-width: 120px; }
    .uso { display: flex; align-items: center; gap: .5rem; }
    .uso-trilho { flex: 1; height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden; min-width: 50px; }
    .uso-barra { height: 100%; border-radius: 3px; }
    .uso-numero { width: 2.6rem; text-align: right; font-variant-numeric: tabular-nums; font-size: .82rem; }
    .uso.vazio .uso-numero { color: #adb5bd; }
    .uso-laranja { background: #fd7e14; }
    .uso-roxo { background: #6f42c1; }
    .uso-cinza { background: #868e96; }
    .legenda { display: inline-block; width: .7rem; height: .7rem; border-radius: 2px; vertical-align: middle; }
</style>
