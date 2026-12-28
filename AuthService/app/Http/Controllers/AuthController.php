<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // 1. Nhận dữ liệu Client gửi lên (userName và password đã mã hóa)
        $userName = $request->input('userName');
        $encodedPassword = $request->input('password');

        if (!$userName || !$encodedPassword) {
            return response()->json(['message' => 'Vui lòng nhập đủ userName và password'], 400);
        }

        // 2. Giải mã mật khẩu (Theo đề bài gửi lên Base64)
        $rawPassword = base64_decode($encodedPassword);

        // 3. Tìm user trong Database
        $user = User::where('UserName', $userName)->first();

        // Kiểm tra mật khẩu (Giả sử trong DB lưu mật khẩu dạng thường chưa mã hóa)
        if (!$user || $user->Password !== $rawPassword) {
            return response()->json(['message' => 'Sai tài khoản hoặc mật khẩu!'], 401);
        }

        // 4. Sinh mã Token (Vé VIP)
        $token = JWTAuth::fromUser($user);

        // Lưu Token ngược lại vào bảng User theo yêu cầu
        $user->Token = $token;
        $user->save();

        // 5. Trả về kết quả JSON (Chuẩn SOA)
        return response()->json([
            'message' => 'Đăng nhập thành công!',
            'token' => $token,
            'user' => [
                'IdUser' => $user->IdUser,
                'UserName' => $user->UserName
            ]
        ], 200);
    }
}