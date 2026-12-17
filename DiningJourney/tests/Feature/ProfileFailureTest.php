<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use Tests\TestCase;

class ProfileFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_profile_update_preserves_saved_data_and_user_input(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create(['name' => 'Original Name']);
        DB::unprepared("CREATE TRIGGER fail_profile_update BEFORE UPDATE OF name ON users BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => 'Updated Name', 'email' => $user->email,
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['profile' => 'Your profile could not be updated. Please try again.'])
            ->assertSessionHasInput('name', 'Updated Name');

        $this->assertSame('Original Name', $user->fresh()->name);
    }

    public function test_failed_photo_database_update_keeps_original_and_deletes_new_upload(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        Storage::fake('public');
        $user = User::factory()->create();
        $oldPath = "profile-photos/{$user->id}/old.jpg";
        Storage::disk('public')->put($oldPath, 'old photo');
        $user->forceFill(['profile_photo_path' => $oldPath])->save();
        DB::unprepared("CREATE TRIGGER fail_photo_update BEFORE UPDATE OF profile_photo_path ON users BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->postJson(route('profile.photo'), [
            'photo' => UploadedFile::fake()->image('new.jpg', 512, 512),
        ])->assertStatus(500)->assertJsonPath('message', 'Your profile could not be updated. Please try again.');

        $this->assertSame($oldPath, $user->fresh()->profile_photo_path);
        $this->assertSame([$oldPath], Storage::disk('public')->allFiles("profile-photos/{$user->id}"));
    }

    public function test_failed_photo_storage_returns_feedback_without_changing_profile(): void
    {
        $user = User::factory()->create();
        Storage::shouldReceive('disk')->with('public')->andThrow(UnableToWriteFile::atLocation('profile-photos'));

        $this->actingAs($user)->postJson(route('profile.photo'), [
            'photo' => UploadedFile::fake()->image('new.jpg', 512, 512),
        ])->assertStatus(500)->assertJsonPath('message', 'The profile photo could not be saved. Please try again.');

        $this->assertNull($user->fresh()->profile_photo_path);
    }
}
