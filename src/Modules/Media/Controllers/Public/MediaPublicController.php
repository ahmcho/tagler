<?php

namespace Tagler\Modules\Media\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Media\Enums\CacheControlEnum;
use Tagler\Modules\Media\Enums\ContentDispositionEnum;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;

/**
 * Serves public files by uuid, so the storage path never appears in a URL. Private files are never
 * served here: they need a signed link or an authorized admin route.
 */
class MediaPublicController extends Controller
{
    public function show(Media $file): HttpResponse
    {
        abort_unless($file->visibility === MediaVisibilityEnum::Public, Response::HTTP_NOT_FOUND);

        return Storage::disk($file->disk)->response($file->path, $file->original_name, [
            HttpHeaderEnum::ContentType->value => $file->mime_type,
            HttpHeaderEnum::CacheControl->value => CacheControlEnum::PublicHour->value,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
            HttpHeaderEnum::ContentSecurityPolicy->value => HttpHeaderValueEnum::SandboxCsp->value,
        ], ContentDispositionEnum::Inline->value);
    }

    public function conversion(Media $file, string $conversion): HttpResponse
    {
        abort_unless($file->visibility === MediaVisibilityEnum::Public, Response::HTTP_NOT_FOUND);

        $data = $file->metadata['conversions'][$conversion] ?? null;

        abort_if($data === null, Response::HTTP_NOT_FOUND);

        return Storage::disk($file->disk)->response($data['path'], null, [
            HttpHeaderEnum::ContentType->value => $data['mime_type'],
            HttpHeaderEnum::CacheControl->value => CacheControlEnum::PublicHour->value,
            HttpHeaderEnum::XContentTypeOptions->value => HttpHeaderValueEnum::NoSniff->value,
        ], ContentDispositionEnum::Inline->value);
    }
}
