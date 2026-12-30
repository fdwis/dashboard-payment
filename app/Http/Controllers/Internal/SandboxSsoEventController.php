<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\SandboxSsoEventRequest;
use App\Services\Sandbox\SandboxSsoEventService;
use Illuminate\Http\JsonResponse;

class SandboxSsoEventController extends Controller
{
    public function __construct(
        private readonly SandboxSsoEventService $sandboxSsoEventService,
    ) {}

    public function handle(SandboxSsoEventRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->sandboxSsoEventService->handle($request->validated()),
        ]);
    }
}
