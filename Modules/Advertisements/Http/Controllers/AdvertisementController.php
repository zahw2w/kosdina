<?php

namespace Modules\Advertisements\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Advertisements\Actions\ArchiveAdvertisementAction;
use Modules\Advertisements\Actions\CreateAdvertisementAction;
use Modules\Advertisements\Actions\DeleteAdvertisementAction;
use Modules\Advertisements\Actions\PauseAdvertisementAction;
use Modules\Advertisements\Actions\ResumeAdvertisementAction;
use Modules\Advertisements\Actions\SubmitAdvertisementAction;
use Modules\Advertisements\Actions\UpdateAdvertisementAction;
use Modules\Advertisements\DTO\AdvertisementDTO;
use Modules\Advertisements\Models\Advertisement;
use Modules\Advertisements\DTO\LoanOfferDTO;
use Modules\Advertisements\Http\Requests\StoreAdvertisementRequest;
use Modules\Advertisements\Http\Requests\SubmitAdvertisementRequest;
use Modules\Advertisements\Http\Requests\UpdateAdvertisementRequest;
use Modules\Banks\Models\BankLoanProduct;
use Modules\Banks\Models\LoanProduct;
use Modules\Shared\Base\BaseController;

class AdvertisementController extends BaseController
{
    public function __construct(
        protected CreateAdvertisementAction $createAdvertisementAction,
        protected UpdateAdvertisementAction $updateAdvertisementAction,
        protected SubmitAdvertisementAction $submitAdvertisementAction,
        protected PauseAdvertisementAction $pauseAdvertisementAction,
        protected ResumeAdvertisementAction $resumeAdvertisementAction,
        protected ArchiveAdvertisementAction $archiveAdvertisementAction,
        protected DeleteAdvertisementAction $deleteAdvertisementAction,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [], 'message' => 'Advertisements retrieved successfully.']);
    }

    public function store(StoreAdvertisementRequest $request): JsonResponse
    {
        $loanOffer = null;
        if ($request->filled('loan_offer')) {
            $planData = $this->resolveLoanOfferPlanData((int) $request->input('loan_offer.loan_plan_id'));

            $installmentCount = $planData['installment_count'] ?? (int) $request->input('loan_offer.installment_count');
            $salePrice = (float) $request->input('loan_offer.sale_price');
            $monthlyInstallment = $salePrice > 0 && $installmentCount > 0
                ? round($salePrice / $installmentCount)
                : (float) $request->input('loan_offer.monthly_installment');

            $loanOffer = new LoanOfferDTO(
                bankId: $request->input('loan_offer.bank_id'),
                loanPlanId: $request->input('loan_offer.loan_plan_id'),
                branchId: $request->input('loan_offer.branch_id'),
                loanTypeId: $request->input('loan_offer.loan_type_id'),
                loanAmount: (float) $request->input('loan_offer.loan_amount'),
                salePrice: $salePrice,
                interestRate: $planData['interest_rate'] ?? null,
                installmentCount: $installmentCount,
                monthlyInstallment: $monthlyInstallment,
                totalRepayment: (float) $request->input('loan_offer.total_repayment'),
                remainingInstallments: (int) $request->input('loan_offer.remaining_installments'),
                guarantorRequired: (bool) $request->input('loan_offer.guarantor_required', false),
                guarantorCount: (int) $request->input('loan_offer.guarantor_count', 0),
                checkRequired: (bool) $request->input('loan_offer.check_required', false),
                promissoryNoteRequired: (bool) $request->input('loan_offer.promissory_note_required', false),
                collateralRequired: (bool) $request->input('loan_offer.collateral_required', false),
                transferFee: (float) $request->input('loan_offer.transfer_fee', 0),
                additionalCost: (float) $request->input('loan_offer.additional_cost', 0),
                isNegotiable: (bool) $request->input('loan_offer.is_negotiable', false),
                escrowEnabled: (bool) $request->input('loan_offer.escrow_enabled', false),
                vipGuarantee: (bool) $request->input('loan_offer.vip_guarantee', false),
                contractReady: (bool) $request->input('loan_offer.contract_ready', false),
                isOnline: (bool) $request->input('loan_offer.is_online', true),
                isInPerson: (bool) $request->input('loan_offer.is_in_person', true),
            );
        }

        $dto = new AdvertisementDTO(
            title: $request->input('title'),
            description: $request->input('description'),
            shortDescription: $request->input('short_description'),
            provinceId: $request->input('province_id'),
            cityId: $request->input('city_id'),
            status: 'Draft',
            visibility: $request->input('visibility', 'Public'),
            priority: (int) $request->input('priority', 0),
            userId: $request->user()?->id,
            loanProductId: $request->input('loan_product_id'),
            loanOffer: $loanOffer,
        );

        $result = $this->createAdvertisementAction->execute($dto);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement created successfully.']);
    }

    protected function resolveLoanOfferPlanData(int $loanPlanId): array
    {
        if (! $loanPlanId) {
            return [];
        }

        if (
            Schema::hasTable('bank_loan_products') &&
            $plan = BankLoanProduct::query()->find($loanPlanId)
        ) {
            return [
                'interest_rate' => $plan->interest_rate,
                'installment_count' => $plan->installment_count,
                'duration_months' => $plan->duration_months,
            ];
        }

        if (
            Schema::hasTable('loan_products') &&
            $plan = LoanProduct::query()->find($loanPlanId)
        ) {
            return [
                'interest_rate' => $plan->interest_rate,
                'installment_count' => $plan->installment_count,
                'duration_months' => $plan->duration_months,
            ];
        }

        return [];
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [], 'message' => 'Advertisement retrieved successfully.']);
    }

    public function update(UpdateAdvertisementRequest $request, int $id): JsonResponse
    {
        $result = $this->updateAdvertisementAction->execute($id, $request->validated());

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement updated successfully.']);
    }

    public function destroy(int $id): JsonResponse
    {
        $result = $this->deleteAdvertisementAction->execute($id);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement deleted successfully.']);
    }

    public function submit(SubmitAdvertisementRequest $request, $id): JsonResponse
    {
        $advertisement = Advertisement::findOrFail($id);

        $result = $this->submitAdvertisementAction->execute($request->user(), $advertisement, [
            'reason' => $request->input('reason'),
            'comment' => $request->input('comment'),
            'ip' => $request->ip(),
            'device' => $request->header('User-Agent'),
        ]);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement submitted successfully.']);
    }

    public function pause(Request $request, int $id): JsonResponse
    {
        $result = $this->pauseAdvertisementAction->execute($id);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement paused successfully.']);
    }

    public function resume(Request $request, int $id): JsonResponse
    {
        $result = $this->resumeAdvertisementAction->execute($id);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement resumed successfully.']);
    }

    public function archive(Request $request, int $id): JsonResponse
    {
        $result = $this->archiveAdvertisementAction->execute($id);

        return response()->json(['success' => true, 'data' => $result, 'message' => 'Advertisement archived successfully.']);
    }
}

