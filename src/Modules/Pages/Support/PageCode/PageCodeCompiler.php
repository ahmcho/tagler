<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\PhpExecutableFinder;
use Tagler\Modules\Pages\Exceptions\PageCodeException;

/**
 * Turns a page's code section into a PHP file that returns an instance of an anonymous `PageCode` class. The file is
 * named by the hash of its source, so an edit writes a new file and OPcache caches each version. Requiring the same
 * file again reuses its class, so a long-running Octane worker never redeclares anything.
 *
 * The code section holds the class body: methods, properties and constants. `use` imports at its top become imports
 * of the file. Line 1 of the code section is line 3 of the file.
 */
final readonly class PageCodeCompiler
{
    /** Lines the file adds before the first line of the code section. */
    public const int LINE_OFFSET = 2;

    /**
     * The syntax error of a code section, with its line in the code section, or null when the code parses.
     *
     * @return array{line: int, message: string}|null
     */
    public function syntaxError(string $code): ?array
    {
        $path = tempnam(sys_get_temp_dir(), 'page-code-');
        File::put($path, $this->source($code));

        try {
            $result = Process::run([(new PhpExecutableFinder)->find(false) ?: 'php', '-d', 'display_errors=stderr', '-l', $path]);
        } finally {
            File::delete($path);
        }

        if ($result->successful()) {
            return null;
        }

        $output = $result->errorOutput().$result->output();

        if (preg_match('/error:\s*(.+?) in .+? on line (\d+)/', $output, $matches) !== 1) {
            return ['line' => 1, 'message' => trim($output)];
        }

        return ['line' => max(1, (int) $matches[2] - self::LINE_OFFSET), 'message' => $matches[1]];
    }

    /**
     * Writes the file of a code section when it is missing, and returns its path.
     */
    public function compile(string $code): string
    {
        $source = $this->source($code);
        $directory = (string) config('modules.pages.code.path');
        $path = $directory.'/'.sha1($source).'.php';

        if (! File::exists($path)) {
            File::ensureDirectoryExists($directory);

            // Write then rename, so a parallel request never requires a half-written file.
            $temporary = $path.'.'.bin2hex(random_bytes(4)).'.tmp';
            File::put($temporary, $source);
            File::move($temporary, $path);
        }

        return $path;
    }

    /**
     * A fresh instance of a code section's class.
     *
     * @throws PageCodeException
     */
    public function load(string $code): PageCode
    {
        $path = $this->compile($code);

        try {
            $instance = require $path;
        } catch (\ParseError $error) {
            throw new PageCodeException(__('pages.errors.code_runtime', [
                'line' => max(1, $error->getLine() - self::LINE_OFFSET),
                'message' => $error->getMessage(),
            ]), previous: $error);
        }

        return $instance;
    }

    /**
     * The PHP file of a code section. A leading `<?php` and any `use` imports at the top are moved to the first line,
     * and blank lines keep their place, so a line number in the file is always the code line plus `LINE_OFFSET`.
     */
    private function source(string $code): string
    {
        $code = str_replace("\r\n", "\n", $code);
        $code = (string) preg_replace('/^\s*<\?php\b/', '', $code, 1);
        $imports = [];

        $body = (string) preg_replace_callback(
            '/\A(?:\s*use\s+[\w\\\\]+(?:\s+as\s+\w+)?\s*;)+/',
            function (array $matches) use (&$imports): string {
                preg_match_all('/use\s+[\w\\\\]+(?:\s+as\s+\w+)?\s*;/', $matches[0], $statements);
                $imports = $statements[0];

                return str_repeat("\n", substr_count($matches[0], "\n"));
            },
            $code,
        );

        return '<?php '.implode(' ', $imports)."\n"
            .'return new class extends \\'.PageCode::class." {\n"
            .$body."\n};\n";
    }
}
