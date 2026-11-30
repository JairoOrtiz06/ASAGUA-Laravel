<?php

namespace App\Services;

use App\Models\EventoBitacora;
use App\Models\User;
use App\Notifications\EventoImportanteSistema;
use Illuminate\Support\Facades\Log;
use Throwable;

class BitacoraSistemaService
{
    public function registrar(User $actor, string $accion, string $titulo, string $descripcion, ?string $entidad = null, int|string|null $entidadId = null, array $contexto = []): void
    {
        if ($accion === 'estado_financiero_generado') {
            try {
                $firma = hash('sha256', json_encode([$entidad, $entidadId, $contexto], JSON_THROW_ON_ERROR));
                $reciente = EventoBitacora::query()->where('actor_id', $actor->id_usuario)->where('accion', $accion)
                    ->where('entidad_id', $firma)->where('created_at', '>=', now()->subMinutes(3))->exists();
            } catch (Throwable $error) {
                report($error);
                return;
            }
            if ($reciente) {
                return;
            }
            $entidadId = $firma;
        }
        try {
            $evento = EventoBitacora::create([
                'actor_id' => $actor->id_usuario,
                'actor_nombre' => trim($actor->nombre.' '.$actor->apellido),
                'actor_usuario' => $actor->usuario,
                'accion' => $accion,
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'entidad' => $entidad,
                'entidad_id' => $entidadId === null ? null : (string) $entidadId,
                'contexto' => $contexto ?: null,
                'ip' => request()->ip(),
            ]);
        } catch (Throwable $error) {
            report($error);
            return;
        }

        try {
            $admins = User::query()->where('rol', 'Admin')->where('activo', true)->whereNotNull('email')->get();
        } catch (Throwable $error) {
            report($error);
            $this->estadoCorreo($evento, 'fallido');
            return;
        }
        if ($admins->isEmpty()) {
            $this->estadoCorreo($evento, 'sin_administradores');
            return;
        }
        if (config('mail.default') === 'log') {
            $this->estadoCorreo($evento, 'sin_configurar');
            return;
        }

        $fallos = 0;
        foreach ($admins as $admin) {
            try {
                $admin->notify(new EventoImportanteSistema($evento));
            } catch (Throwable $error) {
                $fallos++;
                Log::warning('No se pudo enviar aviso de bitácora a un administrador.', [
                    'evento_id' => $evento->id,
                    'admin_id' => $admin->id_usuario,
                    'exception' => $error::class,
                ]);
            }
        }
        $this->estadoCorreo($evento, $fallos === 0 ? 'enviado' : ($fallos === $admins->count() ? 'fallido' : 'parcial'));
    }

    private function estadoCorreo(EventoBitacora $evento, string $estado): void
    {
        try {
            $evento->update(['correo_estado' => $estado]);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
