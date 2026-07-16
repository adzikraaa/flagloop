<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Flag;
use App\Services\FlagEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluateController extends Controller
{
    public function __construct(
        protected FlagEvaluationService $evaluationService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'flag_key' => ['required', 'string', 'max:255'],
            'user_id' => ['required', 'string', 'max:255'],
            'attributes' => ['nullable', 'array'],
        ]);

        $flagKey = $validated['flag_key'];
        $userId = $validated['user_id'];
        $attributes = $validated['attributes'] ?? [];

        if (! Flag::where('key', $flagKey)->exists()) {
            return response()->json([
                'error' => 'Not Found',
                'message' => "Flag \"{$flagKey}\" not found.",
            ], 404);
        }

        $enabled = $this->evaluationService->evaluate($flagKey, $userId, $attributes);

        return response()->json([
            'flag_key' => $flagKey,
            'enabled' => $enabled,
        ]);
    }
}
