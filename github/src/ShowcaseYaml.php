<?php

declare(strict_types=1);

namespace Gll\Hub\Github;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/** The named values of a showcase file, when it holds only what it may. */
final class ShowcaseYaml
{
    private const MAX_BYTES = 262144;
    /** The code reads these as text, before the contract's rules see the entry. */
    private const STRINGS = ['language', 'title', 'summary', 'cover', 'demo_media', 'demo_widget', 'milestone'];

    /**
     * @param list<string> $allowed
     * @return array<string, mixed>
     */
    public static function values(string $yaml, string $file, array $allowed): array
    {
        self::checkSize($yaml, $file);
        try {
            $values = Yaml::parse($yaml);
        } catch (ParseException $e) {
            throw new InvalidShowcase("{$file} is not valid YAML: {$e->getMessage()}", 0, $e);
        }
        if (! is_array($values) || array_is_list($values)) {
            throw new InvalidShowcase("{$file} is not a set of named values");
        }

        $refused = array_diff(array_keys($values), $allowed);
        if ($refused !== []) {
            throw new InvalidShowcase("{$file} cannot hold: " . implode(', ', $refused));
        }
        foreach (self::STRINGS as $key) {
            if (isset($values[$key]) && ! is_string($values[$key])) {
                throw new InvalidShowcase("{$file}: \"{$key}\" must be text");
            }
        }

        return $values;
    }

    public static function checkSize(string $text, string $file): void
    {
        if (strlen($text) > self::MAX_BYTES) {
            throw new InvalidShowcase("{$file} is larger than " . self::MAX_BYTES . ' bytes');
        }
    }
}
