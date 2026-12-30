<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\SandboxHandoffPrepareRequest;
use App\Services\Sandbox\HandoffPrepareService;
use Illuminate\Http\JsonResponse;

class SandboxHandoffController extends Controller
{
    public function __construct(
        private readonly HandoffPrepareService $handoffPrepareService,
    ) {}

    public function prepare(SandboxHandoffPrepareRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->handoffPrepareService->prepare($request->validated()),
        ]);
    }
}
