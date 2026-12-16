<?php

namespace Tests\Unit;

use App\Services\NutritionCalculator;
use PHPUnit\Framework\TestCase;

// Calculs purs, avec l'exemple chiffré du cadrage :
// homme, 45 ans, 175 cm, 74 kg, activité légère, recomposition, séance de 75 min (MET 5)
class NutritionCalculatorTest extends TestCase
{
    private NutritionCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new NutritionCalculator();
    }

    public function test_bmr_mifflin_st_jeor_for_a_man_and_a_woman(): void
    {
        $this->assertSame(1613.75, $this->calculator->bmr('homme', 74, 175, 45));
        $this->assertSame(1320.25, $this->calculator->bmr('femme', 60, 165, 30));
    }

    public function test_net_session_calories_from_met_and_duration(): void
    {
        $this->assertSame(388.5, $this->calculator->sessionKcal(5.0, 74, 75));
        $this->assertSame(0.0, $this->calculator->sessionKcal(5.0, 74, 0));
    }

    public function test_rest_day_target(): void
    {
        $target = $this->calculator->dailyTarget('homme', 74, 175, 45, 'legere', 'recomposition');

        $this->assertSame(1614, $target['bmr']);
        $this->assertSame(2179, $target['maintenance']);
        $this->assertSame(0, $target['sessions_kcal']);
        $this->assertSame(2070, $target['calories']);
        $this->assertSame(133, $target['protein_g']);
        $this->assertSame(74, $target['fat_g']);
        $this->assertSame(218, $target['carbs_g']);
        $this->assertFalse($target['low_carbs']);
    }

    public function test_training_day_raises_only_calories_and_carbs(): void
    {
        $target = $this->calculator->dailyTarget('homme', 74, 175, 45, 'legere', 'recomposition', 388.5);

        $this->assertSame(389, $target['sessions_kcal']);
        $this->assertSame(2440, $target['calories']);
        $this->assertSame(133, $target['protein_g']);
        $this->assertSame(74, $target['fat_g']);
        $this->assertSame(310, $target['carbs_g']);
    }

    public function test_warns_when_carbs_fall_below_2_g_per_kg(): void
    {
        // 120 kg en perte de gras : protéines et lipides prennent presque toutes les calories
        $target = $this->calculator->dailyTarget('homme', 120, 170, 60, 'sedentaire', 'perte');

        $this->assertSame(2010, $target['calories']);
        $this->assertSame(20, $target['carbs_g']);
        $this->assertTrue($target['low_carbs']);
    }
}
