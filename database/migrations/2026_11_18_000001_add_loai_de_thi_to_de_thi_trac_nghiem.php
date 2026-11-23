<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddLoaiDeThiToDeThiTracNghiem extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Thêm cột loai_de_thi vào bảng de_thi_trac_nghiem
        if (!Schema::hasColumn('de_thi_trac_nghiem', 'loai_de_thi')) {
            Schema::table('de_thi_trac_nghiem', function (Blueprint $table) {
                $table->string('loai_de_thi', 30)->default('chinh_thuc')->after('id_nguoi_tao');
                $table->index('loai_de_thi', 'idx_de_thi_loai_de_thi');
            });
        }

        // 2. Cập nhật phân loại cho các đề đã có:
        // Nếu người tạo đề là học viên (id_phan_quyen = 3 trong tai_khoan_nguoi_dung), chuyển thành 'on_tap_ca_nhan'
        DB::statement("
            UPDATE de_thi_trac_nghiem d
            INNER JOIN tai_khoan_nguoi_dung u ON d.id_nguoi_tao = u.id_nguoi_dung
            SET d.loai_de_thi = 'on_tap_ca_nhan'
            WHERE u.id_phan_quyen = 3
        ");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('de_thi_trac_nghiem', 'loai_de_thi')) {
            Schema::table('de_thi_trac_nghiem', function (Blueprint $table) {
                $table->dropIndex('idx_de_thi_loai_de_thi');
                $table->dropColumn('loai_de_thi');
            });
        }
    }
}
