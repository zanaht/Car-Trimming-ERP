<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\User;
use App\Services\EmpresaRoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('content.authentications.auth-login-basic');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Demasiados intentos fallidos. Inténtalo de nuevo en {$seconds} segundos.",
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $user = Auth::user();

            if (!$user->is_approved) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Tu cuenta está pendiente de aprobación por parte de un administrador.',
                ])->onlyInput('email');
            }

            if (!$user->empresa_id || !$user->empresa || !$user->empresa->activo) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Tu taller no está activo o no tiene una empresa asignada.',
                ])->onlyInput('email');
            }

            setPermissionsTeamId($user->empresa_id);
            $request->session()->regenerate();

            return redirect()->route('dashboard-analytics');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Las credenciales no coinciden con nuestros registros.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showRegister()
    {
        return view('content.authentications.auth-register-basic');
    }

    public function register(Request $request, EmpresaRoleService $roleService)
    {
        $request->validate([
            'nombre_taller' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()->symbols(), 'confirmed'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Por favor, introduce un correo electrónico válido.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.letters' => 'La contraseña debe incluir letras.',
            'password.numbers' => 'La contraseña debe incluir números.',
            'password.symbols' => 'La contraseña debe incluir símbolos.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $nombreTaller = trim((string) $request->input('nombre_taller')) ?: 'Taller de ' . $request->name;
        $requiereAprobacion = (bool) config('saas.require_approval_on_register', false);
        $trialDays = max(1, (int) config('saas.trial_days', 14));

        $user = DB::transaction(function () use ($request, $nombreTaller, $roleService, $requiereAprobacion, $trialDays) {
            $empresa = Empresa::create([
                'nombre' => $nombreTaller,
                'email' => $request->email,
                'plan' => 'free',
                'estado_suscripcion' => $requiereAprobacion ? 'pending' : 'trial',
                'trial_ends_at' => $requiereAprobacion ? null : now()->addDays($trialDays),
                'activo' => !$requiereAprobacion,
            ]);

            $roleService->provisionForEmpresa($empresa);

            $user = new User([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'is_approved' => true,
                'role' => 'admin',
            ]);
            $user->empresa_id = $empresa->id;
            $user->save();

            setPermissionsTeamId($empresa->id);
            $user->assignRole('owner');

            return $user;
        });

        if ($requiereAprobacion) {
            return redirect()->route('login')
                ->with('success', 'Registro recibido. Tu taller está pendiente de activación por parte del administrador.');
        }

        Auth::login($user);
        setPermissionsTeamId($user->empresa_id);
        $request->session()->regenerate();

        return redirect()->route('dashboard-analytics')
            ->with('success', 'Bienvenido. Tu taller ha sido creado y eres el administrador principal.');
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());
    }
}
