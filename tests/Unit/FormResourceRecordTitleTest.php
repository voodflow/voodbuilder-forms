<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\Form;

final class FormResourceRecordTitleTest extends TestCase
{
    public function test_record_title_attribute_is_name(): void
    {
        $this->assertSame('name', FormResource::getRecordTitleAttribute());
        $this->assertTrue(FormResource::hasRecordTitle());
    }

    public function test_record_title_uses_form_name(): void
    {
        $form = new Form(['name' => 'Accesso locali per tesi']);

        $this->assertSame('Accesso locali per tesi', FormResource::getRecordTitle($form));
    }
}
