<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class WorkingDays
{
    /** Add working days, skipping the weekend set in config/sprs.php (Friday and Saturday). */
    public static function add(CarbonImmutable $from, int $days): CarbonImmutable
    {
        $weekend = config('sprs.weekend_days');
        $d = $from;
        while ($days > 0) {
            $d = $d->addDay();
            if (! in_array($d->dayOfWeek, $weekend, true)) {
                $days--;
            }
        }

        return $d;
    }
}
