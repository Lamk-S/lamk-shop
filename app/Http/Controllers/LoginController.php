<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /** Intentos fallidos permitidos para un mismo correo desde una misma IP. */
    private const INTENTOS_POR_CUENTA = 5;

    /** Intentos fallidos permitidos desde una IP, con cualquier correo. */
    private const INTENTOS_POR_IP = 20;

    /** Segundos que duran los contadores de intentos. */
    private const VENTANA_SEGUNDOS = 60;

    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('panel');
        }

        return view('auth.login', [
            'lastEmail' => request()->cookie('pos_last_email'),
        ]);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        // El hash mantiene la clave dentro del límite de la tabla `cache`.
        $claveCuenta = 'login:cuenta:' . sha1(Str::transliterate(Str::lower($credentials['email'])) . '|' . $request->ip());
        $claveIp = 'login:ip:' . $request->ip();

        $espera = $this->segundosDeEspera($claveCuenta, $claveIp);

        if ($espera > 0) {
            return back()->withErrors([
                'email' => "Demasiados intentos. Vuelve a intentarlo en {$espera} segundos.",
            ])->withInput($request->only('email', 'remember'));
        }

        if (!Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'estado' => 1,
        ], $request->boolean('remember'))) {

            RateLimiter::hit($claveCuenta, self::VENTANA_SEGUNDOS);
            RateLimiter::hit($claveIp, self::VENTANA_SEGUNDOS);

            return back()->withErrors([
                'email' => 'Las credenciales no coinciden o la cuenta se encuentra suspendida.',
            ])->withInput($request->only('email', 'remember'));
        }

        RateLimiter::clear($claveCuenta);

        $request->session()->regenerate();

        $firstName = explode(' ', Auth::user()->name)[0];

        return redirect()->intended(route('panel'))
            ->with('success', 'Bienvenido de nuevo, ' . $firstName . '.');
    }

    /** Segundos que faltan para poder volver a intentarlo; 0 si no hay bloqueo. */
    private function segundosDeEspera(string $claveCuenta, string $claveIp): int
    {
        $espera = 0;

        if (RateLimiter::tooManyAttempts($claveCuenta, self::INTENTOS_POR_CUENTA)) {
            $espera = RateLimiter::availableIn($claveCuenta);
        }

        if (RateLimiter::tooManyAttempts($claveIp, self::INTENTOS_POR_IP)) {
            $espera = max($espera, RateLimiter::availableIn($claveIp));
        }

        return $espera;
    }
}
