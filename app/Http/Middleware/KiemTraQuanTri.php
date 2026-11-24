<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class KiemTraQuanTri
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Kiểm tra: Người dùng phải đăng nhập và có quyền Quản trị viên (id_phan_quyen = 1)
        if (Auth::check() && (int)Auth::user()->id_phan_quyen === 1) {
            return $next($request);
        }

        // 2. Nếu là request Ajax/API JSON thì phản hồi 403 Forbidden
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền truy cập vào khu vực Quản trị hệ thống!',
            ], 403);
        }

        // 3. Đã đăng nhập nhưng không phải Admin (Giảng viên, Học viên): từ chối 403 cho mọi route quan-tri
        if (Auth::check()) {
            abort(403, 'Bạn không có quyền truy cập vào khu vực Quản trị hệ thống.');
        }

        return redirect()->route('login')
            ->with('error', 'Vui lòng đăng nhập với tài khoản Quản trị viên!');
    }
}

