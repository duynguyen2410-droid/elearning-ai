<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddIntegrityUniqueIndexesAndForeignKeys extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Dọn dẹp bản ghi trùng lặp trong bảng ghi_danh_khoa_hoc (nếu có)
        // Quy tắc: Giữ lại bản ghi có trạng thái duyệt ưu tiên hoặc bản ghi có ID lớn nhất, xóa các bản ghi cũ trùng cặp (id_hoc_vien, id_khoa_hoc)
        DB::statement("
            DELETE g1 FROM ghi_danh_khoa_hoc g1
            INNER JOIN ghi_danh_khoa_hoc g2 
            WHERE g1.id_ghi_danh < g2.id_ghi_danh 
              AND g1.id_hoc_vien = g2.id_hoc_vien 
              AND g1.id_khoa_hoc = g2.id_khoa_hoc
        ");

        // 2. Dọn dẹp bản ghi trùng lặp trong bảng chi_tiet_cau_tra_loi (nếu có)
        // Quy tắc: Giữ lại bản ghi trả lời mới nhất (ID lớn nhất), xóa các bản ghi cũ trùng cặp (id_luot_lam_bai, id_cau_hoi)
        DB::statement("
            DELETE c1 FROM chi_tiet_cau_tra_loi c1
            INNER JOIN chi_tiet_cau_tra_loi c2
            WHERE c1.id_chi_tiet_tra_loi < c2.id_chi_tiet_tra_loi
              AND c1.id_luot_lam_bai = c2.id_luot_lam_bai
              AND c1.id_cau_hoi = c2.id_cau_hoi
        ");

        // 3. Thêm UNIQUE INDEX và INDEX cho bảng ghi_danh_khoa_hoc
        Schema::table('ghi_danh_khoa_hoc', function (Blueprint $table) {
            $table->unique(['id_hoc_vien', 'id_khoa_hoc'], 'unique_hoc_vien_khoa_hoc');
            $table->index('trang_thai_duyet', 'idx_ghi_danh_trang_thai_duyet');
        });

        // 4. Thêm UNIQUE INDEX cho bảng chi_tiet_cau_tra_loi
        Schema::table('chi_tiet_cau_tra_loi', function (Blueprint $table) {
            $table->unique(['id_luot_lam_bai', 'id_cau_hoi'], 'unique_luot_lam_bai_cau_hoi');
        });

        // 5. Thêm INDEX tối ưu truy vấn cho bảng khoa_hoc
        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->index('trang_thai_mo_dang_ky', 'idx_khoa_hoc_mo_dang_ky');
        });

        // 6. Thêm INDEX tối ưu truy vấn cho bảng de_thi_trac_nghiem
        Schema::table('de_thi_trac_nghiem', function (Blueprint $table) {
            $table->index('id_chi_tiet_bai_hoc', 'idx_de_thi_chi_tiet_bai_hoc');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('ghi_danh_khoa_hoc', function (Blueprint $table) {
            $table->dropUnique('unique_hoc_vien_khoa_hoc');
            $table->dropIndex('idx_ghi_danh_trang_thai_duyet');
        });

        Schema::table('chi_tiet_cau_tra_loi', function (Blueprint $table) {
            $table->dropUnique('unique_luot_lam_bai_cau_hoi');
        });

        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->dropIndex('idx_khoa_hoc_mo_dang_ky');
        });

        Schema::table('de_thi_trac_nghiem', function (Blueprint $table) {
            $table->dropIndex('idx_de_thi_chi_tiet_bai_hoc');
        });
    }
}
