<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use ArrayAccess;
use Illuminate\Http\Request;
use Tagler\Modules\Pages\Models\Page;

/**
 * The parent class of a page's code section, which is `$this` inside the code. The code defines the lifecycle
 * methods `onInit()`, `onStart()` and `onEnd()`. Each runs before the page renders, in that order, and may return
 * a response that replaces the page. `$this['name'] = $value` passes a variable to the theme's Twig.
 *
 * @implements ArrayAccess<string, mixed>
 */
abstract class PageCode implements ArrayAccess
{
    public Request $request;

    public Page $page;

    public string $locale;

    /** @var array<string, mixed> */
    private array $variables = [];

    /**
     * Gives the code the request, the page and the locale it renders.
     */
    final public function boot(Request $request, Page $page, string $locale): void
    {
        $this->request = $request;
        $this->page = $page;
        $this->locale = $locale;
        $this->variables = [];
    }

    /**
     * The variables the code set for Twig.
     *
     * @return array<string, mixed>
     */
    final public function variables(): array
    {
        return $this->variables;
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists((string) $offset, $this->variables);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->variables[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->variables[(string) $offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->variables[(string) $offset]);
    }
}
