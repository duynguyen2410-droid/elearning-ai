<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Admin tạo tài khoản Giảng viên hoặc Học viên. Mật khẩu do hệ thống sinh (mật khẩu tạm), không nhận từ form.
 * Không tạo được quản trị viên qua form này.
 */
class TaoTaiKhoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && (int) Auth::user()->id_phan_quyen === 1;
    }

    public function rules(): array
    {
        return [
            'ho_va_ten'     => ['required', 'string', 'max:150'],
            'dia_chi_email' => ['required', 'string', 'email', 'max:150', 'unique:tai_khoan_nguoi_dung,dia_chi_email'],
            'id_phan_quyen' => ['required', 'integer', 'in:2,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'ho_va_ten.required'     => 'Vui lòng nhập họ và tên.',
            'ho_va_ten.max'          => 'Họ và tên không được vượt quá 150 ký tự.',
            'dia_chi_email.required' => 'Vui lòng nhập email.',
            'dia_chi_email.email'    => 'Email không hợp lệ.',
            'dia_chi_email.unique'   => 'Email này đã tồn tại trong hệ thống.',
            'id_phan_quyen.required' => 'Vui lòng chọn vai trò.',
            'id_phan_quyen.in'       => 'Chỉ tạo được tài khoản Giảng viên hoặc Học viên.',
        ];
    }
}
