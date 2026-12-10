<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

enum ApiVersion: string
{
    case V1 = '1.0';
    case Legacy = 'legacy';

    public function endpoints(): EndpointsInterface
    {
        return match ($this) {
            self::V1 => new V1Endpoints(),
            self::Legacy => new LegacyEndpoints(),
        };
    }
}
