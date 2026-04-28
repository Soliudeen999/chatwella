<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows authenticated user to create a business when none exists', function (): void {
    $user = User::factory()->create([
        'current_business_id' => null,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/businesses', [
        'name' => 'Acme Support',
        'email' => 'hello@acme.test',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.name', 'Acme Support');

    $businessId = $response->json('data.id');

    expect($user->fresh()->current_business_id)->toBe($businessId);

    $this->assertDatabaseHas('business_user', [
        'business_id' => $businessId,
        'user_id' => $user->id,
        'is_owner' => true,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

it('lists user businesses', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->create();
    $business->users()->attach($user->id, [
        'status' => 'active',
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/businesses')
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.data.0.address', $business->address);
});

it('shows a business for allowed user and forbids outsiders', function (): void {
    $user = User::factory()->create();
    $outsider = User::factory()->create();
    $business = Business::factory()->create();
    $business->users()->attach($user->id, [
        'status' => 'active',
    ]);

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/businesses/'.$business->id)
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $business->id);

    Sanctum::actingAs($outsider);
    $this->getJson('/api/v1/businesses/'.$business->id)->assertForbidden();
});

it('sets current business for member user', function (): void {
    $user = User::factory()->create([
        'current_business_id' => null,
    ]);
    $business = Business::factory()->create();
    $business->users()->attach($user->id, [
        'status' => 'active',
    ]);

    Sanctum::actingAs($user);

    $this->patchJson('/api/v1/businesses/'.$business->id.'/set-current')
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $business->id);

    expect($user->fresh()->current_business_id)->toBe($business->id);
});

it('auto selects first joined business if current is missing', function (): void {
    $user = User::factory()->create([
        'current_business_id' => null,
    ]);

    $business = Business::factory()->create();
    $business->users()->attach($user->id);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/socials')->assertSuccessful();

    expect($user->fresh()->current_business_id)->toBe($business->id);
});

it('blocks access when user has no business', function (): void {
    $user = User::factory()->create([
        'current_business_id' => null,
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/socials')
        ->assertForbidden()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'Please create a Business of your own...');
});
