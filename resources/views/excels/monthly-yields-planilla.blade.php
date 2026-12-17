<table>
    <thead>
        <tr>
            <th><b>Colaborador</b></th>
            <th><b>RUT</b></th>
            @foreach($dates as $date)
                <th><b>{{ \Carbon\Carbon::parse($date)->format('d') }}</b></th>
            @endforeach
            <th><b>Total $</b></th>
            <th><b>Total Bono</b></th>
            <th><b>Total JH</b></th>
            <th><b>Días Ausencia</b></th>
        </tr>
    </thead>
    <tbody>
        @forelse($employees as $emp)
        <tr>
            <td>{{ $emp['full_name'] }}</td>
            <td>{{ $emp['rut'] }}</td>
            @foreach($dates as $date)
                @php $d = $emp['days'][$date]; @endphp
                <td>{{ $d['amount'] ?: ($d['has_absence'] ? 'A' : '') }}</td>
            @endforeach
            <td>{{ $emp['grand_total_amount'] }}</td>
            <td>{{ $emp['grand_total_bonus'] }}</td>
            <td>{{ $emp['grand_total_workdays'] }}</td>
            <td>{{ $emp['absence_days'] ?: '' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="50">Sin datos para el período seleccionado</td>
        </tr>
        @endforelse
        <tr>
            <td colspan="50">A = Ausencia sin monto (vacaciones, licencia, permiso). Las ausencias no suman a Total JH; se informan en Días Ausencia.</td>
        </tr>
    </tbody>
</table>
