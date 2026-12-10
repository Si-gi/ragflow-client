<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Model;

enum AssistantType: string
{
    case Chat = 'chat';
    case Agent = 'agent';
}
