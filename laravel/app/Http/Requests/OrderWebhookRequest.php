<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class OrderWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bitrix_order_id' => ['required', 'integer', 'min:1'],
            'account_number' => ['sometimes', 'string', 'max:64'],
            'status_id' => ['sometimes', 'string', 'max:32'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'user_id' => ['sometimes', 'integer', 'min:1'],
            'items' => ['sometimes', 'array'],
            'items.*.product_id' => ['required_with:items', 'integer'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.001'],
            'items.*.price' => ['required_with:items', 'numeric', 'min:0'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Тело запроса некорректно.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
