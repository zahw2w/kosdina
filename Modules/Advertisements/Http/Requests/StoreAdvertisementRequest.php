<?php

namespace Modules\Advertisements\Http\Requests;

use App\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'short_description' => 'nullable|string',
            'province_id' => ['required', 'integer', Rule::exists('provinces', 'id')],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'visibility' => 'nullable|string|in:Public,Private,Hidden',
            'priority' => 'nullable|integer',
            'loan_offer' => 'nullable|array',
            'loan_offer.bank_id' => 'required_with:loan_offer|integer',
            'loan_offer.loan_plan_id' => 'required_with:loan_offer|integer',
            'loan_offer.loan_amount' => 'required_with:loan_offer|numeric',
            'loan_offer.sale_price' => 'required_with:loan_offer|numeric',
            'loan_offer.interest_rate' => 'required_with:loan_offer|numeric',
            'loan_offer.installment_count' => 'required_with:loan_offer|integer',
            'loan_offer.monthly_installment' => 'required_with:loan_offer|numeric',
            'loan_offer.loan_type_id' => 'required_with:loan_offer|integer',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $provinceId = $this->input('province_id');
            $cityId = $this->input('city_id');

            if (! $provinceId || ! $cityId) {
                return;
            }

            $city = City::query()->find($cityId);
            if (! $city) {
                return;
            }

            if ((int) $city->province_id !== (int) $provinceId) {
                $validator->errors()->add('city_id', 'شهر انتخاب‌شده با استان انتخاب‌شده هم‌خوانی ندارد.');
            }
        });
    }
}
