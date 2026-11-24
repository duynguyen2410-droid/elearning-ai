<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNhatKyQuanTriTable extends Migration
{
    /**
     * Nhật ký thao tác của Quản trị viên lên tài khoản người dùng.
     * Không đặt khóa ngoại: nhật ký phải còn nguyên kể cả khi tài khoản bị xóa. Tuyệt đối không lưu mật khẩu.
     */
    public function up()
    {
        if (Schema::hasTable('nhat_ky_quan_tri')) {
            return;
        }

        Schema::create('nhat_ky_quan_tri', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('id_quan_tri');
            $table->unsignedBigInteger('id_nguoi_bi_tac_dong')->nullable();
            $table->string('hanh_dong', 50);
            $table->text('gia_tri_cu')->nullable();
            $table->text('gia_tri_moi')->nullable();
            $table->timestamp('thoi_diem')->useCurrent();

            $table->index('id_quan_tri', 'idx_nhat_ky_quan_tri');
            $table->index('id_nguoi_bi_tac_dong', 'idx_nhat_ky_nguoi_bi_tac_dong');
            $table->index('thoi_diem', 'idx_nhat_ky_thoi_diem');
        });
    }

    public function down()
    {
        Schema::dropIfExists('nhat_ky_quan_tri');
    }
}
