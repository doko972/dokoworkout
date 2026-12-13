<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Services\ProgramTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Champ « Image » des formulaires : enregistrement, remplacement, suppression,
// et fichier partagé entre un programme modèle et ses copies
class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');   // fichiers écrits dans un disque temporaire
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function exerciseForm(array $extra = []): array
    {
        return ['name' => 'Squat', 'muscle_group' => 'jambes', 'type' => 'charge'] + $extra;
    }

    public function test_the_admin_adds_an_image_to_an_exercise(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('squat.jpg', 1200, 675)]))
            ->assertRedirect('/admin/exercises');

        $path = Exercise::first()->image_path;
        $this->assertStringStartsWith('exercises/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_an_exercise_without_image_keeps_an_empty_path(): void
    {
        $this->actingAs($this->admin())->post('/admin/exercises', $this->exerciseForm());

        $this->assertNull(Exercise::first()->image_path);
    }

    public function test_a_new_image_replaces_and_deletes_the_old_file(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('old.jpg')]));
        $exercise = Exercise::first();
        $oldPath = $exercise->image_path;

        $this->actingAs($admin)->put("/admin/exercises/{$exercise->id}", $this->exerciseForm(['image' => UploadedFile::fake()->image('new.png')]));

        $newPath = $exercise->fresh()->image_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_the_remove_checkbox_deletes_the_image(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('squat.jpg')]));
        $exercise = Exercise::first();
        $path = $exercise->image_path;

        $this->actingAs($admin)->put("/admin/exercises/{$exercise->id}", $this->exerciseForm(['remove_image' => '1']));

        $this->assertNull($exercise->fresh()->image_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_a_file_that_is_not_an_image_or_too_big_is_refused(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('image');

        // Hors exercices, la limite reste 2 Mo (ici un programme)
        $this->actingAs($admin)
            ->post('/programs', ['name' => 'Force', 'image' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Exercise::count());
        $this->assertSame(0, $admin->programs()->count());
    }

    public function test_a_user_adds_an_image_to_a_workout_of_his_program(): void
    {
        $user = User::factory()->create();
        $program = $user->programs()->create(['name' => 'Mon programme']);

        $this->actingAs($user)
            ->post("/programs/{$program->id}/workouts", [
                'name' => 'Tirage',
                'position' => 1,
                'image' => UploadedFile::fake()->image('tirage.webp'),
            ])
            ->assertRedirect("/programs/{$program->id}/edit");

        Storage::disk('public')->assertExists($program->workouts()->first()->image_path);
    }

    // La copie d'un modèle réutilise le même fichier : supprimer la copie ne doit pas l'effacer
    public function test_a_template_copy_shares_the_images_with_the_template(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/programs', [
            'name' => 'Volume',
            'is_template' => '1',
            'image' => UploadedFile::fake()->image('volume.jpg'),
        ]);
        $template = $admin->programs()->first();
        $template->workouts()->create(['name' => 'Poussée', 'position' => 1, 'image_path' => 'workouts/poussee.jpg']);
        Storage::disk('public')->put('workouts/poussee.jpg', 'image');

        $user = User::factory()->create();
        $copy = app(ProgramTemplateService::class)->choose($user, $template);

        $this->assertSame($template->image_path, $copy->image_path);
        $this->assertSame('workouts/poussee.jpg', $copy->workouts()->first()->image_path);

        $this->actingAs($user)->delete("/programs/{$copy->id}");

        Storage::disk('public')->assertExists($template->image_path);
        Storage::disk('public')->assertExists('workouts/poussee.jpg');
    }

    public function test_an_animated_webp_is_stored_untouched(): void
    {
        $source = base_path('tests/fixtures/anime.webp');   // 4 images, en boucle

        $this->actingAs($this->admin())
            ->post('/admin/exercises', $this->exerciseForm(['image' => new UploadedFile($source, 'anime.webp', 'image/webp', null, true)]))
            ->assertRedirect('/admin/exercises');

        $path = Exercise::first()->image_path;
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame(file_get_contents($source), Storage::disk('public')->get($path));   // octet pour octet
    }

    public function test_an_exercise_image_can_weigh_up_to_5_mb(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('lourde.webp')->size(5000)]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('trop-lourde.webp')->size(6000)]))
            ->assertSessionHasErrors('image');
    }

    public function test_a_gif_is_accepted_for_an_exercise_only(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/exercises', $this->exerciseForm(['image' => UploadedFile::fake()->image('curl.gif')]))
            ->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.gif', Exercise::first()->image_path);

        $this->actingAs($admin)
            ->post('/programs', ['name' => 'Force', 'image' => UploadedFile::fake()->image('force.gif')])
            ->assertSessionHasErrors('image');
    }
}
