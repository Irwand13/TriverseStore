<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(30);

        return view('notifications.index', compact('notifications'));
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }

    // Buka notifikasi: tandai dibaca lalu teruskan ke tujuannya.
    public function open(Request $request, int $id)
    {
        $notification = AppNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);
        $notification->update(['read_at' => now()]);

        return $notification->url
            ? redirect($notification->url)
            : redirect()->route('notifications.index');
    }
}
