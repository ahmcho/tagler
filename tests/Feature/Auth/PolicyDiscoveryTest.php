<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Policies\ActivityLogPolicy;
use Tagler\Modules\Auth\Policies\PermissionPolicy;
use Tagler\Modules\Auth\Policies\RolePolicy;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Policies\PostPolicy;
use Tagler\Modules\Blog\Policies\SeriesPolicy;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Models\MediaFolder;
use Tagler\Modules\Media\Policies\MediaFolderPolicy;
use Tagler\Modules\Media\Policies\MediaPolicy;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Policies\NotificationMessagePolicy;
use Tagler\Modules\Notifications\Policies\SubscriberPolicy;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Policies\PagePolicy;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Settings\Policies\SettingPolicy;
use Tagler\Modules\Translation\Models\Translation;
use Tagler\Modules\Translation\Policies\TranslationPolicy;

test('each model resolves to its policy without a manual registration', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
})->with([
    [User::class, UserPolicy::class],
    [Role::class, RolePolicy::class],
    [Permission::class, PermissionPolicy::class],
    [ActivityLog::class, ActivityLogPolicy::class],
    [Media::class, MediaPolicy::class],
    [MediaFolder::class, MediaFolderPolicy::class],
    [Page::class, PagePolicy::class],
    [Post::class, PostPolicy::class],
    [Series::class, SeriesPolicy::class],
    [NotificationMessage::class, NotificationMessagePolicy::class],
    [Subscriber::class, SubscriberPolicy::class],
    [Setting::class, SettingPolicy::class],
    [Translation::class, TranslationPolicy::class],
]);
