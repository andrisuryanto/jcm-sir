<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationViewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationViewService $notifications) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filter = $request->query('filter') === 'all' ? 'all' : 'unread';

        return Inertia::render('notifications/index', [
            'notification_page' => $this->notifications->paginate($user, $filter === 'unread'),
            'filter' => $filter,
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->notifications->findForUser($user, $notification);
        $this->notifications->markRead($record);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->notifications->markAllRead($user);

        return back();
    }
}
