<?php

declare(strict_types=1);

use App\Enums\Ticket\TicketStatus;
use App\Enums\User\UserRole;
use App\Models\Business;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->createUserInBusiness = function (UserRole $role, ?Business $business = null): array {
        $user = User::factory()->create();

        if ($business === null) {
            $owner = User::factory()->create();
            $business = Business::factory()->create(['owner_id' => $owner->id]);

            $business->users()->syncWithoutDetaching([
                $owner->id => [
                    'is_owner' => true,
                    'role' => 'owner',
                    'status' => 'active',
                ],
            ]);
        }

        $business->users()->syncWithoutDetaching([
            $user->id => [
                'is_owner' => false,
                'role' => $role->value,
                'status' => 'active',
            ],
        ]);

        $user->forceFill([
            'current_business_id' => $business->id,
        ])->save();

        return [$user, $business];
    };
});

it('allows staff to list only unassigned and own tickets', function (): void {
    [$staff, $business] = ($this->createUserInBusiness)(UserRole::STAFF);
    [$otherStaff] = ($this->createUserInBusiness)(UserRole::STAFF, $business);

    $social = Social::factory()->create(['business_id' => $business->id]);

    $unassigned = Ticket::factory()->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
        'user_id' => null,
    ]);

    $mine = Ticket::factory()->assigned($staff)->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
    ]);

    Ticket::factory()->assigned($otherStaff)->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
    ]);

    Sanctum::actingAs($staff);

    $response = $this->getJson('/api/v1/tickets');

    $response->assertSuccessful()->assertJsonPath('status', true);

    $ticketIds = collect($response->json('data.data'))->pluck('id')->all();

    expect($ticketIds)->toContain($unassigned->id);
    expect($ticketIds)->toContain($mine->id);
    expect($ticketIds)->toHaveCount(2);
});

it('auto assigns first responder when replying to a new ticket', function (): void {
    [$staff, $business] = ($this->createUserInBusiness)(UserRole::STAFF);
    $social = Social::factory()->whatsapp()->create([
        'business_id' => $business->id,
        'platform_id' => 'phone-number-1',
        'access_token' => 'whatsapp-token',
    ]);

    $ticket = Ticket::factory()->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
        'sender_social_id' => 'platform-user-1',
        'user_id' => null,
        'status' => TicketStatus::New->value,
    ]);

    Http::fake([
        '*' => Http::response(['messages' => [['id' => 'wamid.mock']]], 200),
    ]);

    Sanctum::actingAs($staff);

    $response = $this->postJson('/api/v1/tickets/'.$ticket->id.'/messages', [
        'message' => 'I will handle this ticket.',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.ticket_id', $ticket->id)
        ->assertJsonPath('data.sender_id', (string) $staff->id);

    expect($ticket->fresh()->user_id)->toBe($staff->id);
    expect($ticket->fresh()->status)->toBe(TicketStatus::Assigned);
});

it('passes facebook reply metadata from ticket messages to messenger', function (): void {
    [$staff, $business] = ($this->createUserInBusiness)(UserRole::STAFF);

    $social = Social::factory()->facebook()->create([
        'business_id' => $business->id,
        'connected_by' => $staff->id,
        'platform_id' => 'fb-account-1',
        'access_token' => 'fb-parent-token',
    ]);

    Social::factory()->facebook()->page()->create([
        'business_id' => $business->id,
        'connected_by' => $staff->id,
        'parent_id' => $social->id,
        'platform_id' => 'fb-page-555',
        'access_token' => 'fb-page-token',
        'selected' => true,
    ]);

    $ticket = Ticket::factory()->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
        'platform' => 'facebook',
        'page_id' => 'fb-page-555',
        'sender_social_id' => 'platform-user-2',
        'user_id' => null,
        'status' => TicketStatus::New->value,
    ]);

    Http::fake([
        'https://graph.facebook.com/v25.0/fb-page-555/messages' => Http::response([
            'message_id' => 'mid.fb.ticket.reply',
        ]),
    ]);

    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/tickets/'.$ticket->id.'/messages', [
        'message' => 'Reply from ticket thread.',
        'parent_id' => 'fb-parent-mid-2',
    ])
        ->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.parent_id', 'fb-parent-mid-2');

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-555/messages'
            && $request['message']['text'] === 'Reply from ticket thread.'
            && $request['reply_to']['mid'] === 'fb-parent-mid-2';
    });
});

it('allows admin to assign ticket to staff and blocks staff from assigning', function (): void {
    [$admin, $business] = ($this->createUserInBusiness)(UserRole::ADMIN);
    [$staff] = ($this->createUserInBusiness)(UserRole::STAFF, $business);
    [$otherStaff] = ($this->createUserInBusiness)(UserRole::STAFF, $business);
    $social = Social::factory()->create(['business_id' => $business->id]);

    $ticket = Ticket::factory()->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
        'user_id' => null,
    ]);

    Sanctum::actingAs($staff);

    $this->patchJson('/api/v1/tickets/'.$ticket->id.'/assign', [
        'user_id' => $staff->id,
    ])->assertForbidden();

    Sanctum::actingAs($admin);

    $this->patchJson('/api/v1/tickets/'.$ticket->id.'/assign', [
        'user_id' => $otherStaff->id,
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.assigned_to', $otherStaff->id)
        ->assertJsonPath('data.status', TicketStatus::Assigned->value);
});

it('allows assigned staff to update ticket lifecycle and prevents others from viewing', function (): void {
    [$staff, $business] = ($this->createUserInBusiness)(UserRole::STAFF);
    [$otherStaff] = ($this->createUserInBusiness)(UserRole::STAFF, $business);
    $social = Social::factory()->create(['business_id' => $business->id]);

    $ticket = Ticket::factory()->assigned($staff)->create([
        'business_id' => $business->id,
        'social_id' => $social->id,
        'status' => TicketStatus::Assigned->value,
    ]);

    Message::factory()->create([
        'business_id' => $business->id,
        'ticket_id' => $ticket->id,
        'sender_id' => (string) $staff->id,
    ]);

    Sanctum::actingAs($staff);

    $this->patchJson('/api/v1/tickets/'.$ticket->id.'/status', [
        'status' => TicketStatus::Resolved->value,
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.status', TicketStatus::Resolved->value);

    $this->getJson('/api/v1/tickets/'.$ticket->id)
        ->assertSuccessful()
        ->assertJsonPath('data.id', $ticket->id);

    Sanctum::actingAs($otherStaff);

    $this->getJson('/api/v1/tickets/'.$ticket->id)->assertForbidden();
});
