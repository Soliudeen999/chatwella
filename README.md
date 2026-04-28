# ChatWella

ChatWella is a multi-channel social inbox and ticketing platform built for support teams.
It connects WhatsApp, Facebook, and Instagram conversations, turns them into tickets, and routes work based on role-driven access.

## API Response JSON Structure

All API responses follow a common envelope using `status`, `message`, and optional payload keys.

### 200 OK (Success)

```json
{
	"status": true,
	"message": "Request Completed",
	"data": {}
}
```

### 201 Created (Success)

```json
{
	"status": true,
	"message": "Resource created successfully",
	"data": {}
}
```

### 204 No Content

```json
{
	"status": true,
	"message": "Request Completed"
}
```

### Error Responses (4xx / 5xx)

```json
{
	"status": false,
	"message": "Error Occurred",
	"data": {}
}
```

### Validation Error (422)

```json
{
	"status": false,
	"message": "Please check your input and try again.",
	"errors": {
		"field": [
			"The field is required."
		]
	}
}
```

Typical status codes used by this API:

- `200` OK
- `201` Created
- `204` No Content
- `400` Bad Request
- `401` Unauthorized
- `403` Forbidden
- `404` Not Found
- `422` Unprocessable Entity
- `429` Too Many Requests
- `500` Internal Server Error

## Product Goal

Build a secure, team-based support system where:

- `superadmin`, `admin`, and `staff` have clear responsibilities.
- `admin` and `superadmin` can connect social channels using OAuth2.
- Social access tokens are long-lived and auto-refreshed before expiry.
- Staff can pick new tickets and become the owner.
- Picked tickets are visible to the assigned staff member, admins, and superadmins only.
- Admins can monitor ownership, assign, reassign, archive, and manage staffing.
- Only superadmins can invite every role type; admins can invite staff only.

## Core User Story

As a support organization, we want to:

1. Manage multiple user types: `superadmin`, `admin`, `staff`.
2. Allow admins and superadmins to connect WhatsApp, Facebook, and Instagram via OAuth2.
3. Keep tokens long-lived and refreshed automatically with no manual intervention.
4. Let staff view new incoming social conversations and claim tickets.
5. Restrict ticket visibility after assignment to:
	 - the assigned staff,
	 - all admins,
	 - all superadmins.
6. Let staff continue ticket conversations, resolve, and archive tickets.
7. Let admins view all tickets, ownership status, and perform assign/reassign actions.
8. Let superadmins invite all role types, while admins invite staff only.

## Roles and Permissions

| Action | Superadmin | Admin | Staff |
| --- | --- | --- | --- |
| Connect social channels (OAuth2) | Yes | Yes | No |
| View all tickets | Yes | Yes | No |
| View assigned tickets | Yes | Yes | Yes |
| Claim new ticket | Yes | Yes | Yes |
| Assign/Reassign ticket | Yes | Yes | No |
| Continue conversation on owned ticket | Yes | Yes | Yes |
| Archive ticket | Yes | Yes | Yes (owned only) |
| Invite staff users | Yes | Yes | No |
| Invite admin users | Yes | No | No |
| Invite superadmin users | Yes | No | No |

## Ticket Lifecycle

Tickets move through these states:

`new -> assigned -> resolved -> archived`

Rules:

- All new social conversations enter as `new` tickets.
- When a staff member picks a ticket, it becomes `assigned` and ownership is recorded.
- Assigned tickets are hidden from other staff members who are not owners.
- Conversation updates continue on the same ticket until `resolved`.
- Resolved tickets can be archived for long-term storage and reporting.

## Visibility and Assignment Rules

- `superadmin` and `admin` always see all tickets.
- `staff` sees:
	- all `new` unassigned tickets (to pick from), and
	- tickets currently assigned to them.
- Once a staff member claims a ticket, other staff users lose access to it.
- Admins can assign or reassign tickets at any time.

## Social OAuth2 and Token Management

Supported channels:

- WhatsApp
- Facebook
- Instagram
- Tiktok

OAuth2 requirements:

- Use OAuth2 authorization flow for account connection.
- Store per-channel credentials securely:
	- `access_token`
	- `refresh_token`
	- `expires_at`
- Use long-lived tokens whenever platform APIs support them.
- Run automatic token refresh jobs before expiration.
- If refresh fails, mark connection as degraded and notify admins.

## Invitation Rules

- `superadmin` can invite `superadmin`, `admin`, and `staff`.
- `admin` can invite `staff` only.
- `staff` cannot invite users.

## Architecture Intent

This application follows a layered Laravel backend architecture:

- Controller: request validation + authorization + response.
- Service: business flow orchestration.
- Action: focused, reusable units for non-trivial operations.

Additional principles:

- Policy/Gate-based authorization for all protected actions.
- Resource/ResourceCollection responses for API consistency.
- Queue-based background processing for token refresh and integrations.
- Caching and eager loading for performance-sensitive endpoints.

## Non-Functional Expectations

- Secure token storage and strict role checks.
- No cross-staff ticket leakage after assignment.
- Reliable token refresh with retries and observability.
- Auditability of ownership, assignment, and reassignment actions.
- Scalable handling for high-volume social conversations.

## Suggested Success Criteria

1. Admin connects each social channel in under 2 minutes.
2. Tokens refresh automatically without user action.
3. Staff can claim a `new` ticket and become exclusive owner among staff users.
4. Admin can reassign any assigned ticket instantly.
5. Superadmin can invite all role types; admin invitation is limited to staff.

## Tech Stack

- PHP 8.4
- Laravel 13
- Laravel Sanctum
- Laravel Reverb
- Pest for testing
- Tailwind CSS 4

## Local Development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
```

If frontend assets do not appear, run:

```bash
npm run build
```

## Testing

```bash
php artisan test --compact
```

## License

This project is private and intended for internal development unless stated otherwise.
