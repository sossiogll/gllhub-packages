<?php

declare(strict_types=1);

namespace Gll\Hub\Github;

use Gll\Hub\Contracts\Exceptions\InvalidConfiguration;
use Gll\Hub\Contracts\Package\Context;
use Gll\Hub\Contracts\Package\Credential;
use Gll\Hub\Contracts\Package\Setting;
use Gll\Hub\Contracts\Package\SettingType;
use Gll\Hub\Contracts\Source\ExternalEntry;
use Gll\Hub\Contracts\Source\Source;
use Gll\Hub\Contracts\Source\SourceDefinition;
use Gll\Hub\Portfolio\Types\Project;

/**
 * An account's public repositories with the showcase topic. The listing is
 * complete, so a repository that loses the topic or goes private leaves the site.
 */
final class ShowcaseRepositories implements Source
{
    public const KEY = 'repositories';
    public const ACCOUNT = 'account';
    public const TOKEN = 'token';

    public static function definition(): SourceDefinition
    {
        return new SourceDefinition(
            key: self::KEY,
            label: 'GitHub showcase repositories',
            produces: [Project::KEY],
            instanceSettings: [
                new Setting(self::ACCOUNT, 'GitHub account', SettingType::String, required: true, help: 'Exactly as GitHub writes it: webhooks find this source by that name.'),
            ],
            instanceCredentials: [
                new Credential(self::TOKEN, 'GitHub token', help: 'Read access to public repositories and to Projects (read:project).'),
            ],
            defaultIntervalMinutes: 360,
            description: 'A public repository with the showcase topic becomes a project, from its .github/showcase/ folder or, without one, its description and README.',
        );
    }

    public function pull(Context $context): iterable
    {
        $api = GithubApi::for($context, self::TOKEN);
        $account = self::account($context);

        foreach ($api->repositoriesOf($account, self::ACCOUNT) as $repository) {
            if ($repository->isShowcaseOf($account)) {
                yield from $this->entries($context, $api, $repository);
            }
        }
    }

    /** @return iterable<ExternalEntry> */
    private function entries(Context $context, GithubApi $api, Repository $repository): iterable
    {
        $content = RepositoryContent::read($api, $repository);
        $showcase = ShowcaseFolder::read($api, $content);

        if ($showcase === null) {
            yield ProjectEntry::fromReadme($content);

            return;
        }

        try {
            $settings = $showcase->settings();
        } catch (InvalidShowcase $e) {
            // Which language is the original is not known, so no language may look gone: each id it could have is refused.
            yield $this->refused($context, $repository, null, $e);
            foreach ($showcase->languages() as $language) {
                yield $this->refused($context, $repository, $language, $e);
            }

            return;
        }

        foreach (array_unique([$settings->language, ...$showcase->languages()]) as $language) {
            $translation = $language === $settings->language ? null : $language;
            try {
                yield ProjectEntry::fromShowcase($content, $settings, $showcase->text($language, $settings->language), $translation);
            } catch (InvalidShowcase $e) {
                yield $this->refused($context, $repository, $translation, $e);
            }
        }
    }

    private function refused(Context $context, Repository $repository, ?string $translation, InvalidShowcase $reason): ExternalEntry
    {
        $context->logger()->warning('Showcase file refused', [
            'repository' => $repository->fullName(),
            'translation' => $translation,
            'reason' => $reason->getMessage(),
        ]);

        return ProjectEntry::refused($repository, $translation, $reason->getMessage());
    }

    private static function account(Context $context): string
    {
        $account = trim((string) $context->setting(self::ACCOUNT, ''));
        if (preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/', $account) !== 1) {
            throw new InvalidConfiguration(self::ACCOUNT, 'A GitHub account has letters, digits and dashes only.');
        }

        return $account;
    }
}
