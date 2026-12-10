<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Validation d'une séance d'un programme (création et modification)
class WorkoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'integer', 'min:1', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'position' => 'ordre',
        ];
    }
}
