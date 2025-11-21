<?php

declare(strict_types=1);

namespace Tests\Unit\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\Strategies\FullMaskRedactor;
use Tests\Feature\AbstractTestCase;

class FullMaskRedactorTest extends AbstractTestCase
{
    private FullMaskRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redactor = new FullMaskRedactor();
    }

    public function testAlwaysReturnsMaskForStringInput(): void
    {
        $result = $this->redactor->redactParam('supersecret123');
        $this->assertSame(FullMaskRedactor::MASK_VALUE, $result);
    }

    public function testAlwaysReturnsMaskForEmptyString(): void
    {
        $result = $this->redactor->redactParam('');
        $this->assertSame(FullMaskRedactor::MASK_VALUE, $result);
    }
}
