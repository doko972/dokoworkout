<?php

namespace App\Services;

/*
 * Protocoles du coach tapis (repris de l'app Elenath).
 * Une phase = [secondes, km/h, pente en %], ou [secondes, mouvement] pour le circuit, sans tapis.
 * Les vitesses actives dépendent de la semaine du cycle ; sans cycle, ce sont celles des semaines 3 à 6.
 */
class CardioCoach
{
    // not_week_1 : trop intense pour la semaine de réactivation, remplacé par « Reprise douce »
    public const PROTOCOLS = [
        'warm' => ['name' => 'Échauffement', 'note' => 'Avant une séance. Marche confortable : tu dois pouvoir parler.', 'not_week_1' => false],
        'interval' => ['name' => 'Fractionné', 'note' => 'Fractionné modéré : 3 cycles de marche rapide et de récupération.', 'not_week_1' => true],
        'wellness' => ['name' => 'Wellness', 'note' => 'Marche active, un jour sans musculation. Tu dois pouvoir parler.', 'not_week_1' => false],
        'sculpt' => ['name' => 'Cardio Sculpt', 'note' => 'Intensité modérée et régulière : tu dois pouvoir parler.', 'not_week_1' => false],
        'circuit' => ['name' => 'Circuit 30/30', 'note' => '3 tours, intensité modérée. Box basse, mouvements contrôlés.', 'not_week_1' => true],
        'gentle' => ['name' => 'Reprise douce', 'note' => 'Marche très confortable, sans essoufflement.', 'not_week_1' => false],
    ];

    // Tous les protocoles, prêts à être joués par l'app
    public function protocols(?int $week): array
    {
        return collect(self::PROTOCOLS)->map(fn ($protocol, $key) => [
            'key' => $key,
            'name' => $protocol['name'],
            'note' => $protocol['note'],
            'available' => $this->adapt($key, $week) === $key,
            'phases' => array_map($this->phase(...), $this->phases($key, $week)),
        ])->values()->all();
    }

    // Protocole à proposer cette semaine à la place de celui prévu
    public function adapt(string $key, ?int $week): string
    {
        return $week === 1 && self::PROTOCOLS[$key]['not_week_1'] ? 'gentle' : $key;
    }

    private function phases(string $key, ?int $week): array
    {
        $early = $week !== null && $week < 3;
        $fast = $early ? 4.7 : 5;
        $steady = $early ? 4.5 : 4.8;

        return match ($key) {
            'warm' => [[120, 3.5, 0], [180, 4, 1], [120, 4.5, 2]],
            'interval' => [[180, 3.5, 1], ...array_merge(...array_fill(0, 3, [[60, $fast, 2], [120, 3.8, 1]])), [180, 3.5, 0]],
            'wellness' => [[300, 3.5, 0], [300, 4, 1], [900, $steady, 2], [300, 3.5, 0]],
            'sculpt' => [[180, 3.5, 0], [540, $steady, 2], [180, 3.5, 0]],
            'circuit' => array_merge(...array_fill(0, 3, [
                [30, 'Step-up box basse'], [30, 'Repos'], [30, 'Marche sur place'], [30, 'Repos'], [30, 'Mollets debout'], [30, 'Repos'],
            ])),
            'gentle' => [[180, 3, 0], [240, 3.5, 0], [180, 3, 0]],
        };
    }

    private function phase(array $phase): array
    {
        return is_string($phase[1])
            ? ['seconds' => $phase[0], 'label' => $phase[1], 'speed' => null, 'slope' => null]
            : ['seconds' => $phase[0], 'label' => null, 'speed' => (float) $phase[1], 'slope' => $phase[2]];
    }
}
