<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBikeRequest;
use App\Http\Requests\UpdateBikeRequest;
use App\Http\Resources\BikeResource;
use App\Models\Bike;
use App\Models\Customer;

class BikeController extends Controller
{
    /**
     * Add another bike to a customer.
     */
    public function store(StoreBikeRequest $request, Customer $customer): BikeResource
    {
        return new BikeResource($customer->bikes()->create($request->validated()));
    }

    /**
     * Complete or correct a bike's details (e.g. at drop-off).
     */
    public function update(UpdateBikeRequest $request, Bike $bike): BikeResource
    {
        $bike->update($request->validated());

        return new BikeResource($bike);
    }
}
