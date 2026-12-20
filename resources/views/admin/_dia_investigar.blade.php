@php($data = \Illuminate\Support\Carbon::parse($dia)->locale('pt_BR'))
<span class="data">{{ $data->format('d/m/Y') }}</span>
<span class="semana">{{ $data->translatedFormat('l') }}</span>
