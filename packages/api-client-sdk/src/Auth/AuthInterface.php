<?php

namespace Postnl\Sdk\Auth;

interface AuthInterface
{
    /**
     * @return callable
     */
    public function authenticate(): callable;
}
