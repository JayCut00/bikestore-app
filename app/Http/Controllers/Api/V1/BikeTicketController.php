<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Bike;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BikeTicketController extends Controller
{
    /**
     * Repair history of a bike: all its tickets, picked-up ones included, newest first.
     */
    public function __invoke(Bike $bike): AnonymousResourceCollection
    {
        Gate::authorize('view', $bike);

        $tickets = $bike->tickets()
            ->with(['mechanic', 'statusChangedBy'])
            ->latest('id')
            ->get();

        return TicketResource::collection($tickets);
    }
}
