<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Http\Resources\TransferResource;
use App\Models\Transfer;
use App\Services\FeeCalculator;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    /**
     * POST /transfers
     */
    public function store(StoreTransferRequest $request): JsonResponse
    {
        $data = $request->validated();

        $amountCents = FeeCalculator::toCents((string) $data['amount']);
        $feeCents    = FeeCalculator::feeInCents($amountCents);
        $totalCents  = $amountCents + $feeCents;

        $transfer = Transfer::create([
            'customer_id'  => $data['customerId'],
            'recipient_id' => $data['recipientId'],
            'amount'       => FeeCalculator::toDecimal($amountCents),
            'fee'          => FeeCalculator::toDecimal($feeCents),
            'total'        => FeeCalculator::toDecimal($totalCents),
            'status'       => Transfer::STATUS_PENDING,
        ]);

        return (new TransferResource($transfer))
            ->response()
            ->setStatusCode(201);
    }
}