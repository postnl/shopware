<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

interface MiddlewareInterface
{
    /**
     * @return callable
     */
    public function create(): callable;

    /**
     * @return string
     */
    public function getName(): string;
}
