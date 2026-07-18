<?php

namespace Modules\Advertisements\Services;

use App\Models\City;
use Illuminate\Support\Arr;
use Modules\Advertisements\DTO\AdvertisementDTO;
use Modules\Advertisements\DTO\LoanOfferDTO;
use Modules\Shared\Services\LocationService;

class AdvertisementValidationService
{
    public function validateCreate(AdvertisementDTO $dto): void
    {
        $this->assertRequired($dto, ['title', 'description', 'provinceId', 'cityId', 'loanOffer']);

        if ($dto->provinceId && $dto->cityId) {
            $city = City::query()->find($dto->cityId);
            if ($city && (int) $city->province_id !== (int) $dto->provinceId) {
                throw new \InvalidArgumentException('The selected city does not belong to the selected province.');
            }
        }

        if ($dto->loanOffer instanceof LoanOfferDTO) {
            $this->assertRequired($dto->loanOffer, [
                'bankId',
                'loanPlanId',
                'loanAmount',
                'salePrice',
                'interestRate',
                'installmentCount',
                'monthlyInstallment',
                'loanTypeId',
            ]);
        }
    }

    private function assertRequired(object $source, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_array($source)) {
                $value = Arr::get($source, $field);
            } elseif (is_object($source)) {
                $value = property_exists($source, $field) ? $source->{$field} : Arr::get($source, $field);
            } else {
                $value = Arr::get($source, $field);
            }
            if ($value === null || $value === '' || $value === []) {
                throw new \InvalidArgumentException(sprintf('The field "%s" is required.', $field));
            }
        }
    }
}
