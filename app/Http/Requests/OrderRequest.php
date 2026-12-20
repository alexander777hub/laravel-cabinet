<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function action(): string
    {
        return match ($this->method()) {
            'POST' => 'create','PATCH' => 'update','DELETE' => 'delete'
        };
    }

    public function authorize(): bool
    {
        return $this->user()->can($this->action(), $this->route('order') ?? Order::class);
    }

    public function rules(): array
    {
        $rules = ['key' => 'required|uuid'];
        if ($this->action() !== 'create') {
            $rules['version'] = 'required|integer|min:1';
        }
        if ($this->action() === 'delete') {
            return $rules;
        }

        return $rules + [
            'title' => 'required|string|max:100',
            'items' => 'required|array|list|min:1|max:50',
            'items.*' => 'array:clientName,quantity,unit',
            'items.*.clientName' => 'required|string|max:250',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
            'items.*.unit' => 'required|string|max:16',
        ];
    }

    public function messages(): array
    {
        return ['title.*' => 'Введите название заявки до 100 символов.',
            'items.*.quantity.*' => 'Количество должно быть целым числом от 1 до 1 000 000.',
            'items.*.unit.*' => 'Укажите единицу измерения до 16 символов.',
            'items.*.clientName.*' => 'Укажите название товара до 250 символов.',
            'items.*' => 'Добавьте от 1 до 50 позиций.'];
    }
}
