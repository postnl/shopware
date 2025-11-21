<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use Postnl\Sdk\Auth\AccessTokenProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final readonly class OAuth2Middleware implements MiddlewareInterface
{
    public const NAME = 'auth2';

    public function __construct(private AccessTokenProvider $tokens)
    {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                if (!$request->hasHeader('Authorization')) {
                    $request = $request->withHeader('Authorization', 'Bearer ' . $this->tokens->getToken());
                }

                return $handler($request, $options)->then(
                    function (ResponseInterface $response) use ($handler, $request, $options) {
                        if ($response->getStatusCode() !== 401) { // TODO: enums
                            return $response;
                        }

                        $www = $response->getHeaderLine('WWW-Authenticate');
                        $looksInvalid = stripos($www, 'invalid_token') !== false
                            || stripos($www, 'expired') !== false; // TODO: str contains

                        // Permissive: refresh once on any 401.
                        if (!$looksInvalid) {
                            $looksInvalid = true;
                        }

                        if ($looksInvalid) {
                            $this->tokens->invalidate();
                            $fresh = $request->withHeader('Authorization', 'Bearer ' . $this->tokens->getToken());
                            return $handler($fresh, $options);
                        }

                        return $response;
                    }
                );
            };
        };
    }
}
