<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Requests\ProfileDeleteRequest;
use App\Modules\Auth\Requests\ProfileUpdateRequest;
use App\Modules\Auth\Support\LastAdminGuard;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use App\Modules\Meta\Rules\SocialImageRule;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user() ?? abort(401);
        $avatar = $user->singleMedia(User::AVATAR_COLLECTION);

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'avatar' => SocialImageRule::accepts($avatar) ? $avatar?->uuid : null,
            'bio' => array_map(fn (array $values): string => $values['bio'] ?? '', $user->load('translations')->translationsMap()),
            'bioMaxLength' => ProfileUpdateRequest::BIO_MAX_LENGTH,
            'locales' => array_map(fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
                'country' => config("modules.pages.locale_countries.{$locale['code']}"),
            ], config('app.supported_locales', [])),
            'strings' => [
                'avatar' => __('translations.settings.avatar'),
                'avatar_description' => __('translations.settings.avatar_description'),
                'bio' => __('translations.settings.bio'),
                'bio_description' => __('translations.settings.bio_description'),
                'bio_counter' => __('translations.settings.bio_counter'),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, MediaRepositoryContract $media): RedirectResponse
    {
        $user = $request->user() ?? abort(401);

        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($request->exists('avatar')) {
            $this->syncAvatar($user, $request->filled('avatar') ? $media->findByUuid((string) $request->validated('avatar')) : null);
        }

        $user->syncTranslations(array_map(fn (?string $bio): array => ['bio' => $bio], $request->validated('bio', [])));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, LastAdminGuard $lastAdminGuard): RedirectResponse
    {
        $user = $request->user() ?? abort(401);

        if ($lastAdminGuard->isLastAdmin($user)) {
            return to_route('profile.edit')->withErrors(['password' => __('translations.users.validation.last_admin_delete')]);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function syncAvatar(User $user, ?Media $avatar): void
    {
        if ($avatar === null) {
            $user->detachCollection(User::AVATAR_COLLECTION);

            return;
        }

        $user->attachSingle(User::AVATAR_COLLECTION, $avatar);
    }
}
