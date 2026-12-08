<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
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
                Rule::exists('recipients', 'id')
                    ->where('customer_id', $this->input('customerId')),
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

    /**
     * The brief requires 400 for invalid input (Laravel's default is 422).
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Invalid input.',
            'errors'  => $validator->errors(),
        ], 400));
    }
}