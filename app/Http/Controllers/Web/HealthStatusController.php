<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Health\SystemHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Point an uptime monitor (Better Stack, UptimeRobot…) at this URL with the
 * X-Health-Token header: 200 when scheduler and queue are alive, 503 otherwise.
 */
class HealthStatusController extends Controller
{
    public function __invoke(Request $request, SystemHealth $health): JsonResponse
    {
        $expected = (string) config('docflow.health.token');

        abort_if($expected === '' || ! hash_equals($expected, (string) $request->header('X-Health-Token')), Response::HTTP_NOT_FOUND);

        $snapshot = $health->snapshot();

        return response()->json($snapshot, $snapshot['ok'] ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
