<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Enums\SubmissionSource;

final class SubmissionSourceAndEmbedUrlsTest extends TestCase
{
    public function test_submission_source_cases(): void
    {
        $this->assertSame('voodbuilder', SubmissionSource::Voodbuilder->value);
        $this->assertSame('site', SubmissionSource::Site->value);
        $this->assertSame('embed', SubmissionSource::Embed->value);
        $this->assertSame('admin', SubmissionSource::Admin->value);
        $this->assertCount(4, SubmissionSource::cases());
        $this->assertSame(
            ['voodbuilder', 'site', 'embed', 'admin'],
            array_keys(SubmissionSource::options()),
        );
    }
}
