<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    // Un compte avec un programme Tirage -> Poussée -> Jambes et une séance de Tirage faite
    private function userWithHistory(): User
    {
        $user = User::factory()->create();
        $program = $user->programs()->create(['name' => 'PPL']);
        $tirage = $program->workouts()->create(['name' => 'Tirage', 'position' => 1]);
        $program->workouts()->create(['name' => 'Poussée', 'position' => 2]);
        $program->workouts()->create(['name' => 'Jambes', 'position' => 3]);
        $user->workoutLogs()->create(['workout_id' => $tirage->id, 'performed_on' => '2026-12-04', 'duration_seconds' => 3900, 'completion' => 95]);

        return $user;
    }

    public function test_the_history_lists_my_sessions(): void
    {
        $this->actingAs($this->userWithHistory())
            ->get('/history')
            ->assertOk()
            ->assertSee('Tirage')
            ->assertSee('1 h 05')
            ->assertSee('95 %');
    }

    public function test_the_history_is_paginated_by_20(): void
    {
        $user = $this->userWithHistory();
        $workoutId = $user->workoutLogs()->value('workout_id');
        for ($i = 0; $i < 20; $i++) {
            $user->workoutLogs()->create(['workout_id' => $workoutId, 'performed_on' => '2026-11-01', 'duration_seconds' => 3600, 'completion' => 80]);
        }

        $this->actingAs($user)->get('/history')
            ->assertOk()
            ->assertSee('Page 1 sur 2')
            ->assertSee('Suivant');
    }

    public function test_i_cannot_see_the_session_of_someone_else(): void
    {
        $log = $this->userWithHistory()->workoutLogs()->first();

        $this->actingAs(User::factory()->create())
            ->get("/history/{$log->id}")
            ->assertForbidden();
    }

    public function test_the_dashboard_suggests_the_workout_after_the_last_one(): void
    {
        $this->actingAs($this->userWithHistory())
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Prochaine séance', 'Poussée']);
    }
}
