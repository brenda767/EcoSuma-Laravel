<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; color: #21372c; font-size: 10pt; }
        h1 { font-size: 16pt; color: #285736; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px; border: 1px solid #cbd6cc; }
        th { background-color: #e7efe6; }
    </style>
</head>
<body>
    <h1>{{ $titulo }}</h1>
    @if(!empty($filtros['fechaInicio']) && !empty($filtros['fechaFin']))
        <p>Periodo del {{ $filtros['fechaInicio'] }} al {{ $filtros['fechaFin'] }}</p>
    @endif
    @if($filas)
        <table>
            <thead><tr>@foreach($columnas as $etiqueta)<th scope="col">{{ $etiqueta }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($filas as $fila)
                    <tr>
                        @foreach($columnas as $campo => $etiqueta)
                            @php($valor = $fila->{$campo} ?? null)
                            <td>{{ is_scalar($valor) ? $valor : '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No hay registros para este periodo.</p>
    @endif
</body>
</html>
