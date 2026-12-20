<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('annotate', $this->attributes->get('order'));
    }

    public function rules(): array
    {
        return [
            'key' => 'required|uuid',
            'action' => 'required|in:create,update,delete',
            'body' => 'exclude_if:action,delete|required|string|max:500',
            'id' => 'exclude_if:action,create|required|uuid',
            'version' => 'exclude_if:action,create|required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return ['body.required' => 'Введите текст заметки.', 'body.max' => 'Максимум 500 символов.'];
    }
}
