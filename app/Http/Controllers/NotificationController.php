<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $notifications = $user->notificationsInbox()
            ->with('actor')
            ->latest()
            ->paginate(20);

        return view('social.notifications', compact('notifications'));
    }

    public function markRead(UserNotification $notification)
    {
        $user = Auth::user();
        if ((int) $notification->user_id !== (int) $user->id) {
            abort(403, __('Acesso negado.'));
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->url) {
            return redirect()->to($notification->url);
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead()
    {
        $user = Auth::user();
        $user->notificationsInbox()->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->back()->with('success', __('Todas as notificações foram marcadas como lidas.'));
    }
}
