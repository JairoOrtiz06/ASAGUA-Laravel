<?php

namespace App\View\Components;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\View\Component;
use Illuminate\View\View;

class Volver extends Component
{
    public function __construct(
        public string $destino,
        public string $texto = 'Volver',
        public array $origenes = [],
    ) {
        $this->destino = $this->origenPermitido(request()) ?? $destino;
    }

    private function origenPermitido(Request $actual): ?string
    {
        $referencia = $actual->headers->get('referer');
        if (! $referencia || $this->origenes === []) {
            return null;
        }

        $url = parse_url($referencia);
        $base = parse_url($actual->getSchemeAndHttpHost());
        foreach (['scheme', 'host', 'port'] as $parte) {
            if (($url[$parte] ?? null) !== ($base[$parte] ?? null)) {
                return null;
            }
        }

        $anterior = Request::create($referencia);
        $rutas = app('router')->getRoutes();
        foreach ($this->origenes as $nombre) {
            $ruta = $rutas->getByName($nombre);
            if ($ruta?->matches($anterior)) {
                return $this->validarParametros((clone $ruta)->bind($anterior), $actual) ? $referencia : null;
            }
        }

        return null;
    }

    private function validarParametros(Route $ruta, Request $actual): bool
    {
        $parametros = $ruta->parameters();
        if ($ruta->getName() === $actual->route()->getName()
            && $parametros === $actual->route()->originalParameters()) {
            return false;
        }
        if (isset($parametros['proyecto']) && $actual->route()->hasParameter('proyecto')
            && $parametros['proyecto'] !== $actual->route()->originalParameter('proyecto')) {
            return false;
        }

        return true;
    }

    public function render(): View
    {
        return view('components.volver');
    }
}
