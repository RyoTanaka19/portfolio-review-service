<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 画面を安全に見せるための決まりを、ブラウザに伝える
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add([
            'X-Frame-Options' => 'SAMEORIGIN', // ほかのサイトの中に、この画面を埋め込ませない
            'X-Content-Type-Options' => 'nosniff', // ファイルの種類を、ブラウザに推測させない
            'Referrer-Policy' => 'strict-origin-when-cross-origin', // ほかのサイトには、見ていたページのURLまでは伝えない
        ]);

        return $response;
    }
}
