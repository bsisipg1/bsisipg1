<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
        $validated = $this->validateAdminCredentials($request);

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

    public function updateAdmin(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdminAccount($user);

        $validated = $this->validateAdminCredentials($request, $user, includePassword: false);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        return redirect()
            ->route('admin.admins')
            ->with('success', 'Administrator account updated successfully.');
    }

    public function resetAdminPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdminAccount($user);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        $user->tokens()->delete();

        return redirect()
            ->route('admin.admins')
            ->with('success', 'Administrator password reset successfully.');
    }

    public function destroyAdmin(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdminAccount($user);

        if ($request->user()?->is($user)) {
            return redirect()
                ->route('admin.admins')
                ->with('error', 'You cannot delete your own administrator account.');
        }

        $adminCount = User::query()->where('role', UserRole::Admin)->count();

        if ($adminCount <= 1) {
            return redirect()
                ->route('admin.admins')
                ->with('error', 'At least one administrator account must remain.');
        }

        if ($user->profile_photo !== null) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()
            ->route('admin.admins')
            ->with('success', 'Administrator account deleted successfully.');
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

    private function ensureAdminAccount(User $user): void
    {
        if (! $user->isAdmin()) {
            abort(404);
        }
    }

    /**
     * @return array{name: string, email_local: string, email: string, password?: string}
     */
    private function validateAdminCredentials(
        Request $request,
        ?User $user = null,
        bool $includePassword = true,
    ): array {
        $emailLocal = strtolower((string) $request->input('email_local', ''));
        $emailLocal = preg_replace('/@.*$/', '', $emailLocal) ?? '';
        $emailLocal = trim($emailLocal);

        $request->merge([
            'email_local' => $emailLocal,
            'email' => $emailLocal !== '' ? $emailLocal.'@baaotourism.com' : '',
        ]);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email_local' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9._+-]+$/',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
        ];

        if ($includePassword) {
            $rules['password'] = ['required', 'confirmed', Password::defaults()];
        }

        return $request->validate($rules, [
            'email_local.required' => 'Please enter an email username.',
            'email_local.regex' => 'Use only letters, numbers, dots, underscores, plus, or hyphens.',
            'email.unique' => 'This administrator email is already taken.',
        ]);
    }
}
