<?php
/*
Equipo: 3
Integrantes:
Gonzalez Padilla Emiliano
Gonzalez Rodarte Ricardo Fabian
Lagunas Villalobos Christofer Abraham
López Moreno Diana Gabriela
Sección: D03
Calendario: 2026B
*/

namespace App\Providers;

use App\Auth\AccountUserProvider;
use App\Models\Administrador;
use App\Models\Doctor;
use App\Models\EMPLEADO;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        if (app()->environment('local')) {
            DB::listen(function ($query) {
                logger()->info($query->toRawSql());
            });
        }

        $this->configureDefaults();

        Auth::provider('accounts', fn ($app, array $config) => new AccountUserProvider(
            $app['hash'],
            $config['model'],
        ));

        Gate::define('gestionar-altas', fn ($user): bool => $user instanceof Administrador);
        Gate::define('registrar-pacientes', fn ($user): bool => $user instanceof Administrador || $user instanceof EMPLEADO || $user instanceof Doctor);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
