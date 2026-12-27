<?php

declare(strict_types=1);

namespace Gll\Hub\Portfolio\Tests;

use Gll\Hub\Contracts\Content\Field;
use Gll\Hub\Contracts\Content\FieldType;
use Gll\Hub\Contracts\Testing\Conformance;
use Gll\Hub\Portfolio\PortfolioPackage;
use Gll\Hub\Portfolio\Types\Article;
use Gll\Hub\Portfolio\Types\Project;
use Gll\Hub\Portfolio\Types\Resume;
use PHPUnit\Framework\TestCase;

final class PortfolioTest extends TestCase
{
    public function test_the_package_conforms(): void
    {
        Conformance::check(new PortfolioPackage());
        $this->addToAssertionCount(1);
    }

    public function test_a_file_that_goes_with_the_text_differs_by_language_and_the_others_do_not(): void
    {
        $byLanguage = [];
        foreach ([Project::definition(), Resume::definition()] as $type) {
            foreach (array_filter($type->fields, static fn (Field $f): bool => $f->type === FieldType::Media) as $field) {
                $byLanguage["{$type->key}.{$field->key}"] = $field->translatable;
            }
        }

        $this->assertSame([
            'project.cover' => false,
            'project.demo_media' => false,
            'project.images' => true,
            'resume.pdf' => true,
        ], $byLanguage);
    }

    public function test_an_article_is_about_one_project_and_may_mention_others(): void
    {
        $article = Article::definition();

        foreach (['project' => false, 'mentions' => true] as $key => $multiple) {
            $field = $article->field($key);
            $this->assertSame([true, $multiple, [Project::KEY]], [$field?->curated, $field?->multiple, $field?->references], $key);
        }
    }
}
