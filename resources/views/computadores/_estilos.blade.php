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

    .tabela-computadores { font-size: .9rem; }
    .tabela-computadores th { white-space: nowrap; font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; border-top: 0; }
    .tabela-computadores td { vertical-align: middle; }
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
</style>
