<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentChildrenController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostCommentController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostDraftController;
use App\Http\Controllers\PreviewCommentController;
use App\Http\Controllers\RestorePostController;
use App\Http\Controllers\Settings\UserDestroyController as SettingsUserDestroyController;
use App\Http\Controllers\Settings\UserPasskeyController;
use App\Http\Controllers\Settings\UserPasswordController;
use App\Http\Controllers\Settings\UserProfileController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TogglePostPrivacyController;
use App\Http\Controllers\UserCommentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserDestroyController;
use App\Http\Controllers\UserPostController;
use Illuminate\Support\Facades\Route;
use Laravel\Head\Enums\OgType;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

// 首頁
Route::get('/', [PostController::class, 'index'])->name('root');

require __DIR__.'/auth.php';

// 會員相關頁面
Route::prefix('/users')->group(function () {
    Route::get('/{id}', [UserController::class, 'show'])
        ->name('users.show');

    Route::get('/{id}/posts', [UserPostController::class, 'index'])
        ->name('users.posts');

    Route::get('/{id}/comments', [UserCommentController::class, 'index'])
        ->name('users.comments');

    // signed link from the email: opening it only shows a confirm button, so mail link scanners cannot delete the account
    Route::get('/{id}/destroy', [UserDestroyController::class, 'show'])
        ->middleware('signed')
        ->name('users.destroy')
        ->withHead(title: '刪除帳號');

    Route::delete('/{id}/destroy', [UserDestroyController::class, 'destroy'])
        ->middleware('signed')
        ->name('users.destroy.confirm');
});

Route::middleware('auth')->prefix('/settings/users')->group(function () {
    Route::get('/{id}/edit', [UserProfileController::class, 'edit'])
        ->name('settings.users.edit')
        ->withHead(title: '會員中心 - 編輯個人資料');

    Route::patch('/{user}', [UserProfileController::class, 'update'])
        ->name('settings.users.update');

    Route::get('/{id}/destroy', [SettingsUserDestroyController::class, 'edit'])
        ->name('settings.users.destroy')
        ->withHead(title: '會員中心 - 刪除帳號');

    Route::post('/{user}/destroy', [SettingsUserDestroyController::class, 'store'])
        ->name('settings.users.destroy.send');

    Route::get('/{id}/password/edit', [UserPasswordController::class, 'edit'])
        ->name('settings.users.password.edit')
        ->withHead(title: '會員中心 - 更改密碼');

    Route::put('/{user}/password', [UserPasswordController::class, 'update'])
        ->name('settings.users.password.update');

    Route::get('/{id}/passkeys/edit', [UserPasskeyController::class, 'edit'])
        ->name('settings.users.passkeys.edit');

    Route::post('/{user}/passkeys', [UserPasskeyController::class, 'store'])
        ->name('settings.users.passkeys.store');

    Route::delete('/{user}/passkeys/{passkeyId}', [UserPasskeyController::class, 'destroy'])
        ->name('settings.users.passkeys.destroy');
});

// 文章列表與內容
Route::prefix('/posts')->group(function () {
    Route::get('/', [PostController::class, 'index'])
        ->name('posts.index')
        ->withHead(title: '所有文章');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/create', [PostController::class, 'create'])
            ->name('posts.create')
            ->withHead(title: '新增文章');

        Route::post('/', [PostController::class, 'store'])
            ->name('posts.store');

        Route::post('/draft', PostDraftController::class)
            ->name('posts.draft.save');

        Route::get('/{id}/edit', [PostController::class, 'edit'])
            ->name('posts.edit')
            ->withHead(title: '編輯文章');

        Route::put('/{post}', [PostController::class, 'update'])
            ->name('posts.update');
    });

    Route::patch('/{postId}/privacy', TogglePostPrivacyController::class)
        ->middleware('auth')
        ->name('posts.privacy.toggle');

    Route::post('/{postId}/restore', RestorePostController::class)
        ->middleware('auth')
        ->name('posts.restore');

    Route::get('/{post}/comments', [PostCommentController::class, 'index'])
        ->name('posts.comments.index');

    Route::post('/{post}/comments', [PostCommentController::class, 'store'])
        ->name('posts.comments.store');

    Route::delete('/{post}', [PostController::class, 'destroy'])
        ->middleware('auth')
        ->name('posts.destroy');

    // {slug?} 當中的問號代表參數為選擇性
    Route::get('/{id}/{slug?}', [PostController::class, 'show'])
        ->name('posts.show')
        ->withHead(og: ['type' => OgType::Article]);
});

// 通知列表
Route::get('/notifications', [NotificationController::class, 'index'])
    ->middleware('auth')
    ->name('notifications.index')
    ->withHead(title: '我的通知');

// 文章分類
Route::get('/categories/{id}/{name?}', [CategoryController::class, 'show'])
    ->name('categories.show');

// 文章標籤
Route::get('/tags/{id}', [TagController::class, 'show'])
    ->name('tags.show');

Route::post('/comments/preview', PreviewCommentController::class)
    ->middleware('throttle:30,1')
    ->name('comments.preview');

Route::get('/comments/{comment}/children', CommentChildrenController::class)
    ->name('comments.children.index');

Route::patch('/comments/{comment}', [CommentController::class, 'update'])
    ->middleware('auth')
    ->name('comments.update');

Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
    ->middleware('auth')
    ->name('comments.destroy');

Route::get('/comments/{id}', [CommentController::class, 'show'])
    ->name('comments.show');

// Web Feed
Route::feeds();
