<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Http\Resources\TransferResource;
use App\Models\Transfer;
use App\Services\FeeCalculator;
use Illuminate\Http\JsonResponse;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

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

        /**
     * GET /transfers/{id}
     */
    public function show(Transfer $transfer): TransferResource
    {
        return new TransferResource($transfer);
    }

    /**
     * PATCH /transfers/{id}/cancel
     * Only PENDING transfers can be cancelled.
     */
    public function cancel(Transfer $transfer): JsonResponse|TransferResource
    {
        // Atomic: the status check and the update happen in ONE query,
        // so two simultaneous requests can't both succeed.
        $updated = Transfer::whereKey($transfer->id)
            ->where('status', Transfer::STATUS_PENDING)
            ->update([
                'status'     => Transfer::STATUS_CANCELLED,
                'updated_at' => now(),
            ]);

        $transfer->refresh();

        if ($updated === 0) {
            return response()->json([
                'message' => "Only PENDING transfers can be cancelled. This transfer is {$transfer->status}.",
            ], 409);
        }

        return new TransferResource($transfer);
    }

    /**
     * GET /customers/{id}/transfers?status=PENDING
     * Newest first, optional status filter.
     */
    public function forCustomer(Request $request, Customer $customer): AnonymousResourceCollection
    {
        $validated = $request->validate(
            ['status' => ['sometimes', Rule::in(Transfer::STATUSES)]],
            ['status.in' => 'status must be one of: PENDING, PAID, FAILED, CANCELLED.'],
        );

        $transfers = $customer->transfers()
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return TransferResource::collection($transfers);
    }
}