<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Validation du formulaire programme (création et modification)
class ProgramRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom'];
    }
}
