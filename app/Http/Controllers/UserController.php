<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmpresaRoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', User::class);

        $empresaId = auth()->user()->empresa_id;
        setPermissionsTeamId($empresaId);

        $usuarios = User::where('empresa_id', $empresaId)
            ->with('roles')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $pendientes = User::where('empresa_id', $empresaId)
            ->where('is_approved', false)
            ->count();

        return view('content.users.index', compact('usuarios', 'pendientes'));
    }

    public function store(Request $request, EmpresaRoleService $roleService)
    {
        $this->authorize('create', User::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'role' => 'required|in:admin,user,owner,comercial,operario,contable',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()->symbols(), 'confirmed'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.unique' => 'Este correo ya está registrado.',
            'role.required' => 'El rol es obligatorio.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.letters' => 'La contraseña debe incluir al menos una letra.',
            'password.numbers' => 'La contraseña debe incluir al menos un número.',
            'password.symbols' => 'La contraseña debe incluir al menos un símbolo (@, #, $, etc.).',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        $empresa = auth()->user()->empresa;

        if (!$empresa->puedeAgregarUsuario()) {
            $max = $empresa->maxUsuarios();
            $planNombre = $empresa->planConfig()['nombre'] ?? $empresa->plan;

            return back()->with('error', "Has alcanzado el límite de {$max} usuarios de tu plan actual ({$planNombre}). Actualiza tu plan en Mi Suscripción para añadir más trabajadores.");
        }

        $legacyRole = in_array($request->role, ['admin', 'owner'], true) ? 'admin' : 'user';
        $spatieRole = $request->role === 'user' ? 'operario' : $request->role;

        DB::transaction(function () use ($request, $empresa, $legacyRole, $spatieRole, $roleService) {
            if (!Role::where('empresa_id', $empresa->id)->where('name', $spatieRole)->exists()) {
                $roleService->provisionForEmpresa($empresa);
            }

            $usuario = new User([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $legacyRole,
                'is_approved' => true,
            ]);
            $usuario->empresa_id = $empresa->id;
            $usuario->save();

            setPermissionsTeamId($empresa->id);
            $usuario->syncRoles([$spatieRole]);
        });

        return back()->with('success', 'Trabajador añadido correctamente a tu taller.');
    }

    public function update(Request $request, User $usuario)
    {
        $this->authorize('update', $usuario);

        if ($usuario->id === auth()->id() && !in_array($request->role, ['admin', 'owner'], true)) {
            return back()->with('error', 'No puedes quitarte los permisos de administrador a ti mismo.');
        }

        $request->validate([
            'role' => 'required|in:admin,user,owner,comercial,operario,contable',
            'is_approved' => 'required|boolean',
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()->symbols(), 'confirmed'],
        ], [
            'role.required' => 'El rol es obligatorio.',
            'is_approved.required' => 'El estado de aprobación es obligatorio.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.letters' => 'La contraseña debe incluir al menos una letra.',
            'password.numbers' => 'La contraseña debe incluir al menos un número.',
            'password.symbols' => 'La contraseña debe incluir al menos un símbolo (@, #, $, etc.).',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        $legacyRole = in_array($request->role, ['admin', 'owner'], true) ? 'admin' : 'user';
        $spatieRole = match ($request->role) {
            'user' => 'operario',
            default => $request->role,
        };

        $data = [
            'role' => $legacyRole,
            'is_approved' => (bool) $request->is_approved,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $usuario->update($data);

        setPermissionsTeamId($usuario->empresa_id);
        if (Role::where('empresa_id', $usuario->empresa_id)->where('name', $spatieRole)->exists()) {
            $usuario->syncRoles([$spatieRole]);
        }

        return back()->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario)
    {
        $this->authorize('delete', $usuario);

        $usuario->delete();

        return back()->with('success', 'Usuario eliminado permanentemente.');
    }
}
