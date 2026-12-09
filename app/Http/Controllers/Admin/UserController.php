<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $logger->log('create_user', 'user', $user->id, after: ['email' => $user->email, 'role' => $user->role->value], actor: $request->user());

        return back()->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $isActive = $request->boolean('is_active');
        $updates = [
            'name' => trim($data['name']),
            'role' => $data['role'],
            'is_active' => $isActive,
        ];

        $passwordChanged = trim((string) ($data['new_password'] ?? '')) !== '';
        if ($passwordChanged) {
            $updates['password'] = Hash::make($data['new_password']);
        }

        $user->update($updates);

        // Cabut sesi aktif bila akun dinonaktifkan atau password direset
        if ((! $isActive || $passwordChanged) && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $logger->log('update_user', 'user', $user->id, after: ['role' => $user->role->value, 'is_active' => $isActive, 'password_reset' => $passwordChanged], actor: $request->user());

        return back()->with('success', "Data akun {$user->name} diperbarui.");
    }
}
