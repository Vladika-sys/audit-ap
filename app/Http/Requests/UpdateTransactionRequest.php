<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'in:pending,completed,failed,reversed',
                function ($attribute, $value, $fail) {
                    $transaction = $this->route('transaction');
                    if ($transaction->status === 'completed' && $value === 'pending') {
                        $fail('Cannot change a completed transaction back to pending.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
