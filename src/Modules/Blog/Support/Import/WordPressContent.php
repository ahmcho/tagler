<?php

namespace Tagler\Modules\Blog\Support\Import;

/**
 * Turns stored WordPress content into plain HTML: block comments, the classic editor's blank lines and the core
 * shortcodes. Shortcodes of plugins and themes cannot run here, so only their text stays.
 */
final readonly class WordPressContent
{
    private const string BLOCK_TAGS = 'address|article|aside|blockquote|details|div|dl|figure|footer|form|h[1-6]|header|hr|iframe|ol|p|pre|section|table|ul|video|audio';

    /**
     * @param  array<int, string>  $files  attachment id => address
     */
    public function __construct(private array $files) {}

    public function toHtml(string $content): string
    {
        $isBlockEditor = str_contains($content, '<!-- wp:');
        $content = str_replace("\r\n", "\n", $content);
        $content = $this->shortcodes($content);
        $content = (string) preg_replace('/<!--.*?-->/s', '', $content);

        return trim($isBlockEditor ? $content : $this->paragraphs($content));
    }

    private function shortcodes(string $content): string
    {
        $content = (string) preg_replace_callback(
            '/\[caption[^\]]*\](.*?)\[\/caption\]/s',
            function (array $match): string {
                preg_match('/^\s*((?:<a\b[^>]*>\s*)?<img\b[^>]*>(?:\s*<\/a>)?)(.*)$/s', $match[1], $parts);

                return $parts === [] ? $match[1] : "\n\n<figure>{$parts[1]}<figcaption>".trim($parts[2])."</figcaption></figure>\n\n";
            },
            $content,
        );

        $content = (string) preg_replace_callback('/\[gallery\b([^\]]*)\]/', function (array $match): string {
            preg_match('/\b(?:ids|include)=["\']?([\d,\s]+)/', $match[1], $ids);
            $urls = array_filter(array_map(fn (string $id): ?string => $this->files[(int) $id] ?? null, explode(',', $ids[1] ?? '')));

            return "\n\n".implode("\n\n", array_map(fn (string $url): string => '<figure><img src="'.e($url).'"></figure>', $urls))."\n\n";
        }, $content);

        $content = (string) preg_replace('/\[embed[^\]]*\]\s*(https?:\/\/[^\s\[]+)\s*\[\/embed\]/', '<a href="$1">$1</a>', $content);

        // Names with an underscore or with attributes are shortcodes. `[1]` and `[sic]` are text.
        return (string) preg_replace('/\[\/?(?:[a-z][a-z0-9-]*_[a-z0-9_-]*(?:\s[^\]]*)?|[a-z][a-z0-9-]*\s+[a-z_-]+=["\'][^\]]*|(?:audio|video|playlist|caption|gallery|embed))\s*\/?\]/i', '', $content);
    }

    /**
     * The classic editor stores a blank line for a paragraph and a line end for a line break.
     */
    private function paragraphs(string $content): string
    {
        // Blank lines inside <pre> are text.
        $kept = [];
        $content = (string) preg_replace_callback('/<pre\b.*?<\/pre>/si', function (array $match) use (&$kept): string {
            $kept[] = $match[0];

            return "\n\n<pre>".(count($kept) - 1)."</pre>\n\n";
        }, $content);

        $content = (string) preg_replace('/(<(?:'.self::BLOCK_TAGS.')\b[^>]*>)/i', "\n\n$1", $content);
        $content = (string) preg_replace('/(<\/(?:'.self::BLOCK_TAGS.')>|<hr\b[^>]*>)/i', "$1\n\n", $content);

        $chunks = array_map(function (string $chunk): string {
            $chunk = trim($chunk);

            return $chunk === '' || preg_match('/^<\/?(?:'.self::BLOCK_TAGS.'|li|dt|dd|tr|td|th|thead|tbody|tfoot|figcaption|summary|source)\b/i', $chunk) === 1
                ? $chunk
                : '<p>'.str_replace("\n", "<br>\n", $chunk).'</p>';
        }, preg_split('/\n\s*\n/', $content) ?: []);

        return (string) preg_replace_callback(
            '/<pre>(\d+)<\/pre>/',
            fn (array $match): string => $kept[(int) $match[1]] ?? $match[0],
            implode("\n", array_filter($chunks, filled(...))),
        );
    }
}
