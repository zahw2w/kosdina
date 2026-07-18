<?php

namespace Modules\Chat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Shared\Base\BaseController;
use Modules\Chat\Requests\CreateChatRoomRequest;
use Modules\Chat\Requests\SendChatMessageRequest;
use Modules\Chat\Interfaces\ChatServiceInterface;

class ChatController extends BaseController
{
    public function __construct(protected ChatServiceInterface $chatService)
    {
    }

    public function indexRooms(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->chatService->listRooms(request()->user()->id),
            'message' => 'Chat rooms loaded successfully.',
        ]);
    }

    public function storeRoom(CreateChatRoomRequest $request): JsonResponse
    {
        $room = $this->chatService->createRoom(request()->user()->id, $request->validated());

        return response()->json([
            'success' => true,
            'data' => $room,
            'message' => 'Chat room created successfully.',
        ], 201);
    }

    public function showRoom($room): JsonResponse
    {
        $roomObject = $this->chatService->getRoom($room);

        return response()->json([
            'success' => true,
            'data' => $roomObject,
            'message' => 'Chat room loaded successfully.',
        ]);
    }

    public function listMessages($room): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->chatService->listMessages($room),
            'message' => 'Chat messages loaded successfully.',
        ]);
    }

    public function sendMessage(SendChatMessageRequest $request, $room): JsonResponse
    {
        $message = $this->chatService->sendMessage(request()->user()->id, $room, $request->validated());

        return response()->json([
            'success' => true,
            'data' => $message,
            'message' => 'Message sent successfully.',
        ], 201);
    }

    public function markRoomRead($room): JsonResponse
    {
        $result = $this->chatService->markRoomRead($room, request()->user()->id);

        return response()->json([
            'success' => true,
            'data' => $result,
            'message' => 'Room marked read successfully.',
        ]);
    }

    public function addAttachment($message): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Attachment support endpoint placeholder.']);
    }
}
