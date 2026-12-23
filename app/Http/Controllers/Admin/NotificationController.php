<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = AppNotification::with('user');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        $notifications = $query->orderByDesc('sent_at')->paginate(15)->withQueryString();
        $users = User::where('role', 'user')->orderBy('name')->get();

        return view('admin.notifications.index', compact('notifications', 'users'));
    }

    public function store(Request $request, FcmService $fcm)
    {
        $validated = $request->validate([
            'target_user_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:promo,sholat,transaksi'],
        ]);

        AppNotification::create([
            'user_id' => !empty($validated['target_user_id']) ? $validated['target_user_id'] : null,
            'external_id' => $validated['category'] . '_' . Str::slug($validated['title'], '_') . '_' . time(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'is_read' => false,
            'sent_at' => now(),
        ]);

        if (!empty($validated['target_user_id'])) {
            $targetUser = User::find($validated['target_user_id']);
            $fcm->sendToUser($targetUser, $validated['title'], $validated['description'], [
                'category' => $validated['category'],
            ]);
        } else {
            User::whereNotNull('fcm_token')->chunk(100, function ($users) use ($fcm, $validated) {
                foreach ($users as $u) {
                    $fcm->sendToUser($u, $validated['title'], $validated['description'], [
                        'category' => $validated['category'],
                    ]);
                }
            });
        }

        return back()->with('success', 'Notifikasi berhasil dikirim (Database + FCM Push).');
    }

    public function destroy(AppNotification $notification)
    {
        $notification->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}
