<?php

declare(strict_types=1);

namespace Postnl\Sdk\Auth;

use Postnl\Sdk\Enums\HttpHeader;
use Psr\Http\Message\RequestInterface;

readonly class ApiKeyAuth implements AuthInterface
{
    public function __construct(
        #[\SensitiveParameter]
        private string $apiKey,
        private string $headerName = HttpHeader::API_KEY->value,
    ) {
    }

    /**
     * Returns the middleware callable for Guzzle's stack.
     */
    public function authenticate(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                if (!$request->hasHeader($this->headerName)) {
                    $request = $request->withHeader($this->headerName, $this->apiKey);
                }

                return $handler($request, $options);
            };
        };
    }
}
