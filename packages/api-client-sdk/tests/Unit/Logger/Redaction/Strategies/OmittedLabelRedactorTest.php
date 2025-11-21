<?php

declare(strict_types=1);

namespace Tests\Unit\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\Strategies\BinaryContentOmitter;
use Tests\Feature\AbstractTestCase;

class OmittedLabelRedactorTest extends AbstractTestCase
{
    private BinaryContentOmitter $redactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redactor = new BinaryContentOmitter();
    }

    public function testReturnsLabelForStringInput(): void
    {
        $result = $this->redactor->redactParam('secret');
        $this->assertSame(BinaryContentOmitter::MASK_VALUE, $result);
    }

    public function testReturnsLabelForEmptyString(): void
    {
        $result = $this->redactor->redactParam('');
        $this->assertSame(BinaryContentOmitter::MASK_VALUE, $result);
    }
}
