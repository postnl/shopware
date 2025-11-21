<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception;

use Postnl\Sdk\Data\DataInterface;

interface ResponseExceptionDataAwareInterface extends ResponseExceptionAwareInterface
{
    public function getResponseExceptionData(): ?DataInterface;
}
