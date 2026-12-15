<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // O sync usa as máquinas do domínio duas vezes (cópia do domínio e casamento com o patrimônio):
        // uma instância só, para consultar o LDAP uma vez
        $this->app->singleton(\App\Services\Fontes\SambaLdap::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
