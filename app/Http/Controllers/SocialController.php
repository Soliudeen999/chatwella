<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Social\ConnectInstagramBusinessAccountAction;
use App\Actions\Social\ConnectSocialAction;
use App\Actions\Social\DisconnectSocialAction;
use App\Actions\Social\GetInstagramBusinessAccountsAction;
use App\Actions\Social\GetSocialSubscribedEventsAction;
use App\Actions\Social\HandleSocialCallbackAction;
use App\Actions\Social\RefreshSocialTokenAction;
use App\Actions\Social\SelectSocialPageAction;
use App\Actions\Social\SendSocialMessageAction;
use App\Enums\Social\SocialType;
use App\Exceptions\DisplayableException;
use App\Http\Requests\Social\ConnectInstagramBusinessAccountRequest;
use App\Http\Requests\Social\ConnectSocialRequest;
use App\Http\Requests\Social\SelectPageRequest;
use App\Http\Requests\Social\SendMessageRequest;
use App\Http\Resources\Social\SocialResource;
use App\Models\Social;
use App\Services\Social\SocialService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SocialController extends Controller
{
    public function __construct(
        protected ConnectSocialAction $connectAction,
        protected HandleSocialCallbackAction $callbackAction,
        protected DisconnectSocialAction $disconnectAction,
        protected RefreshSocialTokenAction $refreshAction,
        protected SelectSocialPageAction $selectPageAction,
        protected SendSocialMessageAction $sendMessageAction,
        protected GetInstagramBusinessAccountsAction $getIgAccountsAction,
        protected ConnectInstagramBusinessAccountAction $connectIgAction,
        protected GetSocialSubscribedEventsAction $getSubscribedEventsAction,
    ) {}

    /**
     * List Social Connections.
     *
     * Returns all social connections available to the authenticated user.
     *
     * @response array{status: bool, message: string, data: SocialResource[]}
     */
    #[ScrambleResponse(200, 'List social connections.')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Social::class);

        $socials = Social::query()
            ->search()
            ->filter()
            ->sort()
            ->get();

        return Response::success(SocialResource::collection($socials));
    }

    /**
     * Connect Social Account.
     *
     * Generates the OAuth authorization URL for the selected social platform.
     *
     * @response array{status: bool, message: string, data: array{url: string}}
     */
    #[ScrambleResponse(200, 'Connection URL generated.')]
    public function connect(ConnectSocialRequest $request): JsonResponse
    {
        Gate::authorize('create', Social::class);

        $data = $request->validated();
        $data['connected_by'] = Auth::id();

        $url = $this->connectAction->execute($data);

        return Response::success(['url' => $url], 'Connection URL generated');
    }

    /**
     * Handle Social Callback.
     *
     * Processes the OAuth callback payload from a social platform and redirects the user to the frontend callback URL.
     */
    #[ScrambleResponse(302, 'Redirect to frontend callback URL.')]
    public function callback(string $platform): RedirectResponse
    {
        $data = $this->callbackAction->execute($platform, request()->all());

        $url = $data['web_url'] ?? config('app.frontend_url');
        unset($data['web_url']);
        $fullUrl = $url.'?'.http_build_query($data);

        return redirect($fullUrl);
    }

    /**
     * Show Social Connection.
     *
     * Returns the selected social connection together with its related pages.
     *
     * @response array{status: bool, message: string, data: SocialResource}
     */
    #[ScrambleResponse(200, 'Social connection details.')]
    public function show(Social $social): JsonResponse
    {
        Gate::authorize('view', $social);

        return Response::success(SocialResource::make($social->load('pages')));
    }

    /**
     * List Available Social Pages.
     *
     * Returns the available sub-pages for a Facebook account connection.
     *
     * @response array{status: bool, message: string, data: array{pages: array<int, array<string, mixed>>}}
     */
    #[ScrambleResponse(200, 'Available social pages fetched successfully.')]
    public function pages(Social $social): JsonResponse
    {
        Gate::authorize('view', $social);
        throw_if(! $social->type->is(SocialType::Account), DisplayableException::class, 'Pages are only available for Facebook Account connections.');
        $pages = SocialService::resolve($social->platform)->getPages($social);

        return Response::success(['pages' => $pages]);
    }

    /**
     * List Saved Social Pages.
     *
     * Returns the social pages that have already been saved for the selected connection.
     *
     * @response array{status: bool, message: string, data: SocialResource[]}
     */
    #[ScrambleResponse(200, 'Available social pages fetched successfully.')]
    public function savedSocialPages(Social $social): JsonResponse
    {
        Gate::authorize('view', $social);

        return Response::success(SocialResource::collection($social->pages));
    }

    /**
     * Select Social Page.
     *
     * Saves or switches the Facebook page used by the selected account connection.
     *
     * @response array{status: bool, message: string, data: SocialResource}
     */
    #[ScrambleResponse(200, 'Page selected successfully.')]
    public function selectPage(SelectPageRequest $request, Social $social): JsonResponse
    {
        Gate::authorize('update', $social);

        $data = $request->validated();

        $page = $this->selectPageAction->execute($social, collect($data)->map(fn ($item) => [
            'id' => $item['page_id'],
            'access_token' => $item['access_token'],
            'name' => $item['name'],
            'category' => $item['category'] ?? null,
            'profile_picture' => $item['picture_url'] ?? null,
        ])->toArray());

        return Response::success(
            SocialResource::make($page),
            'Page selected successfully'
        );
    }

    /**
     * Refresh Social Token.
     *
     * Attempts to refresh the access token for the selected social connection.
     *
     * @response array{status: bool, message: string, data: SocialResource}
     */
    #[ScrambleResponse(200, 'Token refreshed successfully.')]
    #[ScrambleResponse(422, 'Token refresh failed. Please reconnect this account.')]
    public function refresh(Social $social): JsonResponse
    {
        Gate::authorize('update', $social);

        $success = $this->refreshAction->execute($social);

        if (! $success) {
            return Response::error(
                message: 'Token refresh failed. Please reconnect this account.',
                http_code: 422
            );
        }

        return Response::success(
            SocialResource::make($social->refresh()),
            'Token refreshed successfully'
        );
    }

    /**
     * Send Social Message.
     *
     * Sends a message through the selected connected social account.
     *
     * @response array{status: bool, message: string, data: array<string, mixed>}
     */
    #[ScrambleResponse(200, 'Message sent successfully.')]
    public function sendMessage(SendMessageRequest $request, Social $social): JsonResponse
    {
        Gate::authorize('update', $social);

        $data = $request->validated();

        $response = $this->sendMessageAction->execute(
            $social,
            $data['recipient_id'],
            $data['message'] ?? '',
            $data['options'] ?? []
        );

        return Response::success($response, 'Message sent successfully');
    }

    /**
     * List Instagram Business Accounts via Facebook.
     *
     * Returns all Instagram Business accounts linked to Facebook pages under a Facebook account social.
     *
     * @response array{status: bool, message: string, data: array{accounts: array<int, array<string, mixed>>}}
     */
    #[ScrambleResponse(200, 'Instagram Business accounts fetched successfully.')]
    public function instagramBusinessAccounts(Social $social): JsonResponse
    {
        Gate::authorize('view', $social);

        $accounts = $this->getIgAccountsAction->execute($social);

        return Response::success(['accounts' => $accounts]);
    }

    /**
     * Connect Instagram Business Account via Facebook Page.
     *
     * Uses an existing Facebook page social connection to link the associated Instagram Business account.
     *
     * @response array{status: bool, message: string, data: SocialResource}
     */
    #[ScrambleResponse(200, 'Instagram Business account connected successfully.')]
    public function connectInstagramBusinessAccount(ConnectInstagramBusinessAccountRequest $request, Social $social): JsonResponse
    {
        Gate::authorize('update', $social);

        $instagram = $this->connectIgAction->execute($social);

        return Response::success(
            SocialResource::make($instagram),
            'Instagram Business account connected successfully'
        );
    }

    /**
     * Get Subscribed Events.
     *
     * Returns the webhook events the social connection is currently subscribed to.
     *
     * @response array{status: bool, message: string, data: array{subscriptions: array<string, mixed>}}
     */
    #[ScrambleResponse(200, 'Subscribed events fetched successfully.')]
    public function subscribedEvents(Social $social): JsonResponse
    {
        Gate::authorize('view', $social);

        $subscriptions = $this->getSubscribedEventsAction->execute($social);

        return Response::success(['subscriptions' => $subscriptions]);
    }

    /**
     * Disconnect Social Account.
     *
     * Deletes the selected social connection from the authenticated user's account.
     *
     * @response array{status: bool, message: string}
     */
    #[ScrambleResponse(200, 'Social account disconnected successfully.')]
    public function destroy(Social $social): JsonResponse
    {
        Gate::authorize('delete', $social);

        $this->disconnectAction->execute($social);

        return Response::success(message: 'Social account disconnected successfully');
    }
}
