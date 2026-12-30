<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Semaine à créer : son lundi (cette semaine ou la suivante), les calories par jour (facultatif), remplacer ou non
class MealPlanWeekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // À l'ouverture de la page, rien n'est encore choisi : cette semaine
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['week' => array_key_first(self::weeks())]);
    }

    public function rules(): array
    {
        return [
            'week' => ['required', Rule::in(array_keys(self::weeks()))],
            'kcal' => ['nullable', 'integer', 'between:1500,5000'],
            'replace' => ['boolean'],
        ];
    }

    // Lundi => libellé, pour la liste de choix
    public static function weeks(): array
    {
        $monday = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY);
        $next = $monday->addWeek();

        return [
            $monday->toDateString() => 'Cette semaine (dès aujourd\'hui)',
            $next->toDateString() => 'Semaine prochaine (dès le '.$next->format('d/m').')',
        ];
    }

    public function monday(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('week'));
    }

    public function kcal(): ?int
    {
        return $this->validated('kcal') === null ? null : (int) $this->validated('kcal');
    }

    public function attributes(): array
    {
        return ['week' => 'semaine', 'kcal' => 'calories par jour'];
    }
}
