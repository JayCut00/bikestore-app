<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array. Permissions are only included
     * for the logged-in user, so the app can hide buttons they can't use.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($request->user()?->is($this->resource), $this->email),
            'role' => $this->role->value,
            'must_change_password' => $this->when($request->user()?->is($this->resource), $this->must_change_password),
            'can' => $this->when($request->user()?->is($this->resource), fn (): array => [
                'create_tickets' => $this->resource->can('create', Ticket::class),
                'edit_tickets' => $this->role->canCreateTickets(),
                'manage_customers' => $this->role->canManageCustomers(),
                'change_status' => $this->role->canChangeStatus(),
                'add_notes' => $this->role->canChangeStatus(),
                'manage_statuses' => $this->role->canManageStatuses(),
                'propose_extra_work' => $this->role->canProposeExtraWork(),
                'review_extra_work' => $this->role->canReviewExtraWork(),
                'adjust_agreed_work' => $this->role->canAdjustAgreedWork(),
                'manage_price_list' => $this->role->canManagePriceList(),
            ]),
        ];
    }
}
