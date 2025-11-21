<?php

declare(strict_types=1);

namespace Postnl\Sdk\Config;

use Postnl\Sdk\Enums\Version;

final readonly class ClientConfig
{
    public const SANDBOX_BASE_URI     = 'https://api-sandbox.postnl.nl/';
    private const PRODUCTION_BASE_URI = 'https://api.postnl.nl/';
    private const TIMEOUT             = 10;
    private const CONNECT_TIMEOUT     = 5;
    private const MAX_RETRIES         = 3;
    private const RETRY_DELAY_MS      = 1000;
    private const VERIFY_SSL          = true;
    private const DEBUG               = false;
    private const LOG_REQUEST         = false;
    private const LOG_RESPONSE        = false;
    public const SOURCE_SYSTEM        = 'N/A'; // TODO: '35' - Woo, '25' - Shopware
    private const API_VERSION         = Version::V4->value;
    /** Derived from $isSandbox */
    public string $baseUri;

    private ApiKeySecret $apiKeySecret;

    public function __construct(
        #[\SensitiveParameter] string $apiKey,
        public bool $isSandbox = true,
        public int $timeout = self::TIMEOUT,
        public int $connectTimeout = self::CONNECT_TIMEOUT,
        public int $maxRetries = self::MAX_RETRIES,
        public int $retryDelayMs = self::RETRY_DELAY_MS,
        public bool $verifySsl = self::VERIFY_SSL,
        public bool $debug = self::DEBUG,
        public bool $logRequest = self::LOG_REQUEST,
        public bool $logResponse = self::LOG_RESPONSE,
        public string $sourceSystem = self::SOURCE_SYSTEM,
        public int $apiVersion = self::API_VERSION,
    ) {
        $this->apiKeySecret = new ApiKeySecret($apiKey);
        $this->baseUri      = $this->isSandbox ? self::SANDBOX_BASE_URI : self::PRODUCTION_BASE_URI;
    }

    /**
     * Explicit accessor — only call this inside auth middleware.
     */
    public function apiKey(): string
    {
        return $this->apiKeySecret->getApiKey();
    }

    /**
     * @param array{
     *   apiKey?: string,
     *   isSandbox?: bool,
     *   timeout?: int,
     *   connectTimeout?: int,
     *   maxRetries?: int,
     *   retryDelayMs?: int,
     *   verifySsl?: bool,
     *   debug?: bool,
     *   logRequest?: bool,
     *   logResponse?: bool,
     *   sourceSystem?: string,
     *   apiVersion?: int,
     * } $config
     */
    public static function fromArray(array $config): self
    {
        return new self(
            apiKey: (string) ($config['apiKey'] ?? ''),
            isSandbox: (bool) ($config['isSandbox'] ?? true),
            timeout: (int) ($config['timeout'] ?? self::TIMEOUT),
            connectTimeout: (int) ($config['connectTimeout'] ?? self::CONNECT_TIMEOUT),
            maxRetries: (int) ($config['maxRetries'] ?? self::MAX_RETRIES),
            retryDelayMs: (int) ($config['retryDelayMs'] ?? self::RETRY_DELAY_MS),
            verifySsl: (bool) ($config['verifySsl'] ?? self::VERIFY_SSL),
            debug: (bool) ($config['debug'] ?? self::DEBUG),
            logRequest: (bool) ($config['logRequest'] ?? self::LOG_REQUEST),
            logResponse: (bool) ($config['logResponse'] ?? self::LOG_RESPONSE),
            sourceSystem: (string) ($config['sourceSystem'] ?? self::SOURCE_SYSTEM),
            apiVersion: (int) ($config['apiVersion'] ?? self::API_VERSION),
        );
    }

    public static function fromEnv(): self // TODO: remove after testing???
    {
        return new self(
            apiKey: (string) (getenv('POSTNL_API_KEY') ?: ''),
            isSandbox: (bool) (getenv('POSTNL_ENVIRONMENT') !== 'production'),
            timeout: (int) (getenv('POSTNL_HTTP_TIMEOUT') ?: self::TIMEOUT),
            connectTimeout: (int) (getenv('POSTNL_CONNECT_TIMEOUT') ?: self::CONNECT_TIMEOUT),
            maxRetries: (int) (getenv('POSTNL_MAX_RETRIES') ?: self::MAX_RETRIES),
            retryDelayMs: (int) (getenv('POSTNL_RETRY_DELAY_MS') ?: self::RETRY_DELAY_MS),
            verifySsl: (bool) (getenv('POSTNL_VERIFY_SSL') === 'true'),
            debug: (bool) (getenv('POSTNL_DEBUG') === 'true'),
            logRequest: (bool) (getenv('POSTNL_LOG_REQUEST') === 'true'),
            logResponse: (bool) (getenv('POSTNL_LOG_RESPONSE') === 'true'),
            sourceSystem: (string) (getenv('POSTNL_SOURCE_SYSTEM') ?: self::SOURCE_SYSTEM),
            apiVersion: (int) (getenv('POSTNL_API_VERSION') ?: self::API_VERSION),
        );
    }
}
