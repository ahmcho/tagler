<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tagler\Modules\Pages\Enums\PageCodeHookEnum;
use Tagler\Modules\Pages\Exceptions\PageCodeException;
use Tagler\Modules\Pages\Models\Page;
use Throwable;

/**
 * Runs the code section of a page before the theme renders it: `onInit()`, `onStart()`, then `onEnd()`, each only
 * when the code defines it. The container calls each method, so it may type-hint services. A method that returns a
 * response stops the page, and that response is sent instead. Otherwise the variables the code set go to Twig.
 *
 * The code section runs only when `modules.pages.code.enabled` is on.
 */
final readonly class PageCodeRunner
{
    public function __construct(private PageCodeCompiler $compiler) {}

    /**
     * Whether code sections run and can be edited.
     */
    public static function isEnabled(): bool
    {
        return (bool) config('modules.pages.code.enabled');
    }

    /**
     * The response that replaces the page, or the variables for Twig. The variables are plain arrays and scalars,
     * because the Twig sandbox allows no methods or properties: models and collections become arrays and dates
     * become strings.
     *
     * @return Response|array<string, mixed>
     *
     * @throws PageCodeException
     */
    public function run(Page $page, string $locale, Request $request): Response|array
    {
        if (! self::isEnabled() || blank($page->code)) {
            return [];
        }

        $code = $this->compiler->load((string) $page->code);
        $code->boot($request, $page, $locale);

        foreach (PageCodeHookEnum::cases() as $hook) {
            if (! method_exists($code, $hook->value)) {
                continue;
            }

            $response = $this->toResponse($this->call($code, $hook->value, $page), $request);

            if ($response !== null) {
                return $response;
            }
        }

        /** @var array<string, mixed> $variables */
        $variables = json_decode((string) json_encode($code->variables(), JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR), true) ?? [];

        return $variables;
    }

    /**
     * Calls one lifecycle method. An HTTP exception, such as `abort(404)`, passes through. Any other error is logged
     * and rethrown with the line of the code section.
     *
     * @throws PageCodeException
     */
    private function call(PageCode $code, string $method, Page $page): mixed
    {
        try {
            return app()->call($code->{$method}(...));
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $error) {
            $exception = new PageCodeException(__('pages.errors.code_runtime', [
                'line' => $this->codeLine($error),
                'message' => $error->getMessage(),
            ]), previous: $error);

            Log::channel('pages')->error($exception->getMessage(), ['page_id' => $page->id, 'method' => $method]);

            throw $exception;
        }
    }

    /**
     * The line of the code section where an error happened: the error's own line when the code threw it, else the
     * deepest call from the code in its trace. Zero when the code section is not in the trace.
     */
    private function codeLine(Throwable $error): int
    {
        $directory = (string) config('modules.pages.code.path');
        $frames = [['file' => $error->getFile(), 'line' => $error->getLine()], ...$error->getTrace()];

        foreach ($frames as $frame) {
            if (str_starts_with((string) ($frame['file'] ?? ''), $directory)) {
                return max(1, (int) ($frame['line'] ?? 0) - PageCodeCompiler::LINE_OFFSET);
            }
        }

        return 0;
    }

    private function toResponse(mixed $result, Request $request): ?Response
    {
        if ($result instanceof Responsable) {
            return $result->toResponse($request);
        }

        return $result instanceof Response ? $result : null;
    }
}
