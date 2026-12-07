<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NotificacionesController extends Controller
{
    private const ETIQUETAS = ['entrega'=>'Entregas','ciudadano'=>'Ciudadanos','centro'=>'Centros','beneficio'=>'Beneficios',
        'canje'=>'Canjes','ecopuntos'=>'EcoPuntos','material'=>'Materiales','campana'=>'Campañas','taller'=>'Talleres','sistema'=>'Sistema'];

    public function recientes(Request $request)
    {
        $usuario = $request->user();

        return response()->json([
            'total' => $usuario->totalAvisosSinLeer(),
            'recientes' => $usuario->notifications()->reorder()->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
                ->latest()->orderByDesc('id')->limit(12)->get()->map(fn ($aviso) => \Illuminate\Support\Arr::only($aviso->data, ['tipo', 'mensaje']) + [
                'titulo' => self::ETIQUETAS[explode('.', $aviso->data['tipo'] ?? '', 2)[0]] ?? 'Aviso',
                'abrir' => route('notificaciones.leer', $aviso),
                'fecha' => $aviso->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i'), 'leida' => $aviso->read_at !== null,
            ]),
        ])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request)
    {
        $datos = $request->validate(['categoria' => ['nullable', 'alpha', 'max:30'], 'por_pagina' => ['nullable', 'integer', 'in:25,50,100']]);
        $usuario = $request->user();
        $etiquetas = self::ETIQUETAS;
        $presentes = $usuario->notifications()->reorder()->select('data->tipo as tipo')->distinct()->pluck('tipo')->filter()
            ->map(fn ($tipo) => explode('.', $tipo, 2)[0])->unique()->all();
        $categorias = array_intersect_key($etiquetas, array_flip($presentes));
        $categoria = $datos['categoria'] ?? '';
        $avisos = ($categoria === 'pendientes' ? $usuario->unreadNotifications() : $usuario->notifications())
            ->when($categoria !== '' && $categoria !== 'pendientes', fn ($q) => $q->where('data->tipo', 'like', $categoria.'.%'))
            ->latest()->orderByDesc('id')->paginate((int) ($datos['por_pagina'] ?? 50))->withQueryString();

        return view('notificaciones.index', compact('avisos','categorias','categoria','etiquetas'));
    }

    public function leer(Request $request, string $id)
    {
        $aviso = $request->user()->notifications()->findOrFail($id);
        $request->user()->unreadNotifications()->whereKey($id)->update(['read_at' => now()]);

        return redirect()->route('notificaciones.detalle', $aviso, 303);
    }

    public function detalle(Request $request, string $id)
    {
        $aviso = $request->user()->notifications()->findOrFail($id);

        $clave = $aviso->data['evento'] ?? null;
        $datos = is_string($clave) ? DB::table('ecosuma_eventos')->where('clave', $clave)->value('datos') : null;
        $referencia = is_string($datos) ? (json_decode($datos, true)['referencia'] ?? []) : [];
        $operacion = array_filter([
            'Folio de canje' => $referencia['folio_publico'] ?? null,
            'Entrega' => isset($referencia['entrega_id']) ? '#'.$referencia['entrega_id'] : null,
            'EcoPuntos' => $referencia['ecopuntos'] ?? null,
        ], fn ($valor) => is_scalar($valor) && $valor !== '');

        return response()->view('notificaciones.detalle', compact('aviso', 'operacion'))->header('Cache-Control', 'private, no-store');
    }
}
