<?php

namespace App\Enums;

enum PostStatus: string
{
    /** Waits for a person: only its fan sees it. */
    case Pending = 'pending';
    case Visible = 'visible';
    /** Taken down, for good or while someone looks at it. */
    case Hidden = 'hidden';
}
