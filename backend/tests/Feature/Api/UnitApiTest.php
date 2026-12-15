<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class UnitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_and_list_units(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/units', ['title' => '羅生門', 'grade' => 1, 'textbook' => '言語文化'])
            ->assertCreated()
            ->assertJsonPath('data.title', '羅生門');

        $this->actingAs($user)
            ->getJson('/api/units')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_title_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/units', ['grade' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_teacher_cannot_see_other_teachers_unit(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $unit = $owner->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($other)->getJson("/api/units/{$unit->id}")->assertForbidden();
        $this->actingAs($other)->deleteJson("/api/units/{$unit->id}")->assertForbidden();
    }

    public function test_teacher_can_update_and_delete_unit(): void
    {
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($user)
            ->putJson("/api/units/{$unit->id}", ['title' => '山月記', 'grade' => 2])
            ->assertOk()
            ->assertJsonPath('data.title', '山月記');

        $this->actingAs($user)->deleteJson("/api/units/{$unit->id}")->assertNoContent();
        $this->assertModelMissing($unit);
    }

    public function test_kanji_list_is_replaced(): void
    {
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);
        $unit->kanjiItems()->create(['kanji' => '旧', 'reading' => 'きゅう']);

        $this->actingAs($user)
            ->putJson("/api/units/{$unit->id}/kanji", ['items' => [
                ['kanji' => '下人', 'reading' => 'げにん'],
                ['kanji' => '下人', 'reading' => 'げにん'],
                ['kanji' => '途方', 'reading' => 'とほう'],
            ]])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(2, $unit->kanjiItems()->count());
    }

    public function test_pdf_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $response = $this->actingAs($user)
            ->postJson("/api/units/{$unit->id}/files", [
                'kind' => 'body_pdf',
                'file' => UploadedFile::fake()->create('rashomon.pdf', 100, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'rashomon.pdf');

        /** @var Unit $fresh */
        $fresh = $unit->fresh();
        $file = $fresh->files()->firstOrFail();
        Storage::disk('local')->assertExists($file->path);

        $this->actingAs($user)
            ->deleteJson('/api/unit-files/' . $response->json('data.id'))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_non_pdf_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($user)
            ->postJson("/api/units/{$unit->id}/files", [
                'kind' => 'body_pdf',
                'file' => UploadedFile::fake()->create('note.txt', 1, 'text/plain'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }
}
