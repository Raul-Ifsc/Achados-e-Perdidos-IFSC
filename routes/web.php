<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\EstatisticasController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\PainelResponsavelController;
use App\Http\Controllers\ReivindicacaoController;
use App\Http\Controllers\ResponsavelController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/itens');

// Autenticação institucional (LDAP em produção, local em desenvolvimento)
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('registrar', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('registrar', [RegisteredUserController::class, 'store']);

    Route::get('esqueci-senha', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('esqueci-senha', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('redefinir-senha/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('redefinir-senha', [NewPasswordController::class, 'store'])->name('password.update');
});
Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    // Buscar itens (aluno e servidor)
    Route::get('itens', [ItemController::class, 'index'])->name('itens.index');
    Route::get('itens/match', [ItemController::class, 'match'])->name('itens.match');

    // Serve as fotos dos itens sem depender de link simbólico (ver FotoController)
    Route::get('fotos/{caminho}', [FotoController::class, 'show'])
        ->where('caminho', '.*')
        ->name('fotos.show');

    // Cadastro (aluno cadastra perdido; servidor cadastra perdido ou encontrado)
    Route::get('itens/criar', [ItemController::class, 'create'])->name('itens.create');
    Route::post('itens', [ItemController::class, 'store'])->name('itens.store');

    // Precisa vir ANTES de itens/{item} - senão "proximos-doacao" seria
    // interpretado como um ID de item pela rota curinga abaixo.
    Route::middleware('servidor')->group(function () {
        Route::get('itens/proximos-doacao', [ItemController::class, 'proximosDoacao'])->name('itens.proximos-doacao');
        Route::get('estatisticas', [EstatisticasController::class, 'index'])->name('estatisticas');
    });

    Route::get('itens/{item}', [ItemController::class, 'show'])->name('itens.show');

    // "É meu" - qualquer aluno autenticado
    Route::post('itens/{item}/reivindicacoes', [ReivindicacaoController::class, 'store'])
        ->name('reivindicacoes.store');

    // Servidores (comum e administrador): gerenciar os itens
    Route::middleware('servidor')->group(function () {
        Route::get('itens/{item}/editar', [ItemController::class, 'edit'])->name('itens.edit');
        Route::put('itens/{item}', [ItemController::class, 'update'])->name('itens.update');

        Route::patch('reivindicacoes/{reivindicacao}/aprovar', [ReivindicacaoController::class, 'aprovar'])
            ->name('reivindicacoes.aprovar');
        Route::patch('reivindicacoes/{reivindicacao}/recusar', [ReivindicacaoController::class, 'recusar'])
            ->name('reivindicacoes.recusar');
        Route::post('itens/{item}/encontrado', [ItemController::class, 'marcarEncontrado'])->name('itens.encontrado');
        Route::post('itens/{item}/devolver', [ItemController::class, 'devolver'])->name('itens.devolver');
        Route::post('itens/{item}/marcar-doado', [ItemController::class, 'marcarDoado'])->name('itens.marcar-doado');

        // A lista de usuários é do administrador; o servidor comum só a usa em modo
        // "seleção de alunos" (pop-up de devolver item) - ver UsuarioController.
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    });

    // Exclusivo do servidor administrador: responsáveis e promoção de servidores
    Route::middleware('administrador')->group(function () {
        Route::get('responsaveis/criar', [ResponsavelController::class, 'create'])->name('responsaveis.create');
        Route::post('responsaveis', [ResponsavelController::class, 'store'])->name('responsaveis.store');
        Route::post('responsaveis/{responsavel}/alunos', [ResponsavelController::class, 'vincular'])->name('responsaveis.vincular');

        Route::patch('usuarios/{usuario}/promover', [UsuarioController::class, 'promover'])->name('usuarios.promover');
    });

    // Sino de notificações
    Route::get('notificacoes/{id}', [NotificacaoController::class, 'abrir'])->name('notificacoes.abrir');
    Route::post('notificacoes/ler-todas', [NotificacaoController::class, 'lerTodas'])->name('notificacoes.ler-todas');

    // Exclusivo de responsáveis: ver os alunos vinculados a eles
    Route::middleware('responsavel')->group(function () {
        Route::get('meus-alunos', [PainelResponsavelController::class, 'meusAlunos'])->name('responsaveis.meus-alunos');
    });
});
