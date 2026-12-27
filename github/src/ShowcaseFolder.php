<?php

declare(strict_types=1);

namespace Gll\Hub\Github;

use Gll\Hub\Contracts\Content\EntryRules;
use Gll\Hub\Contracts\Exceptions\Unavailable;

/** `.github/showcase/`: what every language shares in `settings.yml`, and one `showcase.<language>.md` for each. */
final readonly class ShowcaseFolder
{
    private const PATH = '.github/showcase/';
    private const SETTINGS = 'settings.yml';
    private const TEXT = '~^\.github/showcase/showcase\.([^/]+)\.md$~';
    private const MAX_LANGUAGES = 20;

    /** @param array<string, string> $texts by what their file name says the language is */
    private function __construct(private ?string $settings, private array $texts)
    {
    }

    /** @return self|null null = the repository has no showcase */
    public static function read(GithubApi $api, RepositoryContent $content): ?self
    {
        $languages = [];
        foreach ($content->files as $path) {
            if (preg_match(self::TEXT, $path, $name) === 1) {
                $languages[] = $name[1];
            }
        }
        if (count($languages) > self::MAX_LANGUAGES) {
            throw new Unavailable(self::PATH . " of {$content->repository->fullName()} has more than " . self::MAX_LANGUAGES . ' languages; stopped rather than read part of them.');
        }

        $file = static fn (string $name): string => $api->listedFile($content->repository, self::PATH . $name, $content->ref);
        $hasSettings = in_array(self::PATH . self::SETTINGS, $content->files, true);
        if ($languages === [] && ! $hasSettings) {
            return null;
        }

        return new self(
            $hasSettings ? $file(self::SETTINGS) : null,
            array_combine($languages, array_map(static fn (string $language): string => $file(self::nameOf($language)), $languages)),
        );
    }

    /** @return list<string> */
    public function languages(): array
    {
        return array_map(strval(...), array_keys($this->texts));
    }

    public function settings(): ShowcaseSettings
    {
        return ShowcaseSettings::parse($this->settings ?? throw new InvalidShowcase(self::SETTINGS . ' is missing'), self::SETTINGS);
    }

    /** What the language says, with the original's where it says nothing. */
    public function text(string $language, string $original): ShowcaseText
    {
        $text = $this->parsed($original);

        return $language === $original ? $text : $text->translatedBy($this->parsed($language));
    }

    private function parsed(string $language): ShowcaseText
    {
        $name = self::nameOf($language);
        if (! EntryRules::isLanguage($language)) {
            throw new InvalidShowcase("{$name}: \"{$language}\" is not a language such as \"en\" or \"pt-BR\"");
        }

        return ShowcaseText::parse($this->texts[$language] ?? throw new InvalidShowcase("{$name} is missing"), $name);
    }

    private static function nameOf(string $language): string
    {
        return "showcase.{$language}.md";
    }
}
