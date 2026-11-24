<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class XacThucController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Đăng nhập
    |--------------------------------------------------------------------------
    */

    /**
     * Hiển thị form đăng nhập.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ((int)$user->id_phan_quyen === 1) {
                return redirect()->route('quan_tri.tong_quan');
            } elseif ((int)$user->id_phan_quyen === 2) {
                return redirect()->route('giang_vien.tong_quan');
            }
            return redirect()->route('hoc_vien.tong_quan');
        }

        return view('xac_thuc.dang_nhap');
    }

    /**
     * Xử lý đăng nhập.
     */
    public function login(Request $request)
    {
        $inputEmail = $request->input('email', $request->input('dia_chi_email'));
        $inputPassword = $request->input('password', $request->input('mat_khau'));

        $request->merge([
            'email' => $inputEmail,
            'password' => $inputPassword,
        ]);

        $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Vui lòng nhập địa chỉ email.',
            'email.email'       => 'Địa chỉ email không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $credentials = [
            'dia_chi_email' => $inputEmail,
            'password'      => $inputPassword,
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            // Kiểm tra trạng thái tài khoản (chỉ cho phép 'kich_hoat')
            $user = Auth::user();
            if ($user && $user->trang_thai_tai_khoan !== 'kich_hoat') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->with('error', 'Tài khoản của bạn đã bị khóa hoặc tạm ngưng hoạt động. Vui lòng liên hệ quản trị viên.');
            }

            $user->ghiNhanDangNhap();

            // Chuyển hướng theo 3 vai trò phân quyền
            if ((int)$user->id_phan_quyen === 1) {
                return redirect()->intended(route('quan_tri.tong_quan'));
            } elseif ((int)$user->id_phan_quyen === 2) {
                return redirect()->intended(route('giang_vien.tong_quan'));
            }

            return redirect()->intended(route('hoc_vien.tong_quan'));
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'Email hoặc mật khẩu không chính xác.');
    }

    /**
     * Đăng xuất.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Bạn đã đăng xuất thành công.');
    }

    /*
    |--------------------------------------------------------------------------
    | Đăng ký
    |--------------------------------------------------------------------------
    */

    /**
     * Hiển thị form đăng ký tài khoản học viên.
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return redirect()->route('hoc_vien.tong_quan');
        }

        return view('xac_thuc.dang_ky');
    }

    /**
     * Xử lý đăng ký tài khoản mới.
     */
    public function register(Request $request)
    {
        $request->validate([
            'ho_ten'   => 'required|string|max:150',
            'email'    => 'required|string|email|max:150|unique:tai_khoan_nguoi_dung,dia_chi_email',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'ho_ten.required'     => 'Vui lòng nhập họ và tên.',
            'ho_ten.string'       => 'Họ và tên không hợp lệ.',
            'ho_ten.max'          => 'Họ và tên không được vượt quá 150 ký tự.',
            'email.required'      => 'Vui lòng nhập địa chỉ email.',
            'email.email'         => 'Địa chỉ email không hợp lệ.',
            'email.max'           => 'Email không được vượt quá 150 ký tự.',
            'email.unique'        => 'Email này đã được sử dụng. Vui lòng chọn email khác.',
            'password.required'   => 'Vui lòng nhập mật khẩu.',
            'password.min'        => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed'  => 'Xác nhận mật khẩu không khớp.',
        ]);

        $user = User::create([
            'ho_va_ten'            => $request->ho_ten,
            'dia_chi_email'        => $request->email,
            'mat_khau_ma_hoa'      => Hash::make($request->password),
            'id_phan_quyen'        => 3, // 3 is Học viên (Student role)
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        Auth::login($user);

        return redirect()->route('hoc_vien.tong_quan')
            ->with('success', 'Đăng ký tài khoản thành công! Chào mừng bạn đến với EduMind AI.');
    }

    /**
     * Tự đổi mật khẩu cá nhân cho người dùng đang đăng nhập (Admin, Giảng viên, Học viên)
     */
    public function doiMatKhauCaNhan(Request $request)
    {
        $request->validate([
            'mat_khau_hien_tai' => ['required', 'string'],
            'mat_khau_moi'      => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'mat_khau_hien_tai.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'mat_khau_moi.required'      => 'Vui lòng nhập mật khẩu mới.',
            'mat_khau_moi.min'           => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'mat_khau_moi.confirmed'     => 'Xác nhận mật khẩu mới không trùng khớp.',
        ]);

        $user = Auth::user();

        // Kiểm tra mật khẩu hiện tại
        if (!Hash::check($request->mat_khau_hien_tai, $user->mat_khau_ma_hoa)) {
            return back()->with('error', 'Mật khẩu hiện tại không chính xác!');
        }

        // Cập nhật mật khẩu mới
        $user->mat_khau_ma_hoa = Hash::make($request->mat_khau_moi);
        $user->save();

        return back()->with('success', 'Đã cập nhật mật khẩu thành công!');
    }
}

