<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject; 

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    // 1. Khai báo khóa chính là IdUser 
    protected $primaryKey = 'IdUser';

    // 2. Các cột được phép thêm dữ liệu
    protected $fillable = [
        'UserName',
        'Password',
        'Token',
    ];

    // 3. Báo cho Laravel biết cột mật khẩu tên là Password (chữ P viết hoa)
    public function getAuthPasswordName()
    {
        return 'Password';
    }
    
    public function getAuthPassword()
    {
        return $this->Password;
    }

    // ==========================================
    // 2 HÀM BẮT BUỘC CỦA THƯ VIỆN JWT
    // ==========================================
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}