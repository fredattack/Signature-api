<?php

namespace App\Enums;

enum ReportReason: string
{
    /** The person in the picture wants it gone: hidden at once, then examined. */
    case ItsMe = 'its_me';
    case Fake = 'fake';
    case Insult = 'insult';
    case Sexual = 'sexual';
    case Danger = 'danger';
    case Impersonation = 'impersonation';
    case Other = 'other';
    /** The fan does not agree with a decision. */
    case Appeal = 'appeal';

    /**
     * @return array<int, string>
     */
    public static function choices(): array
    {
        return array_values(array_diff(array_column(self::cases(), 'value'), [self::Appeal->value]));
    }
}
