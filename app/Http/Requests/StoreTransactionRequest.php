<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'type' => ['required', 'in:credit,debit'],
            'status' => ['required', 'in:pending,completed,failed,reversed'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
