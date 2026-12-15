<?php

namespace App\Http\Controllers\Api\V1;

use App\BikeColor;
use App\BikeType;
use App\Http\Controllers\Controller;
use App\Models\Bike;
use Illuminate\Http\JsonResponse;

class BikeOptionsController extends Controller
{
    /**
     * Choices for the bike form: types, colours (with hex for the dot), wheel sizes and motor suggestions.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'types' => array_map(fn (BikeType $type): array => ['value' => $type->value, 'label' => $type->label()], BikeType::cases()),
                'colors' => array_map(fn (BikeColor $color): array => ['value' => $color->value, 'hex' => $color->hex()], BikeColor::cases()),
                'wheel_sizes' => Bike::WHEEL_SIZES,
                'motor_systems' => Bike::MOTOR_SYSTEM_SUGGESTIONS,
            ],
        ]);
    }
}
