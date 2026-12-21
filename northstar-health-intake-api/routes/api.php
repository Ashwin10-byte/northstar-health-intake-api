<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'service' => 'northstar-intake-api',
        'region' => env('AWS_DEFAULT_REGION', 'ca-central-1'),
        'environment' => app()->environment(),
        'status' => 'ok',
    ]);
});

Route::post('/intake/triage', function (Request $request) {
    $validated = $request->validate([
        'clinic_code' => ['required', 'string', 'max:20'],
        'urgency_level' => ['required', 'in:routine,same-day,urgent'],
    ]);

    $queue = match ($validated['urgency_level']) {
        'urgent' => 'priority-nurse-callback',
        'same-day' => 'same-day-clinic-slot',
        'routine' => 'standard-intake-queue',
    };

    return response()->json([
        'clinic_code' => $validated['clinic_code'],
        'assigned_queue' => $queue,
    ], 201);
});
