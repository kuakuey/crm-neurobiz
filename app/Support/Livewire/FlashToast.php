<?php

namespace App\Support\Livewire;

use Livewire\ComponentHook;

/**
 * Convierte `session()->flash('status', ...)` en un aviso (toast) inmediato
 * cuando la acción se resuelve por AJAX sin redirección.
 *
 * Sin esto el mensaje se pierde: Livewire borra el flash al responder una
 * actualización que no redirige, así que el usuario nunca lo veía.
 * Si el componente redirige (navigate), el flash se conserva y la página
 * siguiente lo muestra como toast al cargar.
 */
class FlashToast extends ComponentHook
{
    public function dehydrate($context): void
    {
        if ($context->isMounting() || $this->storeGet('redirect')) {
            return;
        }

        $message = session()->pull('status');

        if (! is_string($message) || $message === '') {
            return;
        }

        $context->pushEffect('dispatches', [
            'name' => 'toast',
            'params' => ['message' => $message, 'type' => 'success'],
        ]);
    }
}
