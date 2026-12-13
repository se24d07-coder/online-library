<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Real-time мэдэгдэл (AJAX polling): хөтөч 5 секунд тутам шинэ мэдэгдлийг асууна.
 */
class NotificationController extends Controller
{
    public function poll(Request $request)
    {
        $user = $request->user();
        $since = $request->query('since');

        $new = $user->unreadNotifications()
            ->when($since, fn ($q) => $q->where('created_at', '>=', \Illuminate\Support\Carbon::parse($since)))
            ->latest()->limit(10)->get();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'now' => now()->toDateTimeString(),
            'items' => $new->map(fn ($n) => [
                'id' => $n->id,
                'message' => $n->data['message'] ?? '',
                'url' => route('notifications.read', $n->id),
                'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function index(Request $request)
    {
        $items = $request->user()->notifications()->latest()->limit(15)->get();

        return response()->json([
            'items' => $items->map(fn ($n) => [
                'id' => $n->id,
                'message' => $n->data['message'] ?? '',
                'url' => route('notifications.read', $n->id),
                'read' => $n->read_at !== null,
                'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    /** Мэдэгдлийг уншсан болгож, холбогдох хуудас руу шилжүүлнэ. */
    public function read(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        $url = $n->data['url'] ?? '/';
        // Open redirect-ээс сэргийлж зөвхөн өөрийн домэйн рүү
        if (! str_starts_with($url, url('/'))) {
            $url = '/';
        }

        return redirect($url);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}
