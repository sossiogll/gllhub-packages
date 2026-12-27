<?php

declare(strict_types=1);

namespace Gll\Hub\Github;

use Gll\Hub\Contracts\Content\Field;
use Gll\Hub\Portfolio\Types\Project;

/** A `showcase.<language>.md`: YAML front matter with what a language says, then the free text. */
final readonly class ShowcaseText
{
    private const FRONT_MATTER = '/\A(?:\xEF\xBB\xBF)?---[ \t]*\R(.*?)^---[ \t]*(?:\R|\z)(.*)\z/ms';

    /** @param array<string, mixed> $values */
    private function __construct(public array $values, public string $body)
    {
    }

    public static function parse(string $text, string $file): self
    {
        ShowcaseYaml::checkSize($text, $file);
        if (preg_match(self::FRONT_MATTER, $text, $parts) !== 1) {
            throw new InvalidShowcase("{$file} does not start with a front matter between two --- lines");
        }

        return new self(ShowcaseYaml::values($parts[1], $file, self::keys()), trim($parts[2]));
    }

    /** What the translation says wins, what it leaves out is the original's. */
    public function translatedBy(self $translation): self
    {
        return new self(
            array_replace($this->values, $translation->values),
            $translation->body === '' ? $this->body : $translation->body,
        );
    }

    /** @return list<string> */
    private static function keys(): array
    {
        $fields = array_filter(Project::definition()->fields, static fn (Field $f): bool => $f->translatable && ! $f->curated);

        return ['title', 'summary', ...array_diff(array_map(static fn (Field $f): string => $f->key, $fields), ProjectFacts::KEYS)];
    }
}
