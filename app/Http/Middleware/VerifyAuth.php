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
        
        if ($request->path() == 'api/sendMessage') {
            if ((!$request->filled(['api_token', 'phone'])) || (!$request->filled('message') && !($request->hasFile('file') && $request->file('file')->isValid())))
                return response()->json($data, $code);
        }

        if ($request->path() == 'api/sendGroupMessage') {
            if ((!$request->filled(['api_token', 'group'])) || (!$request->filled('message') && !($request->hasFile('file') && $request->file('file')->isValid())))
                return response()->json($data, $code);
        }

        if ($request->path() == 'api/getMessages' && !$request->filled(['api_token', 'phone'])) {
            return response()->json($data, $code);
        }
     
        if ($request->path() == 'api/sendTemplate' && !$request->filled(['api_token', 'contact_phone', 'user_name', 'category', 'template_id'])) {
            $data['message'] .= ' api_token, phone, user_name, category ou template_id';
            return response()->json($data, $code);
        }
        
        if ($request->path() == 'api/getTemplates' && !$request->filled(['api_token'])) {
            $data['message'] .= ' api_token';
            return response()->json($data, $code);
        }
        
        return $next($request);
    }
}
