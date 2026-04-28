<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Social;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('auto assigns and scopes by current business id', function (): void {
    $business = Business::query()->create([
        'name' => 'Acme HQ',
        'special_id' => 'acme-hq',
    ]);

    $otherBusiness = Business::query()->create([
        'name' => 'Other Co',
        'special_id' => 'other-co',
    ]);

    $user = User::factory()->create([
        'current_business_id' => $business->id,
    ]);

    Sanctum::actingAs($user);

    $currentBusinessSocial = Social::query()->create([
        'connected_by' => $user->id,
        'platform' => 'facebook',
        'type' => 'account',
        'name' => 'Scoped Social',
        'status' => 'active',
    ]);

    Social::query()->create([
        'connected_by' => $user->id,
        'business_id' => $otherBusiness->id,
        'platform' => 'instagram',
        'type' => 'account',
        'name' => 'Other Business Social',
        'status' => 'active',
    ]);

    expect($currentBusinessSocial->business_id)->toBe($business->id);
    expect(current_business('id'))->toBe($business->id);

    $visibleSocialIds = Social::query()->pluck('id');

    expect($visibleSocialIds)->toHaveCount(1);
    expect($visibleSocialIds->first())->toBe($currentBusinessSocial->id);
});

it('resolves current business user helper attributes', function (): void {
    $business = Business::factory()->create();

    $user = User::factory()->create([
        'current_business_id' => $business->id,
    ]);

    $business->users()->attach($user->id, [
        'role' => 'admin',
        'status' => 'active',
        'is_owner' => false,
    ]);

    Sanctum::actingAs($user);

    expect(current_business_user('role'))->toBe('admin')
        ->and(current_business_user('status'))->toBe('active');
});
