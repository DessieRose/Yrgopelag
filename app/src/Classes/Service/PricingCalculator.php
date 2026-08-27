<?php

declare(strict_types=1);

namespace App\Service;

use DateTime;

/**
 * Pure pricing math for a booking - number of nights, room cost, add-on
 * feature cost and the loyalty discount. Extracted out of
 * process_booking.php so the same rules can be reused/tested on their own.
 */
class PricingCalculator
{
    public function nightsBetween(DateTime $arrival, DateTime $departure): int
    {
        return (int) $arrival->diff($departure)->format('%a');
    }

    public function roomCost(float $nightlyRate, int $nights): float
    {
        return $nightlyRate * $nights;
    }

    /** @param array<array{price: float|int}> $features */
    public function featuresCost(array $features): float
    {
        $total = 0.0;
        foreach ($features as $feature) {
            $total += (float) $feature['price'];
        }

        return $total;
    }

    public function loyaltyDiscount(float $totalCost, int $discountPercent): float
    {
        return $totalCost * ($discountPercent / 100);
    }
}
