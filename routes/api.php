<?php

use App\Http\Controllers\Api\V1\ApprovalRequestController;
use App\Http\Controllers\Api\V1\ApprovalSettingsController;
use App\Http\Controllers\Api\V1\BikeController;
use App\Http\Controllers\Api\V1\BikeOptionsController;
use App\Http\Controllers\Api\V1\BikeTicketController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomStatusController;
use App\Http\Controllers\Api\V1\MechanicController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TicketItemController;
use App\Http\Controllers\Api\V1\TicketNoteController;
use App\Http\Controllers\Api\V1\TicketRestoreController;
use App\Http\Controllers\Api\V1\TicketStatusController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', EnsurePasswordIsChanged::class])->group(function () {
    Route::get('me', MeController::class)->withoutMiddleware(EnsurePasswordIsChanged::class)->name('me');
    Route::get('mechanics', [MechanicController::class, 'index'])->name('mechanics.index');

    Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'update']);
    Route::post('customers/{customer}/bikes', [BikeController::class, 'store'])->name('customers.bikes.store');
    Route::get('bike-options', BikeOptionsController::class)->name('bike-options');
    Route::put('bikes/{bike}', [BikeController::class, 'update'])->name('bikes.update');
    Route::get('bikes/{bike}/tickets', BikeTicketController::class)->name('bikes.tickets');

    Route::apiResource('services', ServiceController::class)->only(['index', 'store', 'update']);
    Route::apiResource('custom-statuses', CustomStatusController::class)->except(['show'])->parameters(['custom-statuses' => 'custom_status']);
    Route::apiResource('tickets', TicketController::class)->only(['index', 'store', 'update']);
    Route::get('tickets/{ticket:number}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/status', TicketStatusController::class)->name('tickets.status');
    Route::post('tickets/{ticket}/restore', TicketRestoreController::class)->name('tickets.restore');
    Route::post('tickets/{ticket}/notes', [TicketNoteController::class, 'store'])->name('tickets.notes.store');

    Route::post('tickets/{ticket}/items', [TicketItemController::class, 'store'])->name('tickets.items.store');
    Route::put('ticket-items/{ticketItem}', [TicketItemController::class, 'update'])->name('ticket-items.update');

    Route::get('approval-requests', [ApprovalRequestController::class, 'index'])->name('approval-requests.index');
    Route::post('tickets/{ticket}/approval-requests', [ApprovalRequestController::class, 'store'])->name('tickets.approval-requests.store');
    Route::post('approval-requests/{approvalRequest}/review', [ApprovalRequestController::class, 'review'])->name('approval-requests.review');
    Route::post('approval-requests/{approvalRequest}/withdraw', [ApprovalRequestController::class, 'withdraw'])->name('approval-requests.withdraw');
    Route::get('approval-settings', [ApprovalSettingsController::class, 'show'])->name('approval-settings.show');
    Route::put('approval-settings', [ApprovalSettingsController::class, 'update'])->name('approval-settings.update');
});
