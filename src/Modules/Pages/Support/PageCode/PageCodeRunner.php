<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Pages\Enums\PageCodeHookEnum;
use Tagler\Modules\Pages\Exceptions\PageCodeException;
use Throwable;

/**
 * Runs the code section of a page or post before the theme renders it. The container calls each method, so it may
 * type-hint services. A method that returns a response stops the page, and that response is sent instead.
 * Otherwise the variables the code set go to Twig.
 *
 * A GET runs `onInit()`, `onStart()` and `onEnd()`, each only when the code defines it.
 *
 * A POST names a handler in the `X-Tagler-Handler` header or the `_handler` field, for example `onSubmit`. It runs
 * `onInit()`, then the handler. An AJAX request (one that wants JSON) then gets the variables as JSON. A form post
 * goes on with `onStart()` and `onEnd()`, and the page renders. A handler must be a public `on{Event}()` method of
 * the code itself and not a lifecycle method; any other POST is a 404. CSRF protection applies to every POST.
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
    public function run(Model $record, string $locale, Request $request): Response|array
    {
        $isPost = $request->isMethod('POST');
        $source = (string) $record->getAttribute('code');

        if (! self::isEnabled() || $source === '') {
            abort_if($isPost, Response::HTTP_NOT_FOUND);

            return [];
        }

        $code = $this->compiler->load($source);
        $code->boot($request, $record, $locale);
        $handler = $isPost ? $this->handlerOf($code, $request) : null;

        $methods = $handler === null
            ? array_map(fn (PageCodeHookEnum $hook): string => $hook->value, PageCodeHookEnum::cases())
            : [PageCodeHookEnum::Init->value, $handler, ...($request->expectsJson() ? [] : [PageCodeHookEnum::Start->value, PageCodeHookEnum::End->value])];

        foreach ($methods as $method) {
            if (! method_exists($code, $method)) {
                continue;
            }

            $response = $this->toResponse($this->call($code, $method, $record), $request);

            if ($response !== null) {
                return $response;
            }
        }

        $variables = $this->plain($code->variables());

        return $handler !== null && $request->expectsJson() ? response()->json($variables) : $variables;
    }

    /**
     * The handler a POST names. A missing name, a lifecycle method, a method the code does not declare itself or one
     * that is not public is a 404.
     */
    private function handlerOf(PageCode $code, Request $request): string
    {
        $name = (string) ($request->header(HttpHeaderEnum::XTaglerHandler->value) ?? $request->input('_handler', ''));

        $isHandler = preg_match('/^on[A-Z]\w*$/', $name) === 1
            && PageCodeHookEnum::tryFrom($name) === null
            && method_exists($code, $name)
            && (new ReflectionMethod($code, $name))->isPublic()
            && (new ReflectionMethod($code, $name))->getDeclaringClass()->isAnonymous();

        abort_unless($isHandler, Response::HTTP_NOT_FOUND);

        return $name;
    }

    /**
     * Calls one method of the code. An HTTP exception, such as `abort(404)`, and a validation error pass through.
     * Any other error is logged and rethrown with the line of the code section.
     *
     * @throws PageCodeException
     */
    private function call(PageCode $code, string $method, Model $record): mixed
    {
        try {
            return app()->call($code->{$method}(...));
        } catch (HttpExceptionInterface|ValidationException $exception) {
            throw $exception;
        } catch (Throwable $error) {
            $exception = new PageCodeException(__('pages.errors.code_runtime', [
                'line' => $this->codeLine($error),
                'message' => $error->getMessage(),
            ]), previous: $error);

            Log::channel('pages')->error($exception->getMessage(), [
                'record' => $record->getMorphClass(),
                'id' => $record->getKey(),
                'method' => $method,
            ]);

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

    /**
     * The variables as plain arrays and scalars.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    private function plain(array $variables): array
    {
        /** @var array<string, mixed>|null $plain */
        $plain = json_decode((string) json_encode($variables, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR), true);

        return $plain ?? [];
    }

    private function toResponse(mixed $result, Request $request): ?Response
    {
        if ($result instanceof Responsable) {
            return $result->toResponse($request);
        }

        return $result instanceof Response ? $result : null;
    }
}
