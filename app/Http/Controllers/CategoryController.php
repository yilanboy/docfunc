<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PostOrderOptions;
use App\Http\Resources\PostListResource;
use App\Models\Category;
use App\Services\PostListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class CategoryController extends Controller
{
    public function show(
        Request $request,
        PostListService $postListService,
        int $id,
        ?string $name = null,
    ): Response|RedirectResponse {
        $category = Category::query()->findOrFail($id);

        if (! empty($category->name) && $category->name !== $name) {
            return redirect()->to($category->link_with_name);
        }

        Head::title($category->name);

        $order = (PostOrderOptions::tryFrom($request->string('order')->value()) ?? PostOrderOptions::LATEST)->value;

        return Inertia::render('posts/Index', [
            'category' => [
                'id'          => $category->id,
                'name'        => $category->name,
                'icon'        => $category->icon,
                'description' => $category->description,
            ],
            'posts'   => PostListResource::collection($postListService->getPaginatedPosts(categoryId: $category->id, order: $order)),
            'order'   => $order,
            'badge'   => $category->name.'：'.$category->description,
            'sidebar' => Inertia::once(fn (): array => $postListService->getSidebarData()),
        ]);
    }
}
