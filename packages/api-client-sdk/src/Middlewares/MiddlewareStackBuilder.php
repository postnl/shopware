<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use GuzzleHttp\HandlerStack;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Logger\Redactors\LogRedactor;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Builds the handler stack in *direct* order:
 * The first middleware registered is the first executed on the request path.
 */
final class MiddlewareStackBuilder
{
    private HandlerStack $stack;

    /**
     */
    public function __construct(?HandlerStack $stack = null)
    {
        $this->stack = $stack ?? HandlerStack::create();
    }

    /**
     * @return $this
     */
    public function withApiKeyAuth(ClientConfig $config): self
    {
        $this->stack->unshift(
            (new ApiKeyAuthMiddleware($config))->create(),
            ApiKeyAuthMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return $this
     */
    public function withLogging(
        ClientConfig $config,
        ?LoggerInterface $logger = null,
        ?RedactorInterface $redactor = null
    ): self {
        $logger   ??= new NullLogger();
        $redactor ??= new LogRedactor();

        $this->stack->unshift(
            (new LogMiddleware($logger, $config, $redactor))->create(),
            LogMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return $this
     */
    public function withRetry(ClientConfig $config, ?LoggerInterface $logger = null): self
    {
        $logger ??= new NullLogger();

        $this->stack->unshift(
            (new RetryMiddleware(
                logger: $logger,
                maxRetries: $config->maxRetries,
                baseDelayMs: $config->retryDelayMs
            ))->create(),
            RetryMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return $this
     */
    public function withTraceId(): self
    {
        $this->stack->unshift(
            (new TraceIdMiddleware())->create(),
            TraceIdMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return $this
     */
    public function withUserAgent(ClientConfig $config): self
    {
        $this->stack->unshift(
            (new UserAgentMiddleware($config))->create(),
            UserAgentMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return $this
     */
    public function withSourceSystemHeader(ClientConfig $config): self
    {
        $this->stack->unshift(
            (new SourceSystemMiddleware($config))->create(),
            SourceSystemMiddleware::NAME
        );

        return $this;
    }

    /**
     * @return HandlerStack
     */
    public function build(): HandlerStack
    {
        return $this->stack;
    }

    /**
     * The order of middlewares is important
     * @param ClientConfig $config
     * @param LoggerInterface|null $logger
     * @param RedactorInterface|null $redactor
     * @return self
     */
    public function withDefaults(
        ClientConfig $config,
        ?LoggerInterface $logger = null,
        ?RedactorInterface $redactor = null
    ): self {

        $logger   ??= new NullLogger();
        $redactor ??= new LogRedactor();

        return $this
            ->withTraceId()
            ->withLogging(
                config: $config,
                logger: $logger,
                redactor: $redactor
            )   // TODO: logs now include trace ids
            ->withRetry(config: $config, logger: $logger)
            ->withApiKeyAuth(config: $config)
            ->withUserAgent(config: $config)
            ->withSourceSystemHeader(config: $config);
    }
}
