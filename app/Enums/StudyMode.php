<?php

namespace App\Enums;

/**
 * How far past the due queue a study session goes. Due stops when nothing is due; More re-practises seen cards for
 * no credits; New keeps introducing unseen cards past today's new-card budget, paying credits for each first learn.
 */
enum StudyMode: string
{
    case Due = 'due';
    case More = 'more';
    case New = 'new';

    public static function fromFlags(bool $more, bool $new): self
    {
        return match (true) {
            $new => self::New,
            $more => self::More,
            default => self::Due,
        };
    }
}
