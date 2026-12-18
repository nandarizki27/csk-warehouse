<?php

namespace App\Http\Requests;

use App\Support\Fmt;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => Fmt::digits($this->input('amount'))]);
    }

    public function rules(): array
    {
        return [
            'paid_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['paid_date' => 'tanggal bayar', 'amount' => 'nominal'];
    }
}
