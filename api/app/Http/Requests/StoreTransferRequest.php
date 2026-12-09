<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
{
    /**
     * No authentication in this version (see README assumptions).
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customerId' => [
                'bail', 'required', 'integer',
                Rule::exists('customers', 'id'),
            ],
            'recipientId' => [
                'bail', 'required', 'integer',
                Rule::exists('recipients', 'id')->where(function ($query) {
                    // Only use customerId in SQL if it is a valid integer,
                    // otherwise invalid input would reach Postgres and cause a 500.
                    $customerId = filter_var($this->input('customerId'), FILTER_VALIDATE_INT);

                    $query->where('customer_id', $customerId === false ? 0 : $customerId);
                }),
            ],
            'amount' => [
                'bail', 'required', 'numeric', 'decimal:0,2',
                'min:10', 'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customerId.required'  => 'customerId is required.',
            'customerId.integer'   => 'customerId must be a whole number.',
            'customerId.exists'    => 'Customer not found.',
            'recipientId.required' => 'recipientId is required.',
            'recipientId.integer'  => 'recipientId must be a whole number.',
            'recipientId.exists'   => 'Recipient not found for this customer.',
            'amount.required'      => 'amount is required.',
            'amount.numeric'       => 'amount must be a number.',
            'amount.decimal'       => 'amount can have at most 2 decimal places.',
            'amount.min'           => 'amount must be at least USD 10.00.',
            'amount.max'           => 'amount must not exceed USD 1,000.00.',
        ];
    }
}