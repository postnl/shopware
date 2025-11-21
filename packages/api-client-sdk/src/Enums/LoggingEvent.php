<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum LoggingEvent: string
{
    case Request  = 'SDK.Request';
    case Response = 'SDK.Response';
    case Error    = 'SDK.Error';
}
