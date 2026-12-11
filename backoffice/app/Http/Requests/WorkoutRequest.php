<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesImage;
use Illuminate\Foundation\Http\FormRequest;

// Validation d'une séance d'un programme (création et modification)
class WorkoutRequest extends FormRequest
{
    use ValidatesImage;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'integer', 'min:1', 'max:255'],
        ] + $this->imageRules();
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'position' => 'ordre',
        ];
    }
}
