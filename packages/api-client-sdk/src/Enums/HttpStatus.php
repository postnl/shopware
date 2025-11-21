<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

use Postnl\Sdk\Exception\Client\AuthenticationException;
use Postnl\Sdk\Exception\Client\BadRequestException;
use Postnl\Sdk\Exception\Client\ClientFallbackException;
use Postnl\Sdk\Exception\Client\ConflictException;
use Postnl\Sdk\Exception\Client\ForbiddenException;
use Postnl\Sdk\Exception\Client\MethodNotAllowedException;
use Postnl\Sdk\Exception\Client\NotFoundException;
use Postnl\Sdk\Exception\Client\TooManyRequestsException;
use Postnl\Sdk\Exception\Client\UnprocessableEntityException;
use Postnl\Sdk\Exception\Server\BadGatewayException;
use Postnl\Sdk\Exception\Server\Cloudflare\TimeoutOccurredException;
use Postnl\Sdk\Exception\Server\Cloudflare\ConnectionTimedOutException;
use Postnl\Sdk\Exception\Server\Cloudflare\OriginIsUnreachableException;
use Postnl\Sdk\Exception\Server\Cloudflare\WebServerIsDownException;
use Postnl\Sdk\Exception\Server\GatewayTimeoutException;
use Postnl\Sdk\Exception\Server\InternalServerErrorException;
use Postnl\Sdk\Exception\Server\ServerFallbackException;
use Postnl\Sdk\Exception\Server\ServiceUnavailableException;

enum HttpStatus: int
{
    // 1xx: Informational
    case Continue = 100;
    case SwitchingProtocols = 101;
    case Processing = 102;                    // RFC 2518
    case EarlyHints = 103;                    // RFC 8297

    // 2xx: Success
    case Ok = 200;
    case Created = 201;
    case Accepted = 202;
    case NonAuthoritativeInformation = 203;
    case NoContent = 204;
    case ResetContent = 205;
    case PartialContent = 206;
    case MultiStatus = 207;                   // RFC 4918
    case AlreadyReported = 208;               // RFC 5842
    case IMUsed = 226;                        // RFC 3229

    // 3xx: Redirection
    case MultipleChoices = 300;
    case MovedPermanently = 301;
    case Found = 302;
    case SeeOther = 303;
    case NotModified = 304;
    case UseProxy = 305;                      // Deprecated
    case TemporaryRedirect = 307;
    case PermanentRedirect = 308;             // RFC 7538

    // 4xx: Client errors
    case BadRequest = 400;
    case Unauthorized = 401;
    case PaymentRequired = 402;
    case Forbidden = 403;
    case NotFound = 404;
    case MethodNotAllowed = 405;
    case NotAcceptable = 406;
    case ProxyAuthenticationRequired = 407;
    case RequestTimeout = 408;
    case Conflict = 409;
    case Gone = 410;
    case LengthRequired = 411;
    case PreconditionFailed = 412;
    case PayloadTooLarge = 413;
    case URITooLong = 414;
    case UnsupportedMediaType = 415;
    case RangeNotSatisfiable = 416;
    case ExpectationFailed = 417;
    case ImATeapot = 418;                     // RFC 2324
    case MisdirectedRequest = 421;            // RFC 7540
    case UnprocessableEntity = 422;           // RFC 4918
    case Locked = 423;                        // RFC 4918
    case FailedDependency = 424;              // RFC 4918
    case TooEarly = 425;                      // RFC 8470
    case UpgradeRequired = 426;               // RFC 7231
    case PreconditionRequired = 428;          // RFC 6585
    case TooManyRequests = 429;               // RFC 6585
    case RequestHeaderFieldsTooLarge = 431;   // RFC 6585
    case UnavailableForLegalReasons = 451;    // RFC 7725

    // 5xx: Server errors
    case InternalServerError = 500;
    case NotImplemented = 501;
    case BadGateway = 502;
    case ServiceUnavailable = 503;
    case GatewayTimeout = 504;
    case HTTPVersionNotSupported = 505;
    case VariantAlsoNegotiates = 506;         // RFC 2295
    case InsufficientStorage = 507;           // RFC 4918
    case LoopDetected = 508;                  // RFC 5842
    case NotExtended = 510;                   // RFC 2774
    case NetworkAuthenticationRequired = 511; // RFC 6585

    // Non-standard (Cloudflare / CDN)
    case WebServerIsDown = 521;
    case ConnectionTimedOut = 522;
    case OriginIsUnreachable = 523;
    case ATimeoutOccurred = 524;

    /**
     * Get the default reason phrase.
     */
    public function reason(): string
    {
        return match ($this) {
            self::Continue => 'Continue',
            self::SwitchingProtocols => 'Switching Protocols',
            self::Processing => 'Processing',
            self::EarlyHints => 'Early Hints',

            self::Ok => 'OK',
            self::Created => 'Created',
            self::Accepted => 'Accepted',
            self::NonAuthoritativeInformation => 'Non-Authoritative Information',
            self::NoContent => 'No Content',
            self::ResetContent => 'Reset Content',
            self::PartialContent => 'Partial Content',
            self::MultiStatus => 'Multi-Status',
            self::AlreadyReported => 'Already Reported',
            self::IMUsed => 'IM Used',

            self::MultipleChoices => 'Multiple Choices',
            self::MovedPermanently => 'Moved Permanently',
            self::Found => 'Found',
            self::SeeOther => 'See Other',
            self::NotModified => 'Not Modified',
            self::UseProxy => 'Use Proxy',
            self::TemporaryRedirect => 'Temporary Redirect',
            self::PermanentRedirect => 'Permanent Redirect',

            self::BadRequest => 'Bad Request',
            self::Unauthorized => 'Unauthorized',
            self::PaymentRequired => 'Payment Required',
            self::Forbidden => 'Forbidden',
            self::NotFound => 'Not Found',
            self::MethodNotAllowed => 'Method Not Allowed',
            self::NotAcceptable => 'Not Acceptable',
            self::ProxyAuthenticationRequired => 'Proxy Authentication Required',
            self::RequestTimeout => 'Request Timeout',
            self::Conflict => 'Conflict',
            self::Gone => 'Gone',
            self::LengthRequired => 'Length Required',
            self::PreconditionFailed => 'Precondition Failed',
            self::PayloadTooLarge => 'Payload Too Large',
            self::URITooLong => 'URI Too Long',
            self::UnsupportedMediaType => 'Unsupported Media Type',
            self::RangeNotSatisfiable => 'Range Not Satisfiable',
            self::ExpectationFailed => 'Expectation Failed',
            self::ImATeapot => "I'm a teapot",
            self::MisdirectedRequest => 'Misdirected Request',
            self::UnprocessableEntity => 'Unprocessable Entity',
            self::Locked => 'Locked',
            self::FailedDependency => 'Failed Dependency',
            self::TooEarly => 'Too Early',
            self::UpgradeRequired => 'Upgrade Required',
            self::PreconditionRequired => 'Precondition Required',
            self::TooManyRequests => 'Too Many Requests',
            self::RequestHeaderFieldsTooLarge => 'Request Header Fields Too Large',
            self::UnavailableForLegalReasons => 'Unavailable For Legal Reasons',

            self::InternalServerError => 'Internal Server Error',
            self::NotImplemented => 'Not Implemented',
            self::BadGateway => 'Bad Gateway',
            self::ServiceUnavailable => 'Service Unavailable',
            self::GatewayTimeout => 'Gateway Timeout',
            self::HTTPVersionNotSupported => 'HTTP Version Not Supported',
            self::VariantAlsoNegotiates => 'Variant Also Negotiates',
            self::InsufficientStorage => 'Insufficient Storage',
            self::LoopDetected => 'Loop Detected',
            self::NotExtended => 'Not Extended',
            self::NetworkAuthenticationRequired => 'Network Authentication Required',
            // Non-standard (Cloudflare/CDN)
            self::WebServerIsDown => 'Web Server Is Down',                // 521
            self::ConnectionTimedOut => 'Connection Timed Out',           // 522
            self::OriginIsUnreachable => 'Origin Is Unreachable',         // 523
            self::ATimeoutOccurred => 'A Timeout Occurred',               // 524
        };
    }

    /**
     * Check if retry should be applied based on the response code.
     * Default retryable HTTP codes:
     * [408, 429, 500, 502, 503, 504, 521, 522, 524]
     * @see https://github.com/postnl/postnl-ecommerce-sdk-php?tab=readme-ov-file#initialize-the-api-client
     */
    public function isCodeRetryable(): bool
    {
        return match ($this) {
            self::RequestTimeout,         // 408
            // self::PayloadTooLarge,     // Do NOT retry 413, that’s permanent until payload changes.
            self::TooManyRequests,        // 429
            self::InternalServerError,    // 500
            self::BadGateway,             // 502
            self::ServiceUnavailable,     // 503
            self::GatewayTimeout,         // 504
            self::WebServerIsDown,        // 521
            self::ConnectionTimedOut,     // 522
            self::ATimeoutOccurred        // 524
            => true,
            default => false,
        };
    }

    public function getExceptionClass(): ?string
    {
        $exceptionClass = match ($this) {
            self::BadRequest => BadRequestException::class,
            self::Unauthorized => AuthenticationException::class,
            self::Forbidden => ForbiddenException::class,
            self::NotFound => NotFoundException::class,
            self::MethodNotAllowed => MethodNotAllowedException::class,
            self::Conflict => ConflictException::class,
            self::UnprocessableEntity => UnprocessableEntityException::class,
            self::TooManyRequests => TooManyRequestsException::class,

            self::InternalServerError => InternalServerErrorException::class,
            self::BadGateway => BadGatewayException::class,
            self::ServiceUnavailable => ServiceUnavailableException::class,
            self::GatewayTimeout => GatewayTimeoutException::class,

            self::WebServerIsDown => WebServerIsDownException::class,
            self::ConnectionTimedOut => ConnectionTimedOutException::class,
            self::OriginIsUnreachable => OriginIsUnreachableException::class,
            self::ATimeoutOccurred => TimeoutOccurredException::class,

            default => null,
        };

        if ($exceptionClass === null) {
            if ($this->isClientError()) {
                return ClientFallbackException::class;
            }

            if ($this->isServerError()) {
                return ServerFallbackException::class;
            }
        }

        return $exceptionClass;
    }

    /**
     * Check if status code is successful (2xx).
     */
    public function isSuccess(): bool
    {
        return $this->value >= 200 && $this->value < 300;
    }

    /**
     * Check if status code is client error (4xx).
     */
    public function isClientError(): bool
    {
        return $this->value >= 400 && $this->value < 500;
    }

    /**
     * Check if status code is server error (5xx).
     */
    public function isServerError(): bool
    {
        return $this->value >= 500 && $this->value < 600;
    }
}
