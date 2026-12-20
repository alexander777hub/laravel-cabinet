<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('editItem', $this->attributes->get('order'));
    }

    public function rules(): array
    {
        return [
            'key' => 'required|uuid', 'version' => 'required|integer|min:0',
            'clientName' => 'required|string|max:220', 'quantity' => 'required|integer|between:1,1000000',
            'unit' => 'required|string|max:16', 'status' => 'required|in:matched,pending',
            'supplierName' => 'exclude_if:status,pending|required|string|max:220',
            'supplierSku' => 'exclude_if:status,pending|nullable|string|max:80',
            'unitPriceKopecks' => 'exclude_if:status,pending|required|integer|between:1,900000000',
            'shippingEta' => 'exclude_if:status,pending|nullable|string|max:120',
            'id' => 'prohibited', 'lineTotalKopecks' => 'prohibited',
        ];
    }

    public function messages(): array
    {
        return ['quantity.*' => 'Количество — целое число от 1 до 1 000 000.',
            'unitPriceKopecks.*' => 'Цена должна быть от 0,01 до 9 000 000 ₽.',
            'clientName.*' => 'Введите название товара в заявке.',
            'supplierName.*' => 'Введите название товара поставщика.',
            'unit.*' => 'Укажите единицу измерения.'];
    }
}
