<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum HttpHeader: string
{
    case CONTENT_TYPE = 'Content-Type';
    case CONTENT_LENGTH = 'Content-Length';
    case CONTENT_ENCODING = 'Content-Encoding';
    case CONTENT_LANGUAGE = 'Content-Language';
    case CONTENT_DISPOSITION = 'Content-Disposition';

    case ACCEPT = 'Accept';
    case ACCEPT_ENCODING = 'Accept-Encoding';
    case ACCEPT_LANGUAGE = 'Accept-Language';
    case ACCEPT_CHARSET = 'Accept-Charset';

    case AUTHORIZATION = 'Authorization';
    case WWW_AUTHENTICATE = 'WWW-Authenticate';

    case CACHE_CONTROL = 'Cache-Control';
    case ETAG = 'ETag';
    case IF_NONE_MATCH = 'If-None-Match';
    case IF_MODIFIED_SINCE = 'If-Modified-Since';
    case LAST_MODIFIED = 'Last-Modified';
    case EXPIRES = 'Expires';

    case LOCATION = 'Location';
    case REFERER = 'Referer';
    case USER_AGENT = 'User-Agent';
    case HOST = 'Host';
    case ORIGIN = 'Origin';

    case ACCESS_CONTROL_ALLOW_ORIGIN = 'Access-Control-Allow-Origin';
    case ACCESS_CONTROL_ALLOW_METHODS = 'Access-Control-Allow-Methods';
    case ACCESS_CONTROL_ALLOW_HEADERS = 'Access-Control-Allow-Headers';
    case ACCESS_CONTROL_ALLOW_CREDENTIALS = 'Access-Control-Allow-Credentials';

    // Custom headers applied in the SDK:
    case X_REQUESTED_WITH = 'X-Requested-With';
    case X_CSRF_TOKEN = 'X-CSRF-Token';
    case API_KEY = 'apiKey';

    public function commonValue(): ?string
    {
        return match ($this) {
            self::CONTENT_TYPE, self::ACCEPT => 'application/json',
            self::CONTENT_ENCODING => 'gzip',
            self::CACHE_CONTROL => 'no-cache',
            self::ACCESS_CONTROL_ALLOW_ORIGIN => '*',
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    public function with(string $value): array
    {
        return [$this->value => $value];
    }
}
