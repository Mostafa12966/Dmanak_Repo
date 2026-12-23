<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $notifications = $request->user()->appNotifications()->latest()->paginate($perPage);
        $unreadCount = $request->user()->appNotifications()->unread()->count();

        return ApiResponse::success('Notifications retrieved successfully.', [
            'notifications' => NotificationResource::collection($notifications->items()),
            'unread_count' => $unreadCount,
            'pagination' => ['current_page' => $notifications->currentPage(), 'last_page' => $notifications->lastPage(), 'per_page' => $notifications->perPage(), 'total' => $notifications->total()],
        ]);
    }

    public function show(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        return ApiResponse::success('Notification retrieved successfully.', ['notification' => (new NotificationResource($notification))->resolve($request)]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->markAsRead();

        return ApiResponse::success('Notification marked as read.', ['notification' => (new NotificationResource($notification))->resolve($request)]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->appNotifications()->unread()->update(['read_at' => now()]);

        return ApiResponse::success('All notifications marked as read.');
    }
}
