<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // O modelo de paginação padrão do Laravel é feito para Tailwind CSS
        // (que este projeto não usa) - por isso usamos um modelo próprio,
        // estilizado em public/css/app.css.
        Paginator::defaultView('pagination.custom');
    }
}
