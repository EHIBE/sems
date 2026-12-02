<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions\Engines;

use App\Features\Standings\DTOs\SegmentDeductionData;

final readonly class ApplySegmentDeductions
{
    private const int WHOLE_HUNDREDTHS = 10000;

    private const int THOUSANDTHS_PER_TENTH = 100;

    /**
     * @param  list<SegmentDeductionData>  $deductions
     */
    public function execute(int $rawThousandths, array $deductions): int
    {
        $pointsThousandths = 0;
        $percentHundredths = 0;

        foreach ($deductions as $deduction) {
            if ($deduction->kind->isPercent()) {
                $percentHundredths += $deduction->percentHundredths;

                continue;
            }

            $pointsThousandths += $deduction->pointsTenths * self::THOUSANDTHS_PER_TENTH;
        }

        $scaled = $rawThousandths * (self::WHOLE_HUNDREDTHS - $percentHundredths) - $pointsThousandths * self::WHOLE_HUNDREDTHS;

        if ($scaled <= 0) {
            return 0;
        }

        return intdiv($scaled + intdiv(self::WHOLE_HUNDREDTHS, 2), self::WHOLE_HUNDREDTHS);
    }
}
