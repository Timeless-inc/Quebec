<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (['consultar', 'decidir', 'administrar'] as $permissao) {
            Gate::define($permissao, fn (User $user) => $user->pode($permissao));
        }

        if (!file_exists(public_path('storage'))) {
            $this->app->make('files')->link(
                storage_path('app/public'), public_path('storage')
            );
        }
    }
}
