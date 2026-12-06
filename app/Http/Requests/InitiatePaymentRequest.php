<?php

namespace App\Http\Requests;

use App\Rules\KenyanPhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new KenyanPhone],
            'amount' => ['required', 'integer', 'min:1', 'max:250000'],
            'account_reference' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:13'],
        ];
    }

    public function normalizedPhone(): string
    {
        return PhoneNumber::normalize($this->validated('phone'));
    }
}
