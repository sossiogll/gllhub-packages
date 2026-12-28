<?php

declare(strict_types=1);

namespace Gll\Hub\Packages\Tests;

use Gll\Hub\Contracts\Package\Package;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What Composer and Packagist read of each package, which nothing else would notice being wrong. */
final class ComposerFilesTest extends TestCase
{
    /** @return array<string, array{string, array<string, mixed>}> */
    public static function packages(): array
    {
        $packages = [];
        foreach (glob(dirname(__DIR__) . '/*/composer.json') ?: [] as $file) {
            $packages[basename(dirname($file))] = [dirname($file), json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)];
        }

        return $packages;
    }

    /** @param array<string, mixed> $composer */
    #[DataProvider('packages')]
    public function test_composer_asks_for_the_contract_the_package_declares(string $folder, array $composer): void
    {
        $class = $composer['extra']['gllhub']['package'];
        $package = new $class();
        $this->assertInstanceOf(Package::class, $package);

        // With a lower one Composer would choose this version on a gllHub that then refuses it, instead of an older that fits.
        $this->assertSame('^' . $package->manifest()->contracts, $composer['require']['gllhub/contracts']);
    }

    /** @param array<string, mixed> $composer */
    #[DataProvider('packages')]
    public function test_a_package_is_ready_for_packagist(string $folder, array $composer): void
    {
        $this->assertSame('gllhub-package', $composer['type'], 'the panel of gllHub searches by it');
        $this->assertArrayNotHasKey('version', $composer, 'the tag says it');
        $this->assertFileExists("{$folder}/LICENSE");
        $this->assertFileExists("{$folder}/README.md");
    }
}
