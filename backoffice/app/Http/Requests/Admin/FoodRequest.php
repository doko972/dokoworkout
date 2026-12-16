<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Api\FoodRequest as ApiFoodRequest;

// Aliment du catalogue commun (admin) : mêmes règles que l'aliment perso de l'app, plus le groupe
class FoodRequest extends ApiFoodRequest
{
    public function rules(): array
    {
        return parent::rules() + ['food_group' => ['nullable', 'string', 'max:100']];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['food_group' => 'groupe'];
    }
}
