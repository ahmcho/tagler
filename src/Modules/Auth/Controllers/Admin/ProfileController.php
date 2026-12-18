<?php

namespace Tagler\Modules\Auth\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Auth\Requests\ProfileDeleteRequest;
use Tagler\Modules\Auth\Requests\ProfileUpdateRequest;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;
use Tagler\Modules\Auth\Support\LastAdminGuard;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class ProfileController extends Controller
{
    use HasLocalization;

    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = auth()->user() ?? abort(HttpResponse::HTTP_UNAUTHORIZED);
        $avatar = $user->singleMedia(MediaCollectionEnum::AvatarCollection->value);

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'avatar' => SocialImageRule::accepts($avatar) ? $avatar?->uuid : null,
            'bio' => array_map(fn (array $values): string => $values['bio'] ?? '', $user->load('translations')->translationsMap()),
            'bioMaxLength' => config('modules.auth.bio_max_length'),
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, UserServiceContract $userService): RedirectResponse
    {
        $user = auth()->user() ?? abort(HttpResponse::HTTP_UNAUTHORIZED);

        $payload = $request->validated();

        $user->fill(Arr::only($payload, ['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($request->exists('avatar')) {
            $userService->updateAvatar($user, $request->filled('avatar') ? (string) $payload['avatar'] : null);
        }

        $user->syncTranslations(array_map(fn (?string $bio): array => ['bio' => $bio], $payload['bio'] ?? []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('translations.settings.profile_updated')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, LastAdminGuard $lastAdminGuard): RedirectResponse
    {
        $user = auth()->user() ?? abort(HttpResponse::HTTP_UNAUTHORIZED);

        if ($lastAdminGuard->isLastAdmin($user)) {
            return to_route('profile.edit')->withErrors(['password' => __('translations.users.validation.last_admin_delete')]);
        }

        auth()->logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
