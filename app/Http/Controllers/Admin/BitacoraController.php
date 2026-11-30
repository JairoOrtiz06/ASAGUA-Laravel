<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventoBitacora;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BitacoraController extends Controller
{
    public function index(Request $request): View
    {
        $filtro = $request->validate([
            'accion' => ['nullable', 'string', 'max:80'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
        $eventos = EventoBitacora::query()
            ->when($filtro['accion'] ?? null, fn ($q, $accion) => $q->where('accion', $accion))
            ->when($filtro['desde'] ?? null, fn ($q, $desde) => $q->whereDate('created_at', '>=', $desde))
            ->when($filtro['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('created_at', '<=', $hasta))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.bitacora.index', compact('eventos', 'filtro'));
    }
}
