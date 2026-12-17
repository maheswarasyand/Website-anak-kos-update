<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $avatarUrl = null;

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            $avatarUrl = route('profile.avatar', $user);
        }

        return view('pages.profile', [
            'user' => $user,
            'avatarUrl' => $avatarUrl,
        ]);
    }

    public function avatar(Request $request, User $user)
    {
        abort_unless($request->user()->is($user), 403);
        $path = $user->avatar_path;
        abort_unless(is_string($path) && preg_match('#^avatars/[A-Za-z0-9_.-]+\.(jpg|jpeg|png|webp)$#i', $path) && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request): RedirectResponse
    {
        $isChangingPassword = $request->filled('password');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => $isChangingPassword
                ? ['required', 'current_password']
                : ['nullable'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $request->user();
        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;

        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'public');

            if ($newAvatarPath === false) {
                throw new RuntimeException('Avatar could not be stored.');
            }
        }

        $user->name = $validated['name'];

        if ($newAvatarPath !== null) {
            $user->avatar_path = $newAvatarPath;
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($newAvatarPath !== null && $oldAvatarPath !== null && ! Storage::disk('public')->delete($oldAvatarPath)) {
            report(new RuntimeException('The previous user avatar could not be deleted.'));
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
