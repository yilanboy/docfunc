<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications->markAsRead();

        $paginator = $user->notifications()->paginate(20)->onEachSide(1);

        return Inertia::render('notifications/Index', [
            'notifications' => NotificationResource::collection($paginator),
        ]);
    }
}
