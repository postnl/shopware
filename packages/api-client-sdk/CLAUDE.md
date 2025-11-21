# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is the official PostNL PHP SDK, providing wrappers around PostNL v4 APIs. It's a PSR-compliant library built with PHP 8.2+ that supports multiple HTTP clients (Guzzle and PSR-18).

## Development Commands

### Running Tests
```bash
# Run all tests without coverage
composer run test:unit

# Run tests with coverage (generates HTML report in build/coverage-html)
composer run test:coverage

# Run PHPUnit directly with specific options
vendor/bin/phpunit --configuration=phpunit.xml

# Run specific test file
vendor/bin/phpunit tests/Unit/Path/To/TestFile.php

# Run specific test method
vendor/bin/phpunit --filter testMethodName
```

### Code Quality

```bash
# Run PHPCS (PSR-12 code style check)
composer run lint:cs

# Run PHPStan (static analysis at level 6)
composer run lint:stan

# Validate composer.json
composer run lint:composer

# Audit dependencies for vulnerabilities
composer run security:audit

# Run full CI pipeline locally (recommended before commits)
composer run ci
```

### Environment Setup

The SDK uses environment variables for configuration. Key variables:
- `POSTNL_API_KEY`: API key for authentication
- `POSTNL_ENVIRONMENT`: Set to 'production' for production (defaults to sandbox)
- PHPUnit tests read `POSTNL_API_KEY` from phpunit.xml (default: '123')

## Architecture

### Core Design Pattern: Facade + Factory + Versioned Services

The SDK uses a layered architecture with clear separation of concerns:

1. **Entry Point (Facade)**: `src/Client/Postnl.php` serves as the main entry point. Users instantiate this with a `ClientConfig` and then call versioned domain services via fluent interface:
   ```php
   $client->checkout(Version::V1)->checkoutDetails($payload);
   $client->shipmentDelivery(Version::V4)->confirmLabel($payload);
   ```

2. **Factory Pattern**: Each service domain has a factory (e.g., `CheckoutFactory`, `ReturnShipmentFactory`) that creates the appropriate versioned implementation based on the `Version` enum.

3. **Versioned Service Implementations**: Each API version has its own implementation in subdirectories (V1/, V4/). This allows supporting multiple API versions simultaneously without breaking changes.

4. **Transport Layer**: `src/Transport/HttpTransport.php` is the internal HTTP client abstraction. It's not exposed to users and handles the actual HTTP communication via either Guzzle or PSR-18 clients.

### Request/Response Flow

```
User Code
    ↓
Postnl (Facade) → ClientConfig
    ↓
ServiceFactory (e.g., CheckoutFactory)
    ↓
Versioned Service (e.g., CheckoutV1)
    ↓
HttpTransport
    ↓
MiddlewareStackBuilder (applies middlewares)
    ↓
Guzzle/PSR-18 HTTP Client
    ↓
ApiResponse wrapper
```

### Middleware System

The SDK uses a middleware stack (via `MiddlewareStackBuilder`) that applies:
- **ApiKeyAuthMiddleware**: Adds API key authentication
- **OAuth2Middleware**: Handles OAuth2 token management (if configured)
- **RetryMiddleware**: Implements exponential backoff retry logic
- **LogMiddleware**: Logs requests/responses with sensitive data redaction
- **TraceIdMiddleware**: Adds correlation IDs for request tracing
- **UserAgentMiddleware**: Adds User-Agent headers
- **SourceSystemMiddleware**: Adds source system identification

Middlewares are Guzzle middleware (callables) and are configured in `MiddlewareStackBuilder`.

### Key Directories

- **src/Client/**: Main facade (`Postnl.php`), API response wrappers, and response components
- **src/Service/**: Domain services organized by API area (Checkout, ReturnShipment, ShipmentDelivery), each with versioned subdirectories
- **src/Config/**: Configuration classes (`ClientConfig`, `ApiKeySecret`)
- **src/Transport/**: HTTP transport layer and request sender abstractions
- **src/Middlewares/**: Guzzle middleware for cross-cutting concerns
- **src/Auth/**: Authentication providers (API key, OAuth2)
- **src/Enums/**: Type-safe enums (Version, HttpMethod, HttpStatus, etc.)
- **src/Exception/**: Custom exceptions and normalizers
- **src/Logger/**: PSR-3 logging with redaction strategies
- **src/RequestData/**: Request payload builders (excluded from PHPStan and coverage)
- **src/ResponseData/**: Response data structures
- **src/Helpers/**: Utility classes (e.g., LabelGenerator)

### Adding New Services

To add a new service or API endpoint:

1. Create a new directory under `src/Service/` (e.g., `NewService/`)
2. Define an interface (`NewServiceInterface.php`)
3. Create a factory (`NewServiceFactory.php`) that uses version matching
4. Implement versioned service classes in subdirectories (e.g., `V4/NewServiceV4.php`)
5. Add the service method to `src/Client/PostnlInterface.php` and `src/Client/Postnl.php`
6. Create corresponding request/response classes in the versioned directory
7. Add API response wrappers in `src/Client/ApiResponses/`

Follow the existing patterns in Checkout, ReturnShipment, or ShipmentDelivery services.

### Testing Structure

- **tests/Unit/**: Unit tests with mocked dependencies
- **tests/Feature/**: Integration tests (may hit real APIs with sandbox credentials)

Tests follow the same directory structure as `src/`.

### Code Standards

- **PSR-12**: Code style standard enforced by PHPCS
- **PHPStan Level 6**: Static analysis with specific exclusions (see phpstan.neon)
- **PHP 8.2+**: Uses modern PHP features (readonly properties, enums, named arguments)
- **Type Safety**: Strict types (`declare(strict_types=1)`) in all files
- **Immutability**: Config objects use `readonly` to prevent mutation

### Important Notes

- Coverage excludes `src/RequestData/` and `src/Helpers/LabelGenerator.php` (see phpunit.xml)
- PHPStan excludes OAuth, logging, and some transport components (see phpstan.neon)
- The SDK supports both Guzzle and PSR-18 clients through duck typing
- Sensitive data (API keys, tokens) are redacted in logs using `LogRedactor`
- The `ClientConfig` class contains both sandbox and production base URIs