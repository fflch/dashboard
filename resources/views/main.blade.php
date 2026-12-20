@extends('laravel-usp-theme::master')

@section('flash')
    @if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif
    <div class="flash-message">
    @foreach (['danger', 'warning', 'success', 'info'] as $msg)
        @if(Session::has('alert-' . $msg))
        <p class="alert alert-{{ $msg }}">{{ Session::get('alert-' . $msg) }}
            <a href="#" class="close" data-dismiss="alert" aria-label="fechar">&times;</a>
        </p>
        @endif
    @endforeach
    </div>
@endsection

{{--
    Links internos em todas as páginas: cada elemento com id e data-ancora="Rótulo" (opcional: data-ancora-contagem)
    é uma parte da página. Ele ganha um ícone de link e, se houver duas ou mais, uma barra "Ir para:" no topo
    (em #ancoras, se a página tiver esse lugar, ou antes da primeira parte). Com data-link (sem rótulo), só o ícone.
--}}
@section('styles')
    @parent
    <style>
        [data-ancora], [data-link] { scroll-margin-top: 1rem; }
        .ancora-link { margin-left: .4rem; font-size: .75em; color: #adb5bd; opacity: 0; transition: opacity .15s; text-decoration: none !important; }
        [data-ancora]:hover .ancora-link, [data-link]:hover .ancora-link, .ancora-link:focus { opacity: 1; }
        :target, :target > td { animation: ancora-destaque 2s ease-out; }
        @keyframes ancora-destaque { from { background-color: #fff3cd; } to { background-color: transparent; } }
        .ancoras { display: flex; flex-wrap: wrap; align-items: center; gap: .3rem .5rem; margin-bottom: 1rem; font-size: .85rem; }
        .ancoras-rotulo { color: #6c757d; font-weight: 600; margin-right: .25rem; }
        .ancoras a { padding: .15rem .6rem; border: 1px solid #dee2e6; border-radius: 1rem; background: #fff; white-space: nowrap; }
        .ancoras a:hover { background: #e7f1ff; border-color: #b6d4fe; text-decoration: none; }
        .ancoras .contagem { color: #6c757d; margin-left: .2rem; }
    </style>
@endsection

@section('javascripts_bottom')
    @parent
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // o tema põe <base href> na raiz do site: um href só com "#parte" levaria para a home
            var aqui = function (id) { return location.pathname + location.search + '#' + id; };
            document.querySelectorAll('[data-ancora][id], [data-link][id]').forEach(function (el) {
                var onde = el.tagName === 'TR' ? el.cells[0] : (el.querySelector('.nome') || el);
                var a = document.createElement('a');
                a.href = aqui(el.id);
                a.className = 'ancora-link';
                a.title = 'Link direto para esta parte';
                a.innerHTML = '<i class="fas fa-link"></i>';
                onde.appendChild(a);
            });

            var partes = document.querySelectorAll('[data-ancora][id]');
            if (partes.length < 2) return;
            var barra = document.createElement('nav');
            barra.className = 'ancoras';
            barra.setAttribute('aria-label', 'Partes desta página');
            var rotulo = document.createElement('span');
            rotulo.className = 'ancoras-rotulo';
            rotulo.textContent = 'Ir para:';
            barra.appendChild(rotulo);
            partes.forEach(function (el) {
                var a = document.createElement('a');
                a.href = aqui(el.id);
                a.textContent = el.dataset.ancora;
                if (el.dataset.ancoraContagem !== undefined) {
                    var n = document.createElement('span');
                    n.className = 'contagem';
                    n.textContent = el.dataset.ancoraContagem;
                    a.appendChild(n);
                }
                barra.appendChild(a);
            });
            var lugar = document.getElementById('ancoras');
            if (lugar) {
                lugar.appendChild(barra);
            } else {
                var antes = partes[0].closest('.table-responsive') || partes[0].closest('table') || partes[0];
                antes.parentNode.insertBefore(barra, antes);
            }
        });
    </script>
@endsection
