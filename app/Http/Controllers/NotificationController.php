<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->paginate(15);

        $unreadCount = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $record = DatabaseNotification::findOrFail($notification);
        $user = $request->user();

        abort_unless(
            $user !== null
            && $record->notifiable_type === User::class
            && (int) $record->notifiable_id === (int) $user->id,
            403
        );

        if ($record->read_at === null) {
            $record->markAsRead();
        }

        $actionUrl = (string) ($record->data['action_url'] ?? '');

        if ($request->boolean('open') && $this->isSafeInternalUrl($actionUrl)) {
            return redirect()->to($actionUrl);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()?->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function isSafeInternalUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $appUrl = rtrim((string) config('app.url'), '/');

        return $appUrl !== '' && str_starts_with($url, $appUrl.'/');
    }
}
