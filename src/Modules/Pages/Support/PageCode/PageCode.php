<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use ArrayAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Tagler\Modules\Pages\Models\Page;

/**
 * The parent class of a page's or post's code section, which is `$this` inside the code. The code defines the
 * lifecycle methods `onInit()`, `onStart()` and `onEnd()`. Each runs before the page renders, in that order, and may
 * return a response that replaces the page. Any other public `on{Event}()` method is a handler that a POST to the
 * page calls (see PageCodeRunner). `$this['name'] = $value` passes a variable to the theme's Twig.
 *
 * @implements ArrayAccess<string, mixed>
 */
abstract class PageCode implements ArrayAccess
{
    public Request $request;

    /** The page or post that renders. */
    public Model $record;

    /** The page that renders, or null for a post. */
    public ?Model $page = null;

    /** The post that renders, or null for a page. */
    public ?Model $post = null;

    public string $locale;

    /** @var array<string, mixed> */
    private array $variables = [];

    /**
     * Gives the code the request, the page or post, and the locale it renders.
     */
    final public function boot(Request $request, Model $record, string $locale): void
    {
        $this->request = $request;
        $this->record = $record;
        $this->page = $record instanceof Page ? $record : null;
        $this->post = $record instanceof Page ? null : $record;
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
