<thead>
    <tr>
        @if ($mostrarQualidade ?? false)<th title="Indicador de qualidade: clique na linha para ver o resumo">Qualidade</th>@endif
        <th>Patrimônio</th>
        <th>Equipamento</th>
        @if ($mostrarResponsavel)<th>Responsável</th>@endif
        <th>Idade</th>
        <th>Quem usa</th>
        @if ($quemMais ?? null)<th>Quem mais entrou</th>@endif
        <th>Último login FFLCH</th>
        <th>Sistema</th>
        <th>Antivírus</th>
    </tr>
</thead>
