<?php

namespace App\Http\Requests;

use App\Offer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->attributes->get('order'));
    }

    public function rules(): array
    {
        return ['key' => 'required|uuid', 'stage' => ['required', 'string', Rule::in(array_keys(Offer::STAGES))]];
    }
}
