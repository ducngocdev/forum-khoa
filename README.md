<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

# Diễn đàn hỏi đáp học thuật cho sinh viên khoa

Niên luận: hệ thống hỏi đáp riêng của khoa, thay cho việc hỏi rải rác trong nhóm chat.
Công nghệ: Laravel 12, MySQL (full-text search), Blade, Tailwind CSS.

## Chức năng
- Đăng bài theo hai dạng Thắc mắc và Chia sẻ; trả lời, bình luận theo môn học
- Bình chọn, chọn câu trả lời được chấp nhận
- Chat riêng, chặn liên hệ và báo cáo tin nhắn cho kiểm duyệt viên
- Tìm kiếm full-text theo từ khóa, lọc theo môn và thẻ, sắp xếp theo mới nhất/nhiều phiếu/nhiều lượt xem
- Gợi ý câu hỏi tương tự khi đang soạn câu hỏi mới
- Đăng câu hỏi không bắt buộc chọn môn học, đính kèm tối đa 6 tệp (ảnh tối đa 5 MB/tệp, video tối đa 50 MB/tệp)
- Chống gian lận bình chọn (không tự bầu, giới hạn tần suất thao tác, phát hiện bầu dồn; phiếu nghi vấn không tính điểm bài viết hoặc uy tín)
- Điểm uy tín thành viên và lịch sử điểm
- Báo cáo vi phạm, kiểm duyệt nội dung
- Thống kê câu hỏi theo môn, người đóng góp nổi bật (dùng SQL view)
- Hồ sơ cá nhân có ảnh đại diện, vai trò/học vị, lớp, năm học, giới thiệu và lịch sử hoạt động
- Quyền giảng viên, kiểm duyệt viên và quản trị viên được cấp qua quản trị; chức danh hồ sơ chỉ dùng để hiển thị
- Lưu bài đăng và câu trả lời để xem lại trong trang cá nhân
- Chợ sách cũ để thành viên đăng bán hoặc cho tặng, tìm kiếm và lọc theo hình thức; ảnh sách tùy chọn (JPG, PNG, GIF, WEBP, tối đa 5MB)

## Quy tắc dữ liệu
- Câu trả lời được chấp nhận chỉ được tham chiếu tại `questions.accepted_answer_id`; khóa ngoại ghép bảo đảm câu trả lời thuộc đúng câu hỏi.
- Điểm uy tín lưu và tính toán theo giá trị có dấu để lịch sử cộng/trừ luôn khớp; giao diện chỉ hiển thị tối thiểu là 0.
- Bình chọn hợp lệ cộng/trừ 5 điểm cho tác giả; hủy phiếu hoặc đổi chiều ghi điểm bù chính xác. Chọn đáp án được chấp nhận cộng 10 điểm cho người trả lời, bỏ chấp nhận trừ lại 10 điểm; phiếu nghi vấn không ảnh hưởng điểm.
- Ẩn nội dung vi phạm trừ 20 điểm (tin nhắn riêng không trừ); khôi phục nội dung hoàn lại khoản trừ một lần.
- Lịch sử uy tín phân biệt bình chọn mới, hủy bình chọn (`vote_cancelled`) và đổi chiều (`vote_changed`).
- Lượt xem chỉ tính tài khoản đã đăng nhập, mỗi tài khoản một lần cho mỗi bài; lượt xem của tác giả và khách chưa đăng nhập không được tính.
- Báo cáo lưu người gửi và người kiểm duyệt đã xử lý bằng quan hệ khóa ngoại; khi xóa người kiểm duyệt, báo cáo vẫn được giữ lại.
- `question_media` lưu đường dẫn, MIME và tên tệp; nội dung ảnh/video nằm trên public disk tại `storage/app/public`, không nằm trong SQL dump. Sao lưu thư mục này cùng database và tạo liên kết `public/storage` bằng `php artisan storage:link`.

## Cài đặt
1. Bật MySQL, tạo database `forum_khoa` (utf8mb4_unicode_ci)
2. `composer install` và `npm install`
3. `copy .env.example .env` rồi `php artisan key:generate`
4. Bật tiện ích PHP `fileinfo` trong `php.ini`; đặt `upload_max_filesize=50M` và `post_max_size=310M` để hỗ trợ tối đa 6 tệp, mỗi video 50 MB. Khởi động lại PHP/server sau khi đổi cấu hình.
5. `php artisan migrate --seed` và `php artisan storage:link`
6. `npm run build`, sau đó chạy `composer serve` và mở http://127.0.0.1:8000. Lệnh này xóa dấu Vite dev server cũ trước khi chạy để giao diện dùng asset đã build.

## Kiểm thử và CI

- Chạy kiểm thử PHP bằng `composer test`; môi trường cần bật extension `fileinfo` và `pdo_sqlite`.
- Kiểm tra frontend production bằng `npm run build`.
- Chạy smoke tests trình duyệt bằng `npm test`; Playwright sẽ tạo SQLite database riêng trong `database/browser-tests.sqlite`.
- GitHub Actions chạy PHP tests trên SQLite và MySQL, build frontend, và smoke tests Chromium khi push hoặc tạo pull request.

## Lưu ý production

- Các tài khoản mẫu bên dưới chỉ dùng cho môi trường phát triển. Không chạy `php artisan migrate --seed` trên production.
- Cấu hình `APP_ENV=production`, `APP_DEBUG=false`, khóa `APP_KEY`, cookie/session bảo mật và thông tin database riêng trước khi triển khai.

## Tài khoản thử (mật khẩu: password)

> Chỉ dùng trong môi trường phát triển cục bộ.

- Quản trị: admin@forum.test
- Kiểm duyệt viên: mod@forum.test
- Sinh viên: a@forum.test, b@forum.test
