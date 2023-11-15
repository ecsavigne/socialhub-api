<?php
/**
 * @copyright 2022 iscrimou
 * @author Junior Oliveira <iscrimou@gmail.com>
 * @version 1.0.0
 * @github https://github.com/iscrimou
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;

class VerifyAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $data['success'] = false;
        $data['message'] = 'missing parameters!';
        $code = 400;
        
        if (($request->isMethod('get') || $request->isMethod('delete')) && !$request->filled(['api_token'])) {
            return response()->json($data, $code);
        }
        
        if ($request->path() == 'api/sendMessage' && !$request->filled(['api_token', 'phone', 'message'])) {
            return response()->json($data, $code);
        }

        if ($request->path() == 'api/sendGroupMessage' && !$request->filled(['api_token', 'group', 'message'])) {
            return response()->json($data, $code);
        }

        if ($request->path() == 'api/getMessages' && !$request->filled(['api_token', 'phone'])) {
            return response()->json($data, $code);
        }

        // if ($request->isMethod('get') || $request->isMethod('delete')) {
        //     if (!$request->filled(['api_token'])) {
        //         return response()->json($data, $code);
        //     }
        // } else {
        //     if (($request->path() == 'api/sendMessage' || $request->path() == 'api/sendGroupMessage') && !$request->filled(['api_token', 'phone', 'message'])) {
        //         if (!$request->hasFile('file')) {
        //             return response()->json($data, $code);
        //         }
        //     } else {
        //         if (!$request->filled(['api_token', 'phone'])) {
        //             return response()->json($data, $code);
        //         }
        //     }
        // }
        
        return $next($request);
    }
}
