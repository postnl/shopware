<?php

namespace Postnl\Sdk\Auth;

interface AccessTokenProvider
{
    /** Return a valid bearer token; refresh if needed. */
    public function getToken(): string;

    /** Invalidate cached token (forces refresh on next getToken). */
    public function invalidate(): void;
}
