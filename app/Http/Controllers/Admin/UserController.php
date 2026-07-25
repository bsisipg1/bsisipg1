<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function admins(): Response
    {
        return Inertia::render('admin/users/Admins', [
            'users' => User::query()
                ->where('role', UserRole::Admin)
                ->latest()
                ->get()
                ->map(fn (User $user) => $user->toAdminApiArray()),
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $emailLocal = strtolower((string) $request->input('email_local', ''));
        $emailLocal = preg_replace('/@.*$/', '', $emailLocal) ?? '';
        $emailLocal = trim($emailLocal);

        $request->merge([
            'email_local' => $emailLocal,
            'email' => $emailLocal !== '' ? $emailLocal.'@baaotourism.com' : '',
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email_local' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9._+-]+$/',
            ],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'email_local.required' => 'Please enter an email username.',
            'email_local.regex' => 'Use only letters, numbers, dots, underscores, plus, or hyphens.',
            'email.unique' => 'This administrator email is already taken.',
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.admins')
            ->with('success', 'Administrator account created successfully.');
    }

    public function appUsers(): Response
    {
        return Inertia::render('admin/users/AppUsers', [
            'users' => User::query()
                ->where('role', UserRole::AppUser)
                ->latest()
                ->get()
                ->map(fn (User $user) => $user->toAdminApiArray()),
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        if (! $user->isAppUser()) {
            abort(403, 'Only app user accounts can be deleted.');
        }

        if ($user->profile_photo !== null) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()
            ->route('admin.app-users')
            ->with('success', 'App user deleted successfully.');
    }
}
