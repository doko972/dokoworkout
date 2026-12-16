<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/*
 * Bilan nutrition sur plusieurs jours (14 par défaut) : une ligne par jour
 * (objectif, mangé, prévu, poids, séances) et des constats chiffrés, sans IA.
 * Seules les quantités confirmées comptent comme mangées ; les jours sans repas mangé
 * sont exclus des moyennes.
 */
class NutritionSummary
{
    // Une séance est « réussie » à partir de ce pourcentage de réussite
    public const SUCCESS_COMPLETION = 90;

    // Objectif de protéines « atteint » à partir de ce pourcentage
    public const PROTEIN_REACHED = 0.9;

    public function __construct(private NutritionCalculator $calculator) {}

    /**
     * @return array{from: string, to: string, days: array, insights: array<int, array{code: string, text: string}>}
     */
    public function build(User $user, CarbonInterface $to, int $days): array
    {
        $from = $to->copy()->subDays($days - 1);
        $eve = $from->copy()->subDay();   // la veille du premier jour sert à comparer les veilles de séance

        $entries = $user->mealEntries()->with('food')
            ->whereDate('eaten_on', '>=', $eve)->whereDate('eaten_on', '<=', $to)->get()
            ->groupBy(fn ($entry) => $entry->eaten_on->toDateString());
        $weights = $user->bodyMeasurements()->whereNotNull('weight_kg')
            ->whereDate('measured_on', '>=', $from)->whereDate('measured_on', '<=', $to)->get()
            ->mapWithKeys(fn ($measurement) => [$measurement->measured_on->toDateString() => $measurement->weight_kg]);
        $logs = $user->workoutLogs()
            ->whereDate('performed_on', '>=', $from)->whereDate('performed_on', '<=', $to)->get()
            ->groupBy(fn ($log) => $log->performed_on->toDateString());

        $rows = collect();
        for ($date = $eve->copy(); $date->lte($to); $date->addDay()) {
            $key = $date->toDateString();
            $dayEntries = $entries->get($key, collect());
            $dayLogs = $logs->get($key, collect());
            $target = $this->calculator->forDay($user, $date)['target'] ?? null;
            $planned = $dayEntries->whereNotNull('planned_g');

            $rows->put($key, [
                'date' => $key,
                'logged' => $dayEntries->whereNotNull('quantity_g')->isNotEmpty(),   // au moins une quantité confirmée
                'target_kcal' => $target['calories'] ?? null,
                'eaten_kcal' => (int) round($dayEntries->sum(fn ($entry) => $entry->nutrients()['kcal'])),
                'target_protein_g' => $target['protein_g'] ?? null,
                'eaten_protein_g' => round($dayEntries->sum(fn ($entry) => $entry->nutrients()['protein_g']), 1),
                'planned_kcal' => $planned->isEmpty() ? null : (int) round($planned->sum(fn ($entry) => $entry->nutrients(true)['kcal'])),
                'planned_items' => $planned->count(),
                'planned_eaten' => $planned->filter(fn ($entry) => $entry->quantity_g > 0)->count(),
                'pending' => $dayEntries->filter(fn ($entry) => $entry->isPending())->count(),
                'weight_kg' => $weights->get($key),
                'sessions' => $dayLogs->count(),
                'completion' => $dayLogs->isEmpty() ? null : (int) round($dayLogs->avg('completion')),
            ]);
        }

        $eveRow = $rows->shift();   // la veille ne fait pas partie du bilan

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => $rows->values()->all(),
            'insights' => array_values(array_filter([
                $this->intake($rows),
                $this->weight($rows, $user->nutritionProfile?->goal),
                $this->protein($rows),
                $this->plan($rows),
                $this->sessions($rows),
                $this->eveOfSessions($rows, $eveRow),
                $this->unlogged($rows),
            ])),
        ];
    }

    // Jours notés et dont l'objectif est connu : les seuls comptés dans les moyennes
    private function counted(Collection $rows): Collection
    {
        return $rows->filter(fn ($row) => $row['logged'] && $row['target_kcal']);
    }

    private function intake(Collection $rows): ?array
    {
        $counted = $this->counted($rows);
        if ($counted->isEmpty()) {
            return null;
        }
        $eaten = $counted->avg('eaten_kcal');
        $target = $counted->avg('target_kcal');

        return ['code' => 'intake', 'text' => sprintf(
            'Tu manges en moyenne %s kcal pour un objectif de %s kcal, soit %d %% de ton objectif.',
            $this->number($eaten), $this->number($target), round($eaten / $target * 100)
        )];
    }

    // Moyenne des pesées des 7 derniers jours comparée à celle des 7 jours d'avant
    private function weight(Collection $rows, ?string $goal): ?array
    {
        if ($rows->count() < 14) {
            return null;
        }
        $last = $rows->slice(-7)->pluck('weight_kg')->filter();
        $previous = $rows->slice(-14, 7)->pluck('weight_kg')->filter();
        if ($last->isEmpty() || $previous->isEmpty()) {
            return null;
        }

        $diff = round($last->avg() - $previous->avg(), 1);
        $text = sprintf('Poids : %s%s kg (moyenne de la dernière semaine comparée à la précédente).',
            $diff > 0 ? '+' : '', $this->number($diff, 1));

        $expected = match ($goal) {
            'perte' => $diff <= -0.2 ? true : 'une baisse',
            'prise' => $diff >= 0.2 ? true : 'une hausse',
            'maintien', 'recomposition' => abs($diff) <= 0.5 ? true : 'un poids stable',
            default => null,
        };
        if ($expected === true) {
            $text .= ' C\'est cohérent avec ton objectif.';
        } elseif ($expected) {
            $text .= " Pour ton objectif, on attendrait plutôt {$expected}.";
        }

        return ['code' => 'weight', 'text' => $text];
    }

    private function protein(Collection $rows): ?array
    {
        $counted = $this->counted($rows)->filter(fn ($row) => $row['target_protein_g']);
        if ($counted->isEmpty()) {
            return null;
        }
        $reached = $counted->filter(fn ($row) => $row['eaten_protein_g'] >= $row['target_protein_g'] * self::PROTEIN_REACHED)->count();

        return ['code' => 'protein', 'text' => sprintf(
            'Objectif de protéines atteint %d jour%s sur %d (moyenne : %s g pour %s g).',
            $reached, $reached > 1 ? 's' : '', $counted->count(),
            $this->number($counted->avg('eaten_protein_g')), $this->number($counted->avg('target_protein_g'))
        )];
    }

    // Repas prévus à l'avance : combien ont été mangés, et l'écart entre le mangé et le prévu
    private function plan(Collection $rows): ?array
    {
        $planned = $rows->filter(fn ($row) => $row['planned_items'] > 0);
        if ($planned->isEmpty()) {
            return null;
        }
        $items = $planned->sum('planned_items');
        $eaten = $planned->sum('planned_eaten');
        $text = sprintf('Plan : %d aliment%s mangé%s sur %d prévu%s.',
            $eaten, $eaten > 1 ? 's' : '', $eaten > 1 ? 's' : '', $items, $items > 1 ? 's' : '');

        // Écart seulement sur les jours dont toutes les lignes prévues sont confirmées
        $closed = $planned->filter(fn ($row) => $row['pending'] === 0);
        if ($closed->isNotEmpty()) {
            $diff = $closed->avg(fn ($row) => $row['eaten_kcal'] - $row['planned_kcal']);
            $text .= sprintf(' Les jours prévus, tu as mangé en moyenne %s%s kcal par rapport au plan.',
                $diff > 0 ? '+' : '', $this->number($diff));
        }
        $pending = $planned->sum('pending');
        if ($pending > 0) {
            $text .= sprintf(' %d ligne%s prévue%s encore à confirmer.', $pending, $pending > 1 ? 's' : '', $pending > 1 ? 's' : '');
        }

        return ['code' => 'plan', 'text' => $text];
    }

    private function sessions(Collection $rows): ?array
    {
        $days = $rows->filter(fn ($row) => $row['sessions'] > 0);
        if ($days->isEmpty()) {
            return null;
        }
        $count = $days->sum('sessions');

        return ['code' => 'sessions', 'text' => sprintf(
            '%d séance%s, réussite moyenne %d %%.', $count, $count > 1 ? 's' : '', round($days->avg('completion'))
        )];
    }

    // Ce qui a été mangé la veille d'une séance réussie, comparé à la veille d'une séance ratée
    private function eveOfSessions(Collection $rows, array $eveRow): ?array
    {
        $all = collect([$eveRow])->concat($rows->values());
        $success = collect();
        $failure = collect();

        foreach ($all as $index => $row) {
            $before = $all->get($index - 1);
            if ($row['sessions'] === 0 || ! $before || ! $before['logged'] || ! $before['target_kcal']) {
                continue;
            }
            $ratio = $before['eaten_kcal'] / $before['target_kcal'] * 100;
            $row['completion'] >= self::SUCCESS_COMPLETION ? $success->push($ratio) : $failure->push($ratio);
        }

        if ($success->isEmpty() || $failure->isEmpty()) {
            return null;
        }

        return ['code' => 'eve', 'text' => sprintf(
            'La veille de tes séances réussies, tu mangeais %d %% de ton objectif, contre %d %% la veille des séances ratées.',
            round($success->avg()), round($failure->avg())
        )];
    }

    private function unlogged(Collection $rows): ?array
    {
        $count = $rows->reject(fn ($row) => $row['logged'])->count();
        if ($count === 0) {
            return null;
        }

        return ['code' => 'unlogged', 'text' => sprintf(
            '%d jour%s sans repas notés, exclu%s des moyennes.', $count, $count > 1 ? 's' : '', $count > 1 ? 's' : ''
        )];
    }

    // 2440 -> « 2 440 », -0.6 -> « -0,6 »
    private function number(float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', ' ');
    }
}
