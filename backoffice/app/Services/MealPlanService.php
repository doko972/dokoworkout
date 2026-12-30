<?php

namespace App\Services;

use App\Models\MealEntry;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Semaine type -> semaine réelle : quantités ajustées aux calories choisies, puis repas prévus dans le journal
class MealPlanService
{
    // Groupes d'aliments ajustés : les féculents. Une recette n'a pas de groupe, elle n'est donc jamais ajustée.
    private const STARCH_GROUPS = ['pâtes, riz et céréales', 'pommes de terre et autres tubercules', 'pains et assimilés'];

    // Les féculents d'un jour restent entre la moitié et une fois et demie leur quantité d'origine
    private const MIN_FACTOR = 0.5;

    private const MAX_FACTOR = 1.5;

    // Écart accepté avec les calories choisies (les quantités sont arrondies à 5 g)
    private const TOLERANCE_KCAL = 25;

    /**
     * Les 7 jours de la semaine qui commence ce lundi. $kcal null = quantités du plan.
     * Rien n'est enregistré : sert à l'aperçu et à la création.
     */
    public function preview(MealPlan $plan, CarbonInterface $monday, ?int $kcal): Collection
    {
        $items = $plan->items()->with('food')->get()->groupBy('weekday');

        return collect(MealPlan::WEEKDAYS)->map(function ($label, $weekday) use ($items, $monday, $kcal) {
            $date = $monday->copy()->addDays($weekday - 1);
            $dayItems = $items->get($weekday, collect());
            $lines = $this->adjust($dayItems, $kcal);
            $after = $this->total($lines);

            return [
                'label' => $label,
                'date' => $date,
                'is_past' => $date->lt(today()),
                'lines' => $lines,
                'changed' => $lines->filter(fn ($line) => $line['grams'] !== $line['item']->quantity_g),
                'kcal_before' => (int) round($dayItems->sum(fn (MealPlanItem $item) => $this->kcal($item, $item->quantity_g))),
                'kcal_after' => (int) round($after),
                'is_reached' => $kcal === null || $lines->isEmpty() || abs($after - $kcal) <= self::TOLERANCE_KCAL,
            ];
        });
    }

    /**
     * Crée les repas prévus à partir d'aujourd'hui ; renvoie le nombre de lignes créées.
     * Un aliment déjà présent au même repas ce jour-là est laissé tel quel.
     * $replace : supprime d'abord les repas prévus pas encore confirmés de ces jours.
     */
    public function createWeek(User $user, MealPlan $plan, CarbonInterface $monday, ?int $kcal, bool $replace): int
    {
        $days = $this->preview($plan, $monday, $kcal)->reject(fn ($day) => $day['is_past']);

        return DB::transaction(function () use ($user, $days, $replace) {
            $created = 0;

            foreach ($days as $day) {
                $entries = fn () => $user->mealEntries()->whereDate('eaten_on', $day['date']);

                if ($replace) {
                    $entries()->whereNull('quantity_g')->delete();
                }

                $present = $entries()->get()->map(fn (MealEntry $entry) => $entry->meal.'|'.$entry->food_id);
                $new = $day['lines']->reject(fn ($line) => $present->contains($line['item']->meal.'|'.$line['item']->food_id));

                $user->mealEntries()->createMany($new->map(fn ($line) => [
                    'eaten_on' => $day['date'],
                    'meal' => $line['item']->meal,
                    'food_id' => $line['item']->food_id,
                    'planned_g' => $line['grams'],
                ]));
                $created += $new->count();
            }

            return $created;
        });
    }

    // Lignes [item, grams] d'un jour : l'écart de calories est réparti sur les féculents, en gardant leurs proportions
    private function adjust(Collection $items, ?int $kcal): Collection
    {
        $lines = $items->map(fn (MealPlanItem $item) => ['item' => $item, 'grams' => $item->quantity_g])->values();
        $starchKcal = $this->total($lines->filter(fn ($line) => $this->isStarch($line['item'])));

        if ($kcal === null || $starchKcal <= 0) {
            return $lines;
        }

        $factor = ($starchKcal + $kcal - $this->total($lines)) / $starchKcal;
        $factor = max(self::MIN_FACTOR, min(self::MAX_FACTOR, $factor));

        return $lines->map(fn ($line) => $this->isStarch($line['item'])
            ? ['item' => $line['item'], 'grams' => max(5.0, round($line['grams'] * $factor / 5) * 5)]
            : $line);
    }

    private function isStarch(MealPlanItem $item): bool
    {
        return in_array($item->food->food_group, self::STARCH_GROUPS, true);
    }

    private function total(Collection $lines): float
    {
        return $lines->sum(fn ($line) => $this->kcal($line['item'], $line['grams']));
    }

    private function kcal(MealPlanItem $item, float $grams): float
    {
        return $item->food->nutrientsFor($grams)['kcal'];
    }
}
