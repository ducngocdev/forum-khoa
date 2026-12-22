<x-guest-layout>
    <div class="auth-form">
        <div class="auth-heading">
            <p class="auth-eyebrow">PHIÊN LÀM VIỆC</p>
            <h2>Phiên làm việc đã hết hạn</h2>
            <p>Trang đăng nhập hoặc biểu mẫu đã mở quá lâu. Vui lòng mở lại trang rồi thực hiện thao tác một lần nữa.</p>
        </div>

        <div class="auth-fields">
            <a class="auth-submit text-center" href="{{ route('login') }}">Mở lại trang đăng nhập</a>
            <a class="auth-subtle-link text-center" href="{{ route('home') }}">Về trang chủ</a>
        </div>
    </div>
</x-guest-layout>
