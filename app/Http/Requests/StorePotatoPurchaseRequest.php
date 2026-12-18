<?php

namespace App\Http\Requests;

use App\Support\Fmt;
use Illuminate\Foundation\Http\FormRequest;

class StorePotatoPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware owner
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['price_per_kg' => Fmt::digits($this->input('price_per_kg'))]);
    }

    public function rules(): array
    {
        return [
            'purchase_date' => ['required', 'date'],
            'type' => ['required', 'in:weekly,retail'],
            'supplier_name' => ['required', 'string', 'max:100'],
            'qty_kg' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'price_per_kg' => ['required', 'integer', 'min:1', 'max:1000000'],
            'payment_type' => ['required', 'in:credit,cash'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'purchase_date' => 'tanggal kulakan', 'type' => 'jenis kulakan', 'supplier_name' => 'supplier',
            'qty_kg' => 'jumlah (kg)', 'price_per_kg' => 'harga per kg', 'payment_type' => 'pembayaran',
        ];
    }
}
