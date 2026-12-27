<?php

declare(strict_types=1);

namespace KMark\Block;

/**
 * The lines of a list item that is being read.
 *
 * @internal
 */
final class ItemBuilder
{
    private string $last;

    /**
     * @var list<string>
     */
    private array $lines;

    public function __construct(string $first)
    {
        $this->lines = [$first];
        $this->last  = $first;
    }

    public function build(): ListItem
    {
        return new ListItem($this->lines);
    }

    /**
     * Blank lines, then a line of the item without its indentation.
     */
    public function indented(int $blanks, string $line): void
    {
        $this->lines = [...$this->lines, ...array_fill(0, $blanks, ''), $line];
        $this->last  = $line;
    }

    public function last(): string
    {
        return $this->last;
    }

    /**
     * A line that goes on with a paragraph without being indented.
     */
    public function lazy(string $line): void
    {
        $this->lines[] = $line;
        $this->last    = $line;
    }
}
