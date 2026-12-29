<?php

use App\Http\Controllers\Api\GeneratePasskeyAuthenticationOptionsController;
use App\Http\Controllers\Api\GeneratePasskeyRegisterOptionsController;
use App\Http\Controllers\Api\SearchPostsController;
use App\Http\Controllers\Api\ShowAllTagsController;
use App\Http\Controllers\Api\TwitterOembedController;
use App\Http\Controllers\Api\UploadImageController;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('user', function (#[CurrentUser] User $user) {
    return $user;
});

Route::get('/passkeys/register-options', GeneratePasskeyRegisterOptionsController::class)
    ->name('passkeys.register-options')
    ->middleware('auth:sanctum');

Route::get('/passkeys/authentication-options', GeneratePasskeyAuthenticationOptionsController::class)
    ->name('passkeys.authentication-options');

// Upload the image to S3
Route::middleware(['auth:sanctum', 'verified', 'throttle:30,1'])
    ->post('images/upload', UploadImageController::class)
    ->name('images.store');

Route::get('posts/search', SearchPostsController::class)
    ->middleware('throttle:60,1')
    ->name('api.posts.search');

Route::get('tags', ShowAllTagsController::class)->name('api.tags');

Route::post('oembed/twitter', TwitterOembedController::class)->middleware('throttle:30,1');
