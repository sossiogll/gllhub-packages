<?php

declare(strict_types=1);

namespace Gll\Hub\Github;

use Gll\Hub\Contracts\Content\Field;
use Gll\Hub\Portfolio\Types\Project;

/** `settings.yml`: the language of the original, and the values every language shares. */
final readonly class ShowcaseSettings
{
    /** @param array<string, mixed> $values without the language */
    private function __construct(public string $language, public array $values)
    {
    }

    public static function parse(string $yaml, string $file): self
    {
        $values = ShowcaseYaml::values($yaml, $file, ['language', ...self::keys()]);
        $language = $values['language'] ?? throw new InvalidShowcase("{$file} does not say the \"language\" of the original");
        unset($values['language']);

        // The colour reaches a stylesheet, and an unquoted # would make it a YAML comment.
        if (array_key_exists('color', $values) && (! is_string($values['color']) || preg_match('/^#[0-9a-f]{6}$/i', $values['color']) !== 1)) {
            throw new InvalidShowcase("{$file}: \"color\" must be a quoted hex colour such as \"#D4FF3A\"");
        }
        if (($values['demo'] ?? null) === 'widget' && ! isset($values['demo_widget'])) {
            throw new InvalidShowcase("{$file}: \"demo: widget\" needs \"demo_widget\", the name of the widget");
        }
        $related = $values['related'] ?? [];
        if (! is_array($related) || ! array_is_list($related) || array_filter($related, is_string(...)) !== $related) {
            throw new InvalidShowcase("{$file}: \"related\" must be a list of names");
        }

        return new self($language, $values);
    }

    /** @return list<string> */
    private static function keys(): array
    {
        $fields = array_filter(Project::definition()->fields, static fn (Field $f): bool => ! $f->translatable && ! $f->curated);

        return array_values(array_diff(array_map(static fn (Field $f): string => $f->key, $fields), ProjectFacts::KEYS));
    }
}
