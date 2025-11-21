<?php

declare(strict_types=1);

namespace Tests\Unit\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\Strategies\PartialMaskRedactor;
use Tests\Feature\AbstractTestCase;

class PartialMaskRedactorTest extends AbstractTestCase
{
    private PartialMaskRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redactor = new PartialMaskRedactor();
    }

    public function testMasksShortStringCompletely(): void
    {
        $result = $this->redactor->redactParam('secret');
        $this->assertSame(PartialMaskRedactor::MASK_VALUE, $result);
    }

    public function testMasksExactlyEightCharactersCompletely(): void
    {
        $result = $this->redactor->redactParam('12345678');
        $this->assertSame(PartialMaskRedactor::MASK_VALUE, $result);
    }

    public function testMasksLongerStringPartially(): void
    {
        $result = $this->redactor->redactParam('abcdefghij');
        $this->assertSame('abcd**ghij', $result);
    }
}
