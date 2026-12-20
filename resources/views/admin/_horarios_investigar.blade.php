{{-- Horários de um grupo de logins, marcados pelo tipo --}}
<div class="horarios">
    @foreach ($logins as $login)
        @php($classe = match (true) {
            $login->origem !== 'evento' => 'horario-aproximado',
            $login->tipo === 'Remoto (RDP)' => 'horario-rdp',
            $login->tipo === 'Local (cache)' => 'horario-cache',
            default => '',
        })
        <span class="horario {{ $classe }}" title="{{ $login->login_em->format('H:i:s') }} · {{ $login->tipo_texto }} · {{ $login->usuario }}">{{ $login->login_em->format('H:i') }}</span>
    @endforeach
</div>
