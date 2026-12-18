<?php

namespace Tagler\Modules\Blog\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tagler\Modules\Blog\Database\Factories\PostRevisionFactory;

/**
 * A saved copy of a post's locale-independent data, its cover and every translation with its meta, taken on each
 * explicit save.
 *
 * @property int $id
 * @property int $post_id
 * @property int|null $user_id
 * @property array<string, mixed> $snapshot
 * @property CarbonInterface $created_at
 * @property-read Post $post
 * @property-read User|null $user
 *
 * @method static \Tagler\Modules\Blog\Database\Factories\PostRevisionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision wherePostId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision whereSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PostRevision whereUserId($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'post_revisions')]
#[UseFactory(PostRevisionFactory::class)]
#[Fillable(['post_id', 'user_id', 'snapshot'])]
class PostRevision extends Model
{
    /** @use HasFactory<PostRevisionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
