<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Ticket\TicketStatus;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\ListTicketsRequest;
use App\Http\Requests\Ticket\StoreTicketMessageRequest;
use App\Http\Requests\Ticket\UpdateTicketStatusRequest;
use App\Http\Resources\Ticket\MessageCollection;
use App\Http\Resources\Ticket\MessageResource;
use App\Http\Resources\Ticket\TicketCollection;
use App\Http\Resources\Ticket\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    /**
     * List Tickets.
     *
     * Returns the tickets visible to the authenticated user based on the provided filters.
     *
     * @response array{status: bool, message: string, data: TicketCollection}
     */
    #[ScrambleResponse(200, 'List tickets response.')]
    public function index(ListTicketsRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = $this->ticketService->listTickets($request->validated(), Auth::user());

        return Response::success(TicketCollection::make($tickets));
    }

    /**
     * Show Ticket.
     *
     * Returns the details of a single ticket available to the authenticated user.
     *
     * @response array{status: bool, message: string, data: TicketResource}
     */
    #[ScrambleResponse(200, 'Ticket details response.')]
    public function show(Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return Response::success(TicketResource::make($this->ticketService->findTicket($ticket)));
    }

    /**
     * List Ticket Messages.
     *
     * Returns all messages that belong to the selected ticket.
     *
     * @response array{status: bool, message: string, data: MessageCollection}
     */
    #[ScrambleResponse(200, 'Ticket messages response.')]
    public function messages(Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return Response::success(MessageCollection::make($this->ticketService->listMessages($ticket)));
    }

    /**
     * Create Ticket Message.
     *
     * Adds a new message to the selected ticket on behalf of the authenticated user.
     *
     * @response array{status: bool, message: string, data: MessageResource}
     */
    #[ScrambleResponse(201, 'Message created successfully.')]
    public function storeMessage(StoreTicketMessageRequest $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('update', $ticket);

        $message = $this->ticketService->createMessage($ticket, Auth::user(), $request->validated());

        return Response::success(MessageResource::make($message), 'Message created successfully', Response::HTTP_CREATED);
    }

    /**
     * Assign Ticket.
     *
     * Assigns the selected ticket to the specified user.
     *
     * @response array{status: bool, message: string, data: TicketResource}
     */
    #[ScrambleResponse(200, 'Ticket assigned successfully.')]
    public function assign(AssignTicketRequest $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('assign', $ticket);

        $assignee = User::query()->findOrFail($request->validated('user_id'));

        $ticket = $this->ticketService->assignTicket($ticket, $assignee);

        return Response::success(TicketResource::make($ticket), 'Ticket assigned successfully');
    }

    /**
     * Update Ticket Status.
     *
     * Changes the status of the selected ticket and returns the updated resource.
     *
     * @response array{status: bool, message: string, data: TicketResource}
     */
    #[ScrambleResponse(200, 'Ticket status updated successfully.')]
    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('updateStatus', $ticket);

        $ticket = $this->ticketService->updateTicketStatus(
            $ticket,
            TicketStatus::from($request->validated('status'))
        );

        return Response::success(TicketResource::make($ticket), 'Ticket status updated successfully');
    }
}
