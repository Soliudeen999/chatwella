1. Architecture Rule (STRICT)

Every feature MUST follow:

Controller → Service → Action (if needed)
✅ Responsibilities
Controller
Thin layer
Handles:
Request validation (via Request Class)
Authorization (Policy)
Returns Resource or ResourceCollection where necessary

public function store(StoreTicketRequest $request): JsonResponse
 {
     Gate::authorize('create', Content::class);

     $content = $this->contentService->storeContent(
         $request->validated(),
     );

     return Response::success(
         data: ContentResource::make($content),
         message: 'Content created successfully'
     );
 }

Service Class
Business logic orchestration
Calls Actions
Handles transactions if needed
class TicketService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            return app(CreateTicketAction::class)->execute($data);
        });
    }
}

Action Class (MANDATORY if logic > 20 lines)
Single responsibility
Reusable
No HTTP concerns
class CreateTicketAction
{
    public function execute(array $data)
    {
        return Ticket::create($data);
    }
}

📥 2. Request Validation Rule (STRICT)
NEVER validate inside controller
ALWAYS use:
Requests/Feature/ActionRequest.php

Example:
namespace App/Http/Requests/Ticket/StoreTicketRequest
class StoreTicketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'message' => ['required', 'string'],
            'platform' => ['required', 'in:whatsapp,facebook,instagram'],
        ];
    }
}
ALWAY USE POLICY and GATE for checking authorization inside controller. 
OONLY pass validated and healthy data to service class methods

📤 3. Response Rule (STRICT)
ALWAYS return Resource or ResourceCollection
EXCEPTION: 204 No Content
return new TicketResource($ticket);
🧱 4. Model Rule (AUTO SCAFFOLD)

Every new model MUST include:

Traits:
HasFilter
HasSearch
HasSort
CustomPagingSize
Also MUST generate:
Observer
Policy
🔥 Mandatory After Model Creation
php artisan make:observer TicketObserver --model=Ticket
php artisan make:policy TicketPolicy --model=Ticket
🔐 5. Authorization Rule
MUST use Policies (no inline auth logic)
Gate::authorize('viewAny', Content::class);


👥 6. User Roles & Permissions Design
Roles:
superadmin
admin
staff
Rules:
Action	superadmin	admin	staff
Invite users	✅ All	❌	❌
Invite staff	✅	✅	❌
Connect social accounts	✅	✅	❌
View all tickets	✅	✅	❌
Assign tickets	✅	✅	❌
Work on assigned tickets	✅	✅	✅
💬 7. Ticket System Rules
Ticket Lifecycle
new → assigned → resolved → archived
Assignment Logic
When staff picks ticket:
Assign to staff
Visible ONLY to:
Assigned staff
Admins
Superadmins
Query Scope Example
public function scopeVisibleTo($query, $user)
{
    if ($user->isSuperAdmin() || $user->isAdmin()) {
        return $query;
    }

    return $query->where('assigned_to', $user->id);
}
🔗 8. Social Integration Rule (CRITICAL)

Platforms:

WhatsApp
Facebook
Instagram
Tiktok
Requirements:
Use OAuth2
Store:
access_token
refresh_token
expires_at
MUST Implement:
Token Auto Refresh System
Background job (queue)
class RefreshSocialTokenJob implements ShouldQueue
{
    public function handle()
    {
        if ($token->isExpired()) {
            // refresh logic
        }
    }
}


⚡ 9. Performance Rule
Use:
Eager loading
Indexes on: all necessary table columns 
Use php enum class for Model attributes with enum values
NEVER:
Loop queries (N+1)
$table->enum field on db migrations


Register all routes to use Laravel Response Cache package
Route::prefix('examinations')->middleware('cacheResponse:300,examinations')
        ->group(function (): void {
            Route::get('/{examination}/sections/{section}/questions', [ExaminationSectionController::class, 'getAllQuestions'])
                ->name('examinations.get-all-questions');
            Route::post('/{examination}/sections/{section}/questions', [ExaminationSectionController::class, 'addQuestions'])
                ->name('examinations.all-questions');
        });
    Route::apiResource('examinations.sections', ExaminationSectionController::class);

    Route::apiResource('exam-templates', ExaminationTemplateController::class)
        ->parameters(['exam-templates' => 'template'])
        ->middleware('cacheResponse:300,exam_templates');

    // Inquiries Routes
    Route::post('inquiries/{inquirableType}/{inquirableId}', [InquiryController::class, 'storeUsingUrlInquirable'])
        ->whereIn('inquirableType', InquirableType::cases())
        ->whereNumber('inquirableId');

📦 10. Naming Convention Rule
Layer	Format
Controller	TicketController
Service	TicketService
Action	CreateTicketAction
Request	StoreTicketRequest
Resource	TicketResource
🧪 11. Testing Rule (IMPORTANT)
Every Service MUST be testable
Mock Actions where needed

🔁 13. Pagination Rule
ALWAYS return:
{
  "data": [],
  "pagination": {}
}

(Use your ResourceCollection — perfect already 👍)

🧠 14. Developer Enforcement Rules (VERY IMPORTANT)

❌ DO NOT:

Put logic in controllers
Skip Request classes
Return raw models
Mix responsibilities

✅ ALWAYS:

Use DI (app() or constructor)
Keep methods small
Extract large logic to Actions
💡 15. Bonus (Highly Recommended)
Register Policies, Observers and MorphMap
Write modular code 
Use my define response methods (ResponseMacro) very well

Add:
Event-driven system:
TicketAssigned
MessageReceived/NewMessage
Broacast Events privately and publicly when needed

Queue workers for:
Social sync
Notifications
