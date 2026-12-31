<?php

namespace App\Enums;

enum GroupKind: string
{
    case Event = 'event';
    case Star = 'star';
    case City = 'city';
    case Tag = 'tag';
}
