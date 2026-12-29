<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreatePostAction;
use App\Actions\UpdatePostAction;
use App\Enums\CommentOrderOptions;
use App\Enums\PostOrderOptions;
use App\Http\Requests\Posts\StorePostRequest;
use App\Http\Requests\Posts\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\CommentService;
use App\Services\ContentService;
use App\Services\PostListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class PostController extends Controller
{
    public function index(Request $request, PostListService $postListService): Response
    {
        $order = (PostOrderOptions::tryFrom($request->string('order')->value()) ?? PostOrderOptions::LATEST)->value;

        return Inertia::render('posts/index', [
            'posts'   => $postListService->getPaginatedPosts(order: $order),
            'order'   => $order,
            'badge'   => '全部文章',
            'sidebar' => $postListService->getSidebarData(),
        ]);
    }

    public function create(Request $request): Response
    {
        $categories = Category::query()
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id'   => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();

        $draft = [
            'category_id'     => 1,
            'is_private'      => false,
            'cover_image_url' => null,
            'title'           => '',
            'tags'            => '',
            'body'            => '',
        ];

        $cached = Cache::get('auto_save_user_'.$request->user()->id.'_create_post');

        if (is_string($cached) && $cached !== '') {
            $decoded = json_decode($cached, true);

            if (is_array($decoded)) {
                $draft = [
                    'category_id'     => is_numeric($decoded['category_id'] ?? null) ? (int) $decoded['category_id'] : 1,
                    'is_private'      => (bool) ($decoded['is_private'] ?? false),
                    'cover_image_url' => is_string($decoded['cover_image_url'] ?? null) ? $decoded['cover_image_url'] : null,
                    'title'           => is_string($decoded['title'] ?? null) ? $decoded['title'] : '',
                    'tags'            => is_string($decoded['tags'] ?? null) ? $decoded['tags'] : '',
                    'body'            => is_string($decoded['body'] ?? null) ? $decoded['body'] : '',
                ];
            }
        }

        return Inertia::render('posts/create', [
            'categories'     => $categories,
            'draft'          => $draft,
            'imageUploadUrl' => route('images.store'),
            'tagsListUrl'    => route('api.tags'),
            'maxCharacters'  => StorePostRequest::BODY_MAX_CHARACTER,
        ]);
    }

    public function store(StorePostRequest $request, CreatePostAction $createPost): RedirectResponse
    {
        $userId = $request->user()->id;

        // user_id is always derived from the authenticated user, never from the browser
        $post = $createPost->handle([
            'user_id'         => $userId,
            'category_id'     => $request->integer('category_id'),
            'cover_image_url' => $request->filled('cover_image_url')
                ? $request->string('cover_image_url')->value()
                : null,
            'is_private' => $request->boolean('is_private'),
            'title'      => $request->string('title')->value(),
            'tags'       => $request->string('tags')->value(),
            'body'       => $request->string('body')->value(),
        ]);

        Cache::forget('auto_save_user_'.$userId.'_create_post');

        return redirect()->to($post->link_with_slug)->with('toast', [
            'status'  => 'success',
            'message' => '成功新增文章！',
        ]);
    }

    public function show(
        Request $request,
        CommentService $commentService,
        int $id,
        ?string $slug = null,
    ): Response|RedirectResponse {
        $post = Post::query()
            ->with(['category', 'user', 'tags'])
            ->withCount('comments')
            ->findOrFail($id);

        if ($post->is_private) {
            Gate::authorize('update', $post);
        }

        if ($post->slug && $post->slug !== $slug) {
            return redirect()->to($post->link_with_slug);
        }

        Head::title($post->title)->description($post->excerpt);

        if (! empty($post->cover_image_url)) {
            Head::ogImage($post->cover_image_url);
        }

        return Inertia::render('posts/show', [
            'post' => [
                'id'              => $post->id,
                'title'           => $post->title,
                'body'            => $post->body,
                'excerpt'         => $post->excerpt,
                'cover_image_url' => $post->cover_image_url,
                'link_with_slug'  => $post->link_with_slug,
                'created_at_date' => $post->created_at?->toDateString(),
                'updated_at_date' => $post->updated_at?->toDateString(),
                'is_revised'      => $post->isRevised(),
                'read_time'       => ContentService::getReadTime($post->body),
                'comments_count'  => (int) ($post->comments_count ?? 0),
                'category'        => [
                    'id'             => $post->category->id,
                    'name'           => $post->category->name,
                    'icon'           => $post->category->icon,
                    'link_with_name' => $post->category->link_with_name,
                ],
                'user' => [
                    'id'           => $post->user->id,
                    'name'         => $post->user->name,
                    'gravatar_url' => $post->user->gravatar_url,
                    'introduction' => $post->user->introduction,
                ],
                'tags' => $post->tags
                    ->map(fn (Tag $tag): array => [
                        'id'   => $tag->id,
                        'name' => $tag->name,
                    ])
                    ->values()
                    ->all(),
            ],
            'canManage'       => $request->user()?->id === $post->user_id,
            'initialComments' => $commentService->getRootCommentsPage($post->id, CommentOrderOptions::POPULAR),
        ]);
    }

    public function edit(int $id): Response
    {
        $post = Post::query()->with('tags')->findOrFail($id);

        Gate::authorize('update', $post);

        $categories = Category::query()
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id'   => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();

        return Inertia::render('posts/edit', [
            'post' => [
                'id'              => $post->id,
                'category_id'     => $post->category_id,
                'is_private'      => $post->is_private,
                'cover_image_url' => $post->cover_image_url,
                'title'           => $post->title,
                'tags'            => $post->tags_json,
                'body'            => $post->body,
            ],
            'categories'     => $categories,
            'imageUploadUrl' => route('images.store'),
            'tagsListUrl'    => route('api.tags'),
            'maxCharacters'  => UpdatePostRequest::BODY_MAX_CHARACTER,
        ]);
    }

    public function update(UpdatePostRequest $request, UpdatePostAction $updatePost, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $post = $updatePost->handle($post, [
            'category_id'     => $request->integer('category_id'),
            'cover_image_url' => $request->filled('cover_image_url')
                ? $request->string('cover_image_url')->value()
                : null,
            'is_private' => $request->boolean('is_private'),
            'title'      => $request->string('title')->value(),
            'tags'       => $request->string('tags')->value(),
            'body'       => $request->string('body')->value(),
        ]);

        return redirect()->to($post->link_with_slug)->with('toast', [
            'status'  => 'success',
            'message' => '成功更新文章！',
        ]);
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('destroy', $post);

        $post->withoutTimestamps(fn () => $post->delete());

        if ($request->boolean('stay')) {
            return back()->with('toast', [
                'status'  => 'success',
                'message' => '文章已刪除',
            ]);
        }

        return redirect()->route('users.posts', [
            'id'                 => $request->user()->id,
            'current-posts-year' => $post->created_at->format('Y'),
        ])->with('toast', [
            'status'  => 'success',
            'message' => '成功刪除文章！',
        ]);
    }
}
