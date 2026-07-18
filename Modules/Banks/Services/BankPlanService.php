<?php

namespace Modules\Banks\Services;

use Illuminate\Support\Collection;

class BankPlanService
{
    /**
     * Group bank plan rows by bank code for UI/API consumption.
     */
    public function groupPlansByBankCode(Collection $banks, Collection $plans): array
    {
        $bankCodes = $banks->pluck('code')->filter()->values()->toArray();
        $grouped = array_fill_keys($bankCodes, []);

        foreach ($plans as $plan) {
            if (! isset($plan->bank_code) || ! in_array($plan->bank_code, $bankCodes, true)) {
                continue;
            }

            $grouped[$plan->bank_code][] = $plan->name;
        }

        foreach ($grouped as $bankCode => $names) {
            $grouped[$bankCode] = array_values(array_unique($names));
        }

        return array_filter($grouped, static fn (array $names) => count($names) > 0);
    }
}
