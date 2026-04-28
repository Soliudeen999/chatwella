<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Business\SetCurrentBusinessRequest;
use App\Http\Requests\Business\StoreBusinessRequest;
use App\Http\Resources\Business\BusinessCollection;
use App\Http\Resources\Business\BusinessResource;
use App\Models\Business;
use App\Services\BusinessService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class BusinessController extends Controller
{
    public function __construct(protected BusinessService $businessService) {}

    /**
     * List Businesses.
     *
     * Returns all businesses available to the authenticated user.
     *
     * @response array{status: bool, message: string, data: BusinessCollection}
     */
    #[ScrambleResponse(
        200,
        'Get list of businesses for the authenticated user.'
    )]
    public function index()
    {
        Gate::authorize('viewAny', Business::class);

        $businesses = $this->businessService->listForUser(Auth::user());

        return Response::success(BusinessCollection::make($businesses));
    }

    /**
     * Create Business.
     *
     * Creates a new business for the authenticated user and sets it as their current business.
     *
     * @response array{status: bool, message: string, data: BusinessResource}
     */
    public function store(StoreBusinessRequest $request): JsonResponse
    {
        Gate::authorize('create', Business::class);

        $business = $this->businessService->createForUser($request->validated(), Auth::user());

        return Response::success(
            data: BusinessResource::make($business),
            message: 'Business created successfully',
            http_code: Response::HTTP_CREATED,
        );
    }

    /**
     * Show Business.
     *
     * Returns the selected business with its owner and user membership details.
     *
     * @response array{status: bool, message: string, data: BusinessResource}
     */
    #[ScrambleResponse(
        200,
        'Business details response.'
    )]
    public function show(Business $business): JsonResponse
    {
        Gate::authorize('view', $business);

        return Response::success(BusinessResource::make(
            $business->load(['owner:id,email', 'users:id,name,email'])
        ));
    }

    /**
     * Set Current Business.
     *
     * Marks the selected business as the authenticated user's current business.
     *
     * @response array{status: bool, message: string, data: BusinessResource}
     */
    #[ScrambleResponse(
        200,
        'Current business updated successfully.'
    )]
    public function setCurrent(SetCurrentBusinessRequest $request, Business $business): JsonResponse
    {
        Gate::authorize('setCurrent', $business);

        $business = $this->businessService->setCurrentForUser($business, Auth::user());

        return Response::success(
            data: BusinessResource::make($business),
            message: 'Current business updated successfully',
        );
    }
}
