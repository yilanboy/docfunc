<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TwitterOembedController extends Controller
{
    /**
     * 取得 X (舊稱 Twitter) Oembed 資訊
     */
    public function __invoke(Request $request): Response|JsonResponse
    {
        $response = Http::get('https://publish.x.com/oembed', [
            'url'         => $request->input('url'),
            'theme'       => $request->input('theme'),
            'omit_script' => 'true',
            'dnt'         => 'true',
        ]);

        return $response->successful()
            ? $response
            : response()->json(['html' => '<p style="font-size:1.5em;">Twitter 連結發生錯誤... 🥲</p>'], 400);
    }
}
