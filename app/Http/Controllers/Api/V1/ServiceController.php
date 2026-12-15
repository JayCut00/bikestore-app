<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ServiceController extends Controller
{
    /**
     * The whole price list, inactive services included.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Service::class);

        return ServiceResource::collection(Service::query()->ordered()->get());
    }

    /**
     * New services go to the end of the list.
     */
    public function store(SaveServiceRequest $request): ServiceResource
    {
        $service = Service::create([
            ...$request->validated(),
            'sort' => (int) Service::query()->max('sort') + 1,
        ]);

        return new ServiceResource($service);
    }

    /**
     * Services are never deleted, only deactivated (`active`).
     */
    public function update(SaveServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->validated());

        return new ServiceResource($service);
    }
}
