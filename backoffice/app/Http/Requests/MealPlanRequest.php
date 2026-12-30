<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Semaine type : son nom. Les menus de chaque jour passent par MealPlanDayRequest.
class MealPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }

    public function attributes(): array
    {
        return ['name' => 'nom'];
    }
}
