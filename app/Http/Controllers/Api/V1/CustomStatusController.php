<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomStatusRequest;
use App\Http\Requests\UpdateCustomStatusRequest;
use App\Http\Resources\CustomStatusResource;
use App\Models\CustomStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CustomStatusController extends Controller
{
    /**
     * All sub-statuses, inactive ones included (the board only offers the active ones).
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', CustomStatus::class);

        return CustomStatusResource::collection(CustomStatus::query()->withCount('tickets')->ordered()->get());
    }

    public function store(StoreCustomStatusRequest $request): CustomStatusResource
    {
        $customStatus = CustomStatus::create($request->validated());

        return new CustomStatusResource($customStatus->loadCount('tickets'));
    }

    public function update(UpdateCustomStatusRequest $request, CustomStatus $customStatus): CustomStatusResource
    {
        $customStatus->update($request->validated());

        return new CustomStatusResource($customStatus->loadCount('tickets'));
    }

    /**
     * Only unused sub-statuses can be deleted (see the policy); used ones get deactivated instead.
     */
    public function destroy(CustomStatus $customStatus): Response
    {
        Gate::authorize('delete', $customStatus);

        $customStatus->delete();

        return response()->noContent();
    }
}
