<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Form sửa thông tin cơ bản của người dùng (Admin).
 * Chủ ý KHÔNG có id_phan_quyen / trang_thai_tai_khoan: hai trường này chỉ đổi qua action riêng.
 */
class CapNhatNguoiDungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && (int) Auth::user()->id_phan_quyen === 1;
    }

    public function rules(): array
    {
        return [
            'ho_va_ten'           => ['required', 'string', 'max:150'],
            'dia_chi_email'       => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('tai_khoan_nguoi_dung', 'dia_chi_email')->ignore($this->route('id'), 'id_nguoi_dung'),
            ],
            'so_dien_thoai'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{6,20}$/'],
            'gioi_thieu_ban_than' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'ho_va_ten.required'      => 'Vui lòng nhập họ và tên.',
            'ho_va_ten.max'           => 'Họ và tên không được vượt quá 150 ký tự.',
            'dia_chi_email.required'  => 'Vui lòng nhập email.',
            'dia_chi_email.email'     => 'Email không hợp lệ.',
            'dia_chi_email.unique'    => 'Email này đã được tài khoản khác sử dụng.',
            'so_dien_thoai.regex'     => 'Số điện thoại chỉ gồm chữ số và các ký tự + - ( ) . khoảng trắng (6–20 ký tự).',
            'gioi_thieu_ban_than.max' => 'Phần giới thiệu không được vượt quá 2000 ký tự.',
        ];
    }

    /** Chỉ trả về đúng 4 trường được phép sửa. */
    public function duLieuChoPhep(): array
    {
        $d = $this->validated();

        return [
            'ho_va_ten'           => trim($d['ho_va_ten']),
            'dia_chi_email'       => mb_strtolower(trim($d['dia_chi_email'])),
            'so_dien_thoai'       => ($d['so_dien_thoai'] ?? '') !== '' ? trim($d['so_dien_thoai']) : null,
            'gioi_thieu_ban_than' => ($d['gioi_thieu_ban_than'] ?? '') !== '' ? trim($d['gioi_thieu_ban_than']) : null,
        ];
    }
}
