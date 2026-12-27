<?php

declare(strict_types=1);

namespace KMark\Block;

use KMark\Attributes;
use KMark\Lines;

/**
 * Bulleted and numbered lists, nested by indentation. A list is loose when a blank line separates its items or
 * the blocks of an item: its text is then in paragraphs; otherwise the text is written without <p>.
 *
 * @internal
 */
final readonly class Lists implements BlockRule
{
    public function __construct(private ItemReader $itemReader = new ItemReader()) {}

    public function match(Lines $lines, BlockContext $blockContext): ?string
    {
        $first = ListMarker::read($lines->peek());

        if (! $first instanceof ListMarker) {
            return null;
        }

        [$items, $loose] = $this->items($lines, $first, $blockContext);

        $tag   = $first->ordered ? 'ol' : 'ul';
        $start = $first->ordered && 1 !== $first->start ? ' start="' . $first->start . '"' : '';
        $html  = array_map(fn (array $item): string => $this->item($item[0], $item[1], $loose), $items);

        return '<' . $tag . $start . ">\n" . implode("\n", $html) . "\n</" . $tag . '>';
    }

    /**
     * The first line of an item can end with "{#id .class}", the attributes of the item.
     *
     * @return array{string, Attributes}
     */
    private function attributes(string $first): array
    {
        if (1 === preg_match('/^(?:#{1,6}[ ]|`{3}|~{3})/', $first)) {
            return [$first, new Attributes()];
        }

        return Attributes::extract($first);
    }

    private function continues(?string $line, ListMarker $listMarker): bool
    {
        $marker = ListMarker::read($line);

        return $marker instanceof ListMarker && $marker->sameList($listMarker);
    }

    /**
     * @param list<string> $blocks
     */
    private function item(Attributes $attributes, array $blocks, bool $loose): string
    {
        $open = '<li' . $attributes->render() . '>';

        if ([] === $blocks) {
            return $open . '</li>';
        }

        if (! $loose) {
            $blocks = array_map($this->tight(...), $blocks);
        }

        $plain = str_starts_with($blocks[0], Paragraph::TIGHT);
        $html  = str_replace(Paragraph::TIGHT, '', implode("\n", $blocks));

        if (! $plain) {
            return $open . "\n" . $html . "\n</li>";
        }

        return 1 === count($blocks) ? $open . $html . '</li>' : $open . $html . "\n</li>";
    }

    /**
     * @return array{list<array{Attributes, list<string>}>, bool} the items, and whether the list is loose
     */
    private function items(Lines $lines, ListMarker $listMarker, BlockContext $blockContext): array
    {
        $items = [];
        $loose = false;

        while ($this->continues($lines->peek(), $listMarker)) {
            $item                 = $this->itemReader->read($lines, ListMarker::read($lines->peek()) ?? $listMarker);
            [$first, $attributes] = $this->attributes($item->lines[0]);
            $content              = [$first, ...array_slice($item->lines, 1)];
            $blocks               = $blockContext->blocks->blocks($content, ! $loose, $loose);
            $items[]              = [$attributes, $blocks];
            $blanks               = $this->itemReader->blanks($lines);

            if (! $this->continues($lines->peek($blanks), $listMarker)) {
                break;
            }

            $loose = $loose || 0 < $blanks;
            $lines->skip($blanks);
        }

        return [$items, $loose];
    }

    /**
     * Only a paragraph has the mark immediately after its opening tag.
     */
    private function tight(string $block): string
    {
        return preg_replace('/^<p(?: [^>]*)?>(' . Paragraph::TIGHT . '.*)<\/p>$/s', '$1', $block) ?? $block;
    }
}
