<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    /**
     * Maximum number of customers returned by a search.
     */
    private const SEARCH_LIMIT = 20;

    /**
     * Find customers (with their bikes) for the "Neues Ticket" form.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->when($request->filled('search'), fn ($query) => $query->search($request->string('search')))
            ->with('bikes')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(self::SEARCH_LIMIT)
            ->get();

        return CustomerResource::collection($customers);
    }

    /**
     * Create a customer at the counter, optionally with their first bike.
     */
    public function store(StoreCustomerRequest $request): CustomerResource
    {
        $customer = DB::transaction(function () use ($request): Customer {
            $customer = Customer::create($request->safe()->except('bike'));

            if ($request->filled('bike')) {
                $customer->bikes()->create($request->validated('bike'));
            }

            return $customer;
        });

        return new CustomerResource($customer->load('bikes'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): CustomerResource
    {
        $customer->update($request->validated());

        return new CustomerResource($customer->load('bikes'));
    }
}
