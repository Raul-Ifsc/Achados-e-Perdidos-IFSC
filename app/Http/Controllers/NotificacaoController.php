<?php

namespace App\Http\Controllers;

class NotificacaoController extends Controller
{
    /** Marca a notificação como lida e leva a pessoa ao item correspondente. */
    public function abrir(string $id)
    {
        $notificacao = auth()->user()->notifications()->findOrFail($id);
        $notificacao->markAsRead();

        return redirect($notificacao->data['url'] ?? route('itens.index'));
    }

    public function lerTodas()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back();
    }
}
