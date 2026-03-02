<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="AI Chat", description="AI chatbot endpoints")
 */
class AiChatController extends Controller
{
    public function __construct(private AiService $aiService)
    {
    }

    /**
     * @OA\Post(path="/api/v1/ai/chat", summary="Send message to AI chatbot", tags={"AI Chat"},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     required={"message"},
     *     @OA\Property(property="message", type="string", example="What was last month's revenue?"),
     *     @OA\Property(property="conversation_history", type="array", @OA\Items(type="object"))
     *   )),
     *   @OA\Response(response=200, description="Chat response")
     * )
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'conversation_history' => 'nullable|array',
        ]);

        $result = $this->aiService->chat(
            $request->input('message'),
            $request->input('conversation_history', [])
        );

        return ResponseHelper::success($result);
    }
}
