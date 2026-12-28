<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Http\Controllers;

use A2Insights\FilamentSaas\Enhancements\Support\LocalHorizonControl;
use A2Insights\FilamentSaas\Enhancements\Support\LocalScheduleControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class LocalRuntimeControlController extends Controller
{
    public function toggle(string $service): JsonResponse
    {
        abort_unless(app()->environment('local'), 404);

        if ($service === 'schedule') {
            LocalScheduleControl::isEnabled()
                ? LocalScheduleControl::disable()
                : LocalScheduleControl::enable();
        } elseif ($service === 'horizon') {
            LocalHorizonControl::isRunning()
                ? LocalHorizonControl::pause()
                : LocalHorizonControl::resume();
        } else {
            abort(404);
        }

        return response()->json([
            'schedule_enabled' => LocalScheduleControl::isEnabled(),
            'horizon_running' => LocalHorizonControl::isRunning(),
        ]);
    }
}
