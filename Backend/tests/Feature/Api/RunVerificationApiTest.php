<?php

use App\Models\Spddata;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows an authenticated reviewer to verify a speedrun', function () {
    $reviewer = User::factory()->create(['name' => 'ReviewerOne']);
    Sanctum::actingAs($reviewer);

    $spddata = Spddata::create([
        'Username' => 'RunnerAlpha',
        'Time' => '12m 34s',
        'Difficulty' => 'Hard',
    ]);

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'verified',
        'notes' => 'Clean run with valid timer.',
    ])
        ->assertCreated()
        ->assertJsonFragment([
            'spddata_id' => $spddata->id,
            'user_id' => $reviewer->id,
            'status' => 'verified',
        ]);

    $this->assertDatabaseHas('run_verifications', [
        'spddata_id' => $spddata->id,
        'user_id' => $reviewer->id,
        'status' => 'verified',
    ]);
});

it('requires notes of at least 5 characters when rejecting a speedrun', function () {
    $reviewer = User::factory()->create(['name' => 'ReviewerOne']);
    Sanctum::actingAs($reviewer);

    $spddata = Spddata::create([
        'Username' => 'RunnerAlpha',
        'Time' => '12m 34s',
        'Difficulty' => 'Hard',
    ]);

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'rejected',
        'notes' => 'no',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['notes']);
});

it('prevents the same reviewer from verifying the same speedrun twice', function () {
    $reviewer = User::factory()->create(['name' => 'ReviewerOne']);
    Sanctum::actingAs($reviewer);

    $spddata = Spddata::create([
        'Username' => 'RunnerAlpha',
        'Time' => '12m 34s',
        'Difficulty' => 'Hard',
    ]);

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'verified',
    ])->assertCreated();

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'rejected',
        'notes' => 'Changed my mind later.',
    ])->assertStatus(409);
});

it('prevents a reviewer from self-verifying their own speedrun', function () {
    $reviewer = User::factory()->create(['name' => 'RunnerAlpha']);
    Sanctum::actingAs($reviewer);

    $spddata = Spddata::create([
        'Username' => 'runneralpha',
        'Time' => '12m 34s',
        'Difficulty' => 'Hard',
    ]);

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'verified',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['spddata']);
});

it('returns 401 when unauthenticated and 404 when speedrun does not exist', function () {
    $spddata = Spddata::create([
        'Username' => 'RunnerAlpha',
        'Time' => '12m 34s',
        'Difficulty' => 'Hard',
    ]);

    $this->postJson("/api/spddatas/{$spddata->id}/verifications", [
        'status' => 'verified',
    ])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create(['name' => 'ReviewerOne']));

    $this->postJson('/api/spddatas/999999/verifications', [
        'status' => 'verified',
    ])->assertNotFound();
});
