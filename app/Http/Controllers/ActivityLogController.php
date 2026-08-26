<?php

namespace App\Http\Controllers;

use App\Actions\ActivityLog\ExportActivityLogsAction;
use App\Http\Requests\ExportActivityLogsRequest;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends Controller
{
    public function export(ExportActivityLogsRequest $request, ExportActivityLogsAction $action): JsonResponse
    {
        return response()->json($action($request));
    }
}
