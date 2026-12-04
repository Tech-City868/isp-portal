<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AppConfigController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => [
            'company' => config('isp.name'),
            'min_version_code' => config('app_api.min_version_code'),
            'latest_version_code' => config('app_api.latest_version_code'),
            'latest_version_name' => config('app_api.latest_version_name'),
            'update_url' => config('app_api.update_url'),
            'maintenance' => ['enabled' => config('app_api.maintenance'), 'message' => config('app_api.maintenance_message')],
            'support' => ['phone' => config('app_api.support_phone'), 'whatsapp' => config('app_api.support_whatsapp')],
            'server_time' => now()->toIso8601String(),
        ]]);
    }
}
