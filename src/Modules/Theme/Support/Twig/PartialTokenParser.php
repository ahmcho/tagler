<?php

namespace Tagler\Modules\Theme\Support\Twig;

use Twig\Node\Expression\Binary\ConcatBinary;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\IncludeNode;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * `{% partial 'name' with {...} only %}`: an include of `partials/{name}`. The partial sees the outer variables and
 * the `with` values, or only the `with` values when `only` is given.
 */
final class PartialTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $line = $token->getLine();
        $name = new ConcatBinary(new ConstantExpression('partials/', $line), $this->parser->parseExpression(), $line);
        $stream = $this->parser->getStream();
        $variables = $stream->nextIf(Token::NAME_TYPE, 'with') ? $this->parser->parseExpression() : null;
        $only = $stream->nextIf(Token::NAME_TYPE, 'only') !== null;

        $stream->expect(Token::BLOCK_END_TYPE);

        return new IncludeNode($name, $variables, $only, false, $line);
    }

    public function getTag(): string
    {
        return 'partial';
    }
}
