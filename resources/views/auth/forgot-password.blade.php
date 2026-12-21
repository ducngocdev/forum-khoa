<x-guest-layout>
    <div class="auth-form">
        <div class="auth-tabs" role="tablist" aria-label="Tài khoản">
            <a class="auth-tabs__link" href="{{ route('login') }}">Đăng nhập</a>
            <a class="auth-tabs__link" href="{{ route('register') }}">Tạo tài khoản</a>
        </div>

        <div class="auth-heading">
            <p class="auth-eyebrow">KHÔI PHỤC TRUY CẬP</p>
            <h2>Quên mật khẩu</h2>
            <p>Nhập địa chỉ email tài khoản của bạn để hệ thống cấp ngay mật khẩu mới gồm 8 chữ số ngẫu nhiên.</p>
        </div>

        <x-auth-session-status class="auth-status" :status="session('status')" />

        @if (session('generated_password'))
            <div class="mb-4 rounded-xl border border-emerald-300/60 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-700/60 dark:bg-emerald-950/50 dark:text-emerald-100">
                <div class="font-semibold">Mật khẩu mới của bạn:</div>
                <div class="mt-1 select-all font-mono text-2xl font-bold tracking-widest">{{ session('generated_password') }}</div>
                <div class="mt-3">
                    <a class="auth-subtle-link font-semibold underline" href="{{ route('login') }}">Quay lại đăng nhập ngay →</a>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-fields">
            @csrf

            <div class="auth-field">
                <label for="email">Địa chỉ email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="ban@email.com" autocomplete="email" required autofocus data-auth-email>
                <x-input-error :messages="$errors->get('email')" class="auth-error" />
            </div>

            <button class="auth-submit" type="submit">
                Cấp mật khẩu mới
                <span aria-hidden="true">→</span>
            </button>

            <p class="auth-switch">
                Đã nhớ mật khẩu?
                <a href="{{ route('login') }}">Đăng nhập</a>
            </p>
        </form>
    </div>
</x-guest-layout>
