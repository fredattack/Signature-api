<?php

namespace App\Enums;

enum NoticeKind: string
{
    case Approved = 'approved';
    case Hidden = 'hidden';
    case Removed = 'removed';
    case Restored = 'restored';
    case Suspended = 'suspended';
    case Reinstated = 'reinstated';
    /** To the fan who reported: something was done, or nothing was. */
    case ReportFollowed = 'report_followed';
    case ReportClosed = 'report_closed';

    public function canBeContested(): bool
    {
        return in_array($this, [self::Hidden, self::Removed, self::Suspended, self::ReportClosed], true);
    }
}
