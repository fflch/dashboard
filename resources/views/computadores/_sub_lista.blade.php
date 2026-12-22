{{-- Subabas da aba Lista: equipamentos do patrimônio / máquinas do domínio que não casam com o patrimônio --}}
<ul class="nav nav-pills nav-sm mb-3 sub-lista">
    <li class="nav-item">
        <a class="nav-link py-1 @if(request()->routeIs('computadores.lista')) active @endif"
           href="{{ route('computadores.lista', ['vinculo' => $filtros['vinculo']]) }}">
            <i class="fas fa-clipboard-check"></i> Para o gestor
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link py-1 @if(request()->routeIs('computadores.lista.dominio')) active @endif"
           href="{{ route('computadores.lista.dominio', ['vinculo' => $filtros['vinculo']]) }}">
            <i class="fas fa-network-wired"></i> No domínio, fora do patrimônio
            <span class="badge badge-pill {{ request()->routeIs('computadores.lista.dominio') ? 'badge-light' : 'badge-secondary' }}">{{ $foraDoPatrimonio }}</span>
        </a>
    </li>
</ul>
