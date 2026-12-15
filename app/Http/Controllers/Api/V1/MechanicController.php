<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MechanicController extends Controller
{
    /**
     * Staff who can be assigned to a ticket or named on a status change.
     */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::query()->assignableAsMechanic()->orderBy('name')->get(),
        );
    }
}
