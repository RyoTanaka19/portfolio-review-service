<?php

namespace App\Http\Controllers;

use App\Services\NotificationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /** ヘッダーのベルに出す数 */
    private const LATEST = 5;

    public function __construct(private NotificationPresenter $presenter) {}

    // お知らせの一覧（読んだものも含めて、新しい順）
    public function index(Request $request): Response|RedirectResponse
    {
        $page = $request->user()->notifications()->paginate(10);
        if ($page->isEmpty() && $page->currentPage() > 1) {
            return to_route('notifications.index', ['page' => $page->lastPage()]);
        }

        return Inertia::render('Notifications/Index', [
            'notifications' => $this->presenter->present($page->getCollection()),
            'unread' => $request->user()->unreadNotifications()->count(),
            'pagination' => $page->toArray(),
        ]);
    }

    // ヘッダーのベルに出す、新しいお知らせと、まだ読んでいない数
    public function latest(Request $request): JsonResponse
    {
        return response()->json([
            'notifications' => $this->presenter->present($request->user()->notifications()->limit(self::LATEST)->get()),
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['status' => 'ok']);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }
}
