<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApprovalSettingsRequest;
use App\Http\Resources\ApprovalSettingsResource;
use App\Models\ApprovalRequest;
use App\Models\ApprovalSettings;
use Illuminate\Support\Facades\Gate;

class ApprovalSettingsController extends Controller
{
    public function show(): ApprovalSettingsResource
    {
        Gate::authorize('review', ApprovalRequest::class);

        return new ApprovalSettingsResource(ApprovalSettings::current());
    }

    /**
     * New rules apply to new proposals only.
     */
    public function update(UpdateApprovalSettingsRequest $request): ApprovalSettingsResource
    {
        $settings = ApprovalSettings::current();
        $settings->fill($request->validated())->save();

        return new ApprovalSettingsResource($settings);
    }
}
