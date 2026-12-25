<?php

namespace Tagler\Modules\Blog\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Tagler\Modules\Blog\Database\Factories\BlogImportDumpFactory;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;

/**
 * A dump that is loaded in the import server, with its read-only login.
 *
 * @property int $id
 * @property BlogImportSourceEnum $source
 * @property string $file_name
 * @property string $database
 * @property string $username
 * @property string $password
 * @property string $prefix
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 *
 * @method static \Tagler\Modules\Blog\Database\Factories\BlogImportDumpFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['source', 'file_name', 'database', 'username', 'password', 'prefix'])]
#[Table(name: 'blog_import_dumps')]
#[UseFactory(BlogImportDumpFactory::class)]
class BlogImportDump extends Model
{
    /** @use HasFactory<BlogImportDumpFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $hidden = ['password'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['source' => BlogImportSourceEnum::class, 'password' => 'encrypted'];
    }
}
