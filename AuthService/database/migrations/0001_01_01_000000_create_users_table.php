<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            // 1. IdUser: Kiểu INT (PRIMARY KEY) - Laravel tự động tăng
            $table->id('IdUser'); 
            
            // 2. UserName: Kiểu VARCHAR(255)
            $table->string('UserName'); 
            
            // 3. Password: Kiểu VARCHAR(255)
            $table->string('Password'); 
            
            // 4. Token: Kiểu VARCHAR(255) 
            // Thêm nullable() vì khi mới tạo tài khoản, người dùng chưa đăng nhập nên chưa có token
            $table->string('Token')->nullable(); 
            
            // Lệnh này tự động tạo ra cột thời gian cập nhật, rất cần thiết cho Laravel
            $table->timestamps(); 
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
