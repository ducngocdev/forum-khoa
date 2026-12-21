<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Issue a random 8-digit password for the matching account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Không tìm thấy tài khoản nào với địa chỉ email này.']);
        }

        if ($user->is_banned) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Tài khoản này đang bị khóa, vui lòng liên hệ quản trị viên.']);
        }

        $newPassword = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        return back()
            ->withInput($request->only('email'))
            ->with('generated_password', $newPassword)
            ->with('status', 'Đã cấp mật khẩu mới gồm 8 chữ số. Vui lòng đăng nhập và đổi lại mật khẩu trong phần hồ sơ.');
    }
}
