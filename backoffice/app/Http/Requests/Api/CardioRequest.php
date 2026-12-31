<?php

namespace App\Http\Requests\Api;

use App\Services\CardioCoach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Protocole cardio terminé, envoyé par l'app (parfois plus tard, après une coupure réseau)
class CardioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'uuid'],
            'protocol' => ['required', Rule::in(array_keys(CardioCoach::PROTOCOLS))],
            'performed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:86400'],
        ];
    }

    public function attributes(): array
    {
        return ['protocol' => 'protocole', 'performed_on' => 'date', 'duration_seconds' => 'durée'];
    }
}
