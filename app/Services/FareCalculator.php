<?php

namespace App\Services;

/**
 * Builds the price breakdown shown before booking and stored with it.
 * Fares are per seat for one flight; children and infants pay a share
 * of the adult fare. Taxes apply to the base fare, the service fee
 * to each seated passenger on each flight.
 */
class FareCalculator
{
    /**
     * @param  array<string, float>  $legFares  leg label => adult fare for that flight
     */
    public function quote(array $legFares, int $adults, int $children, int $infants): array
    {
        $childRate = (float) config('booking.child_fare_rate');
        $infantRate = (float) config('booking.infant_fare_rate');
        $taxRate = (float) config('booking.tax_rate');
        $serviceFee = (float) config('booking.service_fee');

        $legs = [];
        $base = 0.0;

        foreach ($legFares as $label => $fare) {
            $lines = [];
            foreach ([['Adult', $adults, 1.0], ['Child', $children, $childRate], ['Infant', $infants, $infantRate]] as [$type, $count, $rate]) {
                if ($count < 1) {
                    continue;
                }
                $unit = round($fare * $rate, 2);
                $lines[] = ['type' => $type, 'count' => $count, 'unit' => $unit, 'amount' => round($unit * $count, 2)];
            }
            $subtotal = round(array_sum(array_column($lines, 'amount')), 2);
            $base += $subtotal;
            $legs[] = ['label' => $label, 'fare' => (float) $fare, 'lines' => $lines, 'subtotal' => $subtotal];
        }

        $base = round($base, 2);
        $taxes = round($base * $taxRate, 2);
        $fees = round($serviceFee * ($adults + $children) * count($legFares), 2);

        return [
            'legs' => $legs,
            'base' => $base,
            'taxes' => $taxes,
            'tax_rate' => $taxRate,
            'fees' => $fees,
            'service_fee' => $serviceFee,
            'total' => round($base + $taxes + $fees, 2),
        ];
    }
}
