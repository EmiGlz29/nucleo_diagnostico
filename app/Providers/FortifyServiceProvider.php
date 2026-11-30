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

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\Administrador;
use App\Models\Doctor;
use App\Models\EMPLEADO;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Authenticate accounts across their separate legacy tables.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): EMPLEADO|Administrador|Doctor|null {
            $nombre = $request->input(Fortify::username());
            $password = $request->input('password');
            if (! is_string($nombre) || ! is_string($password)) {
                return null;
            }

            $nombre = trim($nombre);

            if ($nombre === '') {
                return null;
            }

            $models = [
                'administrador' => Administrador::class,
                'empleado' => EMPLEADO::class,
                'doctor' => Doctor::class,
            ];
            $tipoCuenta = $request->input('tipo_cuenta');

            if ($tipoCuenta !== null && (! is_string($tipoCuenta) || ! isset($models[$tipoCuenta]))) {
                return null;
            }

            $candidates = $tipoCuenta === null
                ? array_values($models)
                : [$models[$tipoCuenta]];

            foreach ($candidates as $model) {
                $user = $model::query()
                    ->where(function ($query) use ($nombre): void {
                        $query->where('nombre', $nombre);

                        if (ctype_digit($nombre)) {
                            $query->orWhere('codigo', (int) $nombre);
                        }
                    })
                    ->first();
                $storedPassword = $user?->getAttribute('contraseña');

                if (! is_string($storedPassword)) {
                    continue;
                }

                $hashed = password_get_info($storedPassword)['algo'] !== null;

                if ($hashed ? ! Hash::check($password, $storedPassword) : ! hash_equals($storedPassword, $password)) {
                    continue;
                }

                if (! $user instanceof EMPLEADO) {
                    $request->merge(['remember' => false]);
                }

                $request->session()->put('auth.account_type', match (true) {
                    $user instanceof Administrador => 'administrador',
                    $user instanceof Doctor => 'doctor',
                    default => 'empleado',
                });

                return $user;
            }

            return null;
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
