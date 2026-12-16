<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;

/*
 * Objectif calories et macros d'une journée (cadrage Nutrition validé le 16/12/2026).
 * Calcul fixe, sans IA : mêmes entrées -> même résultat.
 *
 * 1. Métabolisme de base (Mifflin-St Jeor) : 10 x poids + 6,25 x taille - 5 x âge + (5 homme | -161 femme)
 * 2. Journée hors sport : métabolisme x facteur d'activité (le facteur exclut le sport)
 * 3. Séance nette : (MET - 1) x 3,5 x poids / 200 x minutes du chrono
 * 4. Objectif : (journée + séances) x (1 + ajustement de l'objectif), jamais sous le métabolisme de base
 * 5. Protéines et lipides en g/kg, glucides = le reste des calories
 */
class NutritionCalculator
{
    // Facteur d'activité hors sport
    public const ACTIVITY_FACTORS = [
        'sedentaire' => 1.20,
        'legere' => 1.35,
        'active' => 1.50,
        'tres_active' => 1.65,
    ];

    // Par objectif : ajustement des calories, protéines et lipides en g par kg de poids
    public const GOALS = [
        'perte' => ['adjustment' => -0.15, 'protein_per_kg' => 2.0, 'fat_per_kg' => 0.9],
        'recomposition' => ['adjustment' => -0.05, 'protein_per_kg' => 1.8, 'fat_per_kg' => 1.0],
        'maintien' => ['adjustment' => 0.0, 'protein_per_kg' => 1.6, 'fat_per_kg' => 1.0],
        'prise' => ['adjustment' => 0.10, 'protein_per_kg' => 1.8, 'fat_per_kg' => 1.0],
    ];

    // Sous ce seuil de glucides (g/kg), l'app affiche un avertissement
    public const MIN_CARBS_PER_KG = 2.0;

    // Métabolisme de base en kcal (Mifflin-St Jeor)
    public function bmr(string $sex, float $weightKg, int $heightCm, int $age): float
    {
        return 10 * $weightKg + 6.25 * $heightCm - 5 * $age + ($sex === 'femme' ? -161 : 5);
    }

    // Calories nettes d'une séance (le repos est déjà compté dans le métabolisme, d'où MET - 1)
    public function sessionKcal(float $met, float $weightKg, float $minutes): float
    {
        return max(0, $met - 1) * 3.5 * $weightKg / 200 * $minutes;
    }

    /**
     * Objectif d'une journée, avec chaque étape du calcul (pour « Pourquoi cet objectif ? »).
     *
     * @param  float  $sessionsKcal  calories nettes des séances du jour (0 un jour de repos)
     * @return array{bmr: int, activity_factor: float, maintenance: int, sessions_kcal: int, adjustment: float,
     *               calories: int, protein_g: int, fat_g: int, carbs_g: int, low_carbs: bool}
     */
    public function dailyTarget(string $sex, float $weightKg, int $heightCm, int $age,
        string $activityLevel, string $goal, float $sessionsKcal = 0): array
    {
        $bmr = $this->bmr($sex, $weightKg, $heightCm, $age);
        $factor = self::ACTIVITY_FACTORS[$activityLevel];
        $settings = self::GOALS[$goal];

        $maintenance = $bmr * $factor;
        $calories = ($maintenance + $sessionsKcal) * (1 + $settings['adjustment']);
        $calories = (int) round(max($calories, $bmr), -1);   // arrondi à 10 kcal

        // Les glucides prennent ce qui reste une fois protéines (4 kcal/g) et lipides (9 kcal/g) placés
        $protein = $weightKg * $settings['protein_per_kg'];
        $fat = $weightKg * $settings['fat_per_kg'];
        $carbs = max(0, ($calories - 4 * $protein - 9 * $fat) / 4);

        return [
            'bmr' => (int) round($bmr),
            'activity_factor' => $factor,
            'maintenance' => (int) round($maintenance),
            'sessions_kcal' => (int) round($sessionsKcal),
            'adjustment' => $settings['adjustment'],
            'calories' => $calories,
            'protein_g' => (int) round($protein),
            'fat_g' => (int) round($fat),
            'carbs_g' => (int) round($carbs),
            'low_carbs' => $carbs < self::MIN_CARBS_PER_KG * $weightKg,
        ];
    }

    /**
     * Objectif d'un compte pour une date, d'après son profil nutrition, sa dernière pesée
     * (à cette date ou avant) et les séances terminées ce jour-là.
     * Null tant que le profil ou une pesée manque.
     *
     * @return array{weight_kg: float, age: int, sessions: array<int, array{name: string, minutes: int, met: float, kcal: int}>, target: array}|null
     */
    public function forDay(User $user, CarbonInterface $date): ?array
    {
        $profile = $user->nutritionProfile;
        $weight = $user->bodyMeasurements()
            ->whereNotNull('weight_kg')
            ->whereDate('measured_on', '<=', $date)
            ->latest('measured_on')
            ->value('weight_kg');

        if (! $profile || $weight === null) {
            return null;
        }
        $weight = (float) $weight;
        $age = (int) $profile->birth_date->diffInYears($date);

        $sessions = $user->workoutLogs()->with('workout')->whereDate('performed_on', $date)->get()
            ->map(fn ($log) => [
                'name' => $log->workout->name,
                'minutes' => (int) round($log->duration_seconds / 60),
                'met' => $log->workout->met,
                'kcal' => $this->sessionKcal($log->workout->met, $weight, $log->duration_seconds / 60),
            ]);

        $target = $this->dailyTarget($profile->sex, $weight, $profile->height_cm, $age,
            $profile->activity_level, $profile->goal, $sessions->sum('kcal'));

        return [
            'weight_kg' => $weight,
            'age' => $age,
            'sessions' => $sessions->map(fn ($s) => ['kcal' => (int) round($s['kcal'])] + $s)->values()->all(),
            'target' => $target,
        ];
    }
}
