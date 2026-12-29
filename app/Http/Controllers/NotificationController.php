<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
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

        $data = $paginator->getCollection()
            ->map(function (DatabaseNotification $notification): array {
                $payload = $notification->data;

                return [
                    'id'               => $notification->id,
                    'post_title'       => is_string($payload['post_title'] ?? null) ? $payload['post_title'] : '',
                    'post_link'        => is_string($payload['post_link'] ?? null) ? $payload['post_link'] : '',
                    'created_at'       => $notification->created_at?->toDateTimeString() ?? '',
                    'created_at_human' => $notification->created_at?->diffForHumans() ?? '',
                ];
            })
            ->values()
            ->all();

        $links = $paginator->linkCollection()
            ->map(fn (array $link): array => [
                'url'    => $link['url'],
                'label'  => (string) $link['label'],
                'active' => (bool) $link['active'],
            ])
            ->values()
            ->all();

        return Inertia::render('notifications/index', [
            'notifications' => [
                'data'         => $data,
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
                'links'        => $links,
            ],
        ]);
    }
}
