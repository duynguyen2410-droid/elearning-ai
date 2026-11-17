<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KiemTraTaiKhoanKichHoat
{
    /**
     * Kiểm tra trạng thái tài khoản người dùng đăng nhập.
     * Nếu tài khoản bị khóa (trang_thai_tai_khoan != 'kich_hoat'), buộc đăng xuất và vô hiệu hóa phiên.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            // Chỉ cho phép tài khoản có trạng thái 'kich_hoat'
            if ($user && $user->trang_thai_tai_khoan !== 'kich_hoat') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tài khoản của bạn đã bị tạm khóa hoặc ngừng hoạt động. Vui lòng liên hệ quản trị viên.',
                    ], 403);
                }

                return redirect()->route('login')
                    ->with('error', 'Tài khoản của bạn đã bị tạm khóa hoặc ngừng hoạt động. Vui lòng liên hệ quản trị viên.');
            }
        }

        return $next($request);
    }
}
