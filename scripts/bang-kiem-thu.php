<?php

declare(strict_types=1);

/**
 * Kịch bản kiểm thử tự động sinh dữ liệu thực tế cho BẢNG KIỂM THỬ – forum-khoa-main.
 * Chạy trên CSDL SQLite in-memory riêng biệt (KHÔNG động vào dữ liệu thật MySQL forum_khoa).
 *
 * Cách chạy:
 *   php -d extension=fileinfo -d extension=gd scripts/bang-kiem-thu.php
 */

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');
putenv('MAIL_MAILER=array');
putenv('QUEUE_CONNECTION=sync');
putenv('BCRYPT_ROUNDS=4');

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

use App\Models\{Answer, Book, Comment, DirectMessage, Friendship, Question, Report, Subject, User, Vote};
use App\Services\{AcceptedAnswerService, VoteService};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Artisan, Auth, DB, Hash, Storage};

$app->make(Kernel::class)->bootstrap();
$app['config']->set('app.url', 'http://127.0.0.1:8000');
$app['config']->set('database.default', 'sqlite');
$app['config']->set('database.connections.sqlite.database', ':memory:');
$app['config']->set('session.driver', 'array');
$app['config']->set('cache.default', 'array');

Storage::fake('public');
Artisan::call('migrate:fresh', ['--force' => true]);

$http = $app->make(HttpKernel::class);

function httpReq(
    $http,
    string $method,
    string $uri,
    array $data = [],
    ?User $user = null,
    bool $json = false,
    array $files = []
) {
    global $app;
    if (Auth::guard('web')->check()) {
        Auth::guard('web')->logout();
    }
    Auth::forgetGuards();
    $session = $app->make('session')->driver();
    $session->invalidate();
    $session->regenerateToken();
    $session->start();
    if ($user) {
        Auth::guard('web')->setUser($user);
        $session->put('login_web_' . sha1('Illuminate\Auth\SessionGuard'), $user->id);
    }

    $server = ['HTTP_HOST' => '127.0.0.1:8000'];
    if ($json) {
        $server['HTTP_ACCEPT'] = 'application/json';
        $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    }
    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $data['_token'] = $session->token();
    }

    $req = Request::create($uri, $method, $data, [], $files, $server);
    $req->setLaravelSession($session);
    if ($json) {
        $req->headers->set('Accept', 'application/json');
        $req->headers->set('X-Requested-With', 'XMLHttpRequest');
    }
    $app->instance('request', $req);
    $resp = $http->handle($req);
    $errors = $session->get('errors') ? $session->get('errors')->all() : [];
    return [
        'status' => $resp->getStatusCode(),
        'content' => (string) $resp->getContent(),
        'json' => $json ? json_decode((string) $resp->getContent(), true) : null,
        'errors' => $errors,
        'location' => $resp->headers->get('Location'),
    ];
}

// Seed base accounts & subjects
$admin = User::create([
    'name' => 'Quản trị', 'email' => 'admin@forum.test',
    'password' => Hash::make('password'), 'role' => 'admin', 'role_assigned' => true,
]);
$mod = User::create([
    'name' => 'Kiểm duyệt viên', 'email' => 'mod@forum.test',
    'password' => Hash::make('password'), 'role' => 'moderator', 'role_assigned' => true,
]);
$teacher = User::create([
    'name' => 'Giảng viên Minh', 'email' => 'teacher@forum.test',
    'password' => Hash::make('password'), 'role' => 'teacher', 'role_assigned' => true, 'academic_title' => 'Giảng viên',
]);
$svA = User::create([
    'name' => 'Sinh viên A', 'email' => 'a@forum.test',
    'password' => Hash::make('password'), 'role' => 'student', 'role_assigned' => true,
]);
$svB = User::create([
    'name' => 'Sinh viên B', 'email' => 'b@forum.test',
    'password' => Hash::make('password'), 'role' => 'student', 'role_assigned' => true,
]);
$svC = User::create([
    'name' => 'Sinh viên C', 'email' => 'c@forum.test',
    'password' => Hash::make('password'), 'role' => 'student', 'role_assigned' => true,
]);
$unassigned = User::create([
    'name' => 'Tài khoản mới', 'email' => 'new@forum.test',
    'password' => Hash::make('password'), 'role' => 'student', 'role_assigned' => false,
]);

$subj = Subject::create(['code' => 'IN4107', 'name' => 'Cơ sở dữ liệu']);

$results = [];
$add = function (string $group, string $feature, string $input, string $expected, string $actual, bool $ok) use (&$results) {
    $results[] = [
        'stt' => count($results) + 1,
        'group' => $group,
        'feature' => $feature,
        'input' => $input,
        'expected' => $expected,
        'actual' => $actual,
        'passed' => $ok,
    ];
};

// === 1. XÁC THỰC ===
$r = httpReq($http, 'GET', '/login');
$add('Xác thực', 'Mở trang đăng nhập', 'GET /login', 'HTTP 200, hiển thị biểu mẫu đăng nhập', "HTTP {$r['status']}, có form đăng nhập: " . (str_contains($r['content'], 'name="email"') ? 'có' : 'không'), $r['status'] === 200 && str_contains($r['content'], 'name="email"'));

$r = httpReq($http, 'POST', '/login', ['email' => 'a@forum.test', 'password' => 'password']);
$add('Xác thực', 'Đăng nhập đúng mật khẩu', 'a@forum.test / password', 'HTTP 302, chuyển vào hệ thống', "HTTP {$r['status']}, redirect: " . parse_url((string)$r['location'], PHP_URL_PATH), $r['status'] === 302 && !str_contains((string)$r['location'], '/login'));

$r = httpReq($http, 'POST', '/login', ['email' => 'a@forum.test', 'password' => 'SaiMatKhau1'], null, true);
$msg = $r['json']['message'] ?? '';
$add('Xác thực', 'Đăng nhập sai mật khẩu', 'a@forum.test / SaiMatKhau1', 'HTTP 422, báo lỗi xác thực', "HTTP {$r['status']}: {$msg}", $r['status'] === 422 && $msg !== '');

$r = httpReq($http, 'POST', '/login', ['email' => '', 'password' => ''], null, true);
$msg = $r['json']['message'] ?? '';
$add('Xác thực', 'Đăng nhập bỏ trống ô bắt buộc', 'email="", password=""', 'HTTP 422, báo thiếu email và mật khẩu', "HTTP {$r['status']}: {$msg}", $r['status'] === 422 && $msg !== '');

$r = httpReq($http, 'POST', '/login', ['email' => 'khongco@forum.test', 'password' => 'Abc@12345'], null, true);
$msg2 = $r['json']['message'] ?? '';
$add('Xác thực', 'Đăng nhập email không tồn tại', 'khongco@forum.test / Abc@12345', 'HTTP 422, báo lỗi chung giống sai mật khẩu', "HTTP {$r['status']}: {$msg2}", $r['status'] === 422 && $msg2 !== '');

// === 2. CÂU HỎI & BÀI CHIA SẺ ===
$r = httpReq($http, 'POST', '/questions', [
    'title' => 'Khác nhau giữa INNER JOIN và LEFT JOIN?',
    'body' => 'Mong anh chị giải thích kèm ví dụ SQL dễ hiểu.',
    'subject_id' => $subj->id,
    'post_type' => 'question',
], $svA);
$q1 = Question::where('title', 'Khác nhau giữa INNER JOIN và LEFT JOIN?')->first();
$add('Câu hỏi & Bài chia sẻ', 'Đăng câu hỏi hợp lệ', 'svA đăng câu hỏi về INNER JOIN / LEFT JOIN', 'Lưu câu hỏi, chuyển tới trang chi tiết', "HTTP {$r['status']}, id=" . ($q1?->id ?? 'null'), $r['status'] === 302 && $q1 !== null);

$r = httpReq($http, 'POST', '/questions', ['title' => '', 'body' => '', 'post_type' => 'question'], $svA);
$add('Câu hỏi & Bài chia sẻ', 'Đăng câu hỏi bỏ trống tiêu đề', 'title="", body=""', 'Từ chối, báo lỗi tiếng Việt', "HTTP {$r['status']}, lỗi: " . implode('; ', $r['errors']), $r['status'] === 302 && count($r['errors']) >= 1);

$r = httpReq($http, 'POST', '/questions', [
    'title' => 'Kinh nghiệm ôn tập cấu trúc dữ liệu',
    'body' => 'Chia sẻ lộ trình luyện cây và đồ thị cho sinh viên.',
    'post_type' => 'share',
], $svA);
$qShare = Question::where('title', 'Kinh nghiệm ôn tập cấu trúc dữ liệu')->first();
$add('Câu hỏi & Bài chia sẻ', 'Đăng bài chia sẻ (không cần môn học)', 'post_type="share", subject_id=null', 'Lưu bài thành công với loại share', "HTTP {$r['status']}, id=" . ($qShare?->id ?? 'null') . ", post_type=" . ($qShare?->post_type ?? ''), $qShare?->post_type === 'share');

$r = httpReq($http, 'GET', "/questions/{$q1->id}/edit", [], $svB);
$add('Câu hỏi & Bài chia sẻ', 'Sửa câu hỏi của người khác', 'svB mở trang sửa câu hỏi của svA', 'Từ chối HTTP 403', "HTTP {$r['status']}", $r['status'] === 403);

$r = httpReq($http, 'PUT', "/questions/{$q1->id}", [
    'title' => 'Khác nhau giữa INNER JOIN và LEFT JOIN? (đã sửa)',
    'body' => 'Mong anh chị giải thích kèm ví dụ SQL dễ hiểu hơn.',
    'subject_id' => $subj->id,
    'post_type' => 'question',
], $svA);
$add('Câu hỏi & Bài chia sẻ', 'Tác giả sửa câu hỏi của mình', 'svA cập nhật tiêu đề câu hỏi #1', 'HTTP 302, tiêu đề được cập nhật trong DB', "HTTP {$r['status']}, title mới có '(đã sửa)': " . (str_contains($q1->fresh()->title, '(đã sửa)') ? 'có' : 'không'), str_contains($q1->fresh()->title, '(đã sửa)'));

$r = httpReq($http, 'POST', "/questions/{$q1->id}/pin", [], $svA);
$add('Câu hỏi & Bài chia sẻ', 'Sinh viên thử ghim bài viết', 'svA gọi POST /questions/{id}/pin', 'Từ chối HTTP 403', "HTTP {$r['status']}", $r['status'] === 403);

$r = httpReq($http, 'POST', "/questions/{$q1->id}/pin", [], $teacher);
$add('Câu hỏi & Bài chia sẻ', 'Giảng viên ghim bài viết', 'Giảng viên Minh gọi POST /questions/{id}/pin', 'HTTP 302, is_pinned=true', "HTTP {$r['status']}, is_pinned=" . ($q1->fresh()->is_pinned ? 'true' : 'false'), $q1->fresh()->is_pinned === true);

// === 3. CÂU TRẢ LỜI & CHẤP NHẬN ĐÁP ÁN ===
$r = httpReq($http, 'POST', "/questions/{$q1->id}/answers", [
    'body' => 'INNER JOIN chỉ giữ dòng khớp ở cả hai bảng, LEFT JOIN giữ toàn bộ bảng bên trái.',
], $admin);
$a1 = Answer::where('question_id', $q1->id)->where('user_id', $admin->id)->first();
$add('Câu trả lời & Chấp nhận', 'Gửi câu trả lời hợp lệ', 'Quản trị trả lời câu hỏi #1 của svA', 'Lưu câu trả lời thành công', "HTTP {$r['status']}, answer_id=" . ($a1?->id ?? 'null'), $r['status'] === 302 && $a1 !== null);

$r = httpReq($http, 'POST', "/questions/{$q1->id}/answers", ['body' => '   '], $svB);
$add('Câu trả lời & Chấp nhận', 'Gửi câu trả lời rỗng', 'body="   "', 'Từ chối, báo lỗi nội dung trống', "HTTP {$r['status']}, lỗi: " . implode('; ', $r['errors']), $r['status'] === 302 && count($r['errors']) >= 1);

$r = httpReq($http, 'POST', "/answers/{$a1->id}/accept", [], $svB);
$add('Câu trả lời & Chấp nhận', 'Người không phải chủ bài thử chấp nhận', 'svB bấm chấp nhận câu trả lời trên bài svA', 'Từ chối HTTP 403', "HTTP {$r['status']}", $r['status'] === 403);

$svARepBefore = $svA->fresh()->reputation;
$adminRepBefore = $admin->fresh()->reputation;
$r = httpReq($http, 'POST', "/answers/{$a1->id}/accept", [], $svA);
$svARepAfter = $svA->fresh()->reputation;
$adminRepAfter = $admin->fresh()->reputation;
$add(
    'Câu trả lời & Chấp nhận',
    'Chủ bài chấp nhận đáp án (quy tắc điểm mới)',
    'svA chấp nhận câu trả lời của Quản trị',
    'Tác giả trả lời +15 đ; người hỏi giữ nguyên (không +2 đ)',
    "HTTP {$r['status']}; Quản trị: {$adminRepBefore}→{$adminRepAfter} (+15); svA: {$svARepBefore}→{$svARepAfter} (0)",
    $adminRepAfter - $adminRepBefore === 15 && $svARepAfter - $svARepBefore === 0
);

$acceptedInView = (int) DB::table('v_top_contributors')->where('id', $admin->id)->value('accepted');
$add(
    'Câu trả lời & Chấp nhận',
    'View v_top_contributors đếm đúng "chấp nhận"',
    'Truy vấn v_top_contributors cho Quản trị',
    'accepted = 1 (không bị 0 do lỗi JOIN cũ)',
    "accepted={$acceptedInView}",
    $acceptedInView === 1
);

// === 4. BÌNH CHỌN (VOTE) & UY TÍN ===
$r = httpReq($http, 'POST', '/votes', ['type' => 'answer', 'id' => $a1->id, 'value' => 1], $teacher, true);
$add(
    'Bình chọn (Vote) & Uy tín',
    'Vote "Hữu ích" (+1) cho câu trả lời qua JSON',
    'Giảng viên vote +1 cho câu trả lời của Quản trị',
    'HTTP 200, score=1, tác giả +10 đ',
    "HTTP {$r['status']}, score=" . ($r['json']['score'] ?? 'null') . ", user_vote=" . ($r['json']['user_vote'] ?? 'null') . ", rep Quản trị={$admin->fresh()->reputation}",
    $r['status'] === 200 && ($r['json']['score'] ?? null) === 1 && $admin->fresh()->reputation === 25
);

$r = httpReq($http, 'POST', '/votes', ['type' => 'answer', 'id' => $a1->id, 'value' => 1], $admin, true);
$add(
    'Bình chọn (Vote) & Uy tín',
    'Chặn tự vote bài của chính mình',
    'Quản trị tự vote +1 câu trả lời của mình',
    'HTTP 422, báo không thể tự bình chọn',
    "HTTP {$r['status']}: " . ($r['json']['message'] ?? ''),
    $r['status'] === 422 && str_contains((string)($r['json']['message'] ?? ''), 'chính mình')
);

$r = httpReq($http, 'POST', '/votes', ['type' => 'answer', 'id' => $a1->id, 'value' => -1], $svC, true);
$add(
    'Bình chọn (Vote) & Uy tín',
    'Vote "Chưa đạt" (-1) khi uy tín < 15',
    'svC (0 đ uy tín) vote -1 câu trả lời',
    'HTTP 422, yêu cầu tối thiểu 15 điểm uy tín',
    "HTTP {$r['status']}: " . ($r['json']['message'] ?? ''),
    $r['status'] === 422 && str_contains((string)($r['json']['message'] ?? ''), '15')
);

$r = httpReq($http, 'POST', '/votes', ['type' => 'answer', 'id' => $a1->id, 'value' => 1], $teacher, true);
$uv = is_array($r['json']) && array_key_exists('user_vote', $r['json']) ? $r['json']['user_vote'] : 'missing';
$add(
    'Bình chọn (Vote) & Uy tín',
    'Bấm lại cùng chiều để hủy vote',
    'Giảng viên bấm lại +1 trên câu trả lời vừa vote',
    'HTTP 200, score=0, user_vote=null, rep Quản trị về 15',
    "HTTP {$r['status']}, score=" . ($r['json']['score'] ?? 'null') . ", user_vote=" . json_encode($uv) . ", rep Quản trị={$admin->fresh()->reputation}",
    $r['status'] === 200 && ($r['json']['score'] ?? null) === 0 && $uv === null && $admin->fresh()->reputation === 15
);

$c1 = Comment::create(['user_id' => $svB->id, 'commentable_type' => Question::class, 'commentable_id' => $q1->id, 'body' => 'Bình luận thử nghiệm']);
$r = httpReq($http, 'POST', '/votes', ['type' => 'comment', 'id' => $c1->id, 'value' => 1], $svA, true);
$add('Bình chọn (Vote) & Uy tín', 'Không cho vote bình luận', 'POST /votes với type="comment"', 'HTTP 422, từ chối', "HTTP {$r['status']}: " . ($r['json']['message'] ?? ''), $r['status'] === 422);

// Suspicious reciprocal voting (giống VoteInteractionTest)
$qByB = Question::create(['user_id' => $svB->id, 'subject_id' => $subj->id, 'title' => 'Câu hỏi kiểm tra vote chéo B', 'body' => 'Nội dung kiểm tra bình chọn qua lại giữa hai tài khoản.']);
VoteService::cast($svA, $qByB, 1);
VoteService::cast($svB, $q1, 1);
VoteService::cast($svB, $qShare, 1);
$suspVote = Vote::where('user_id', $svB->id)->where('votable_type', Question::class)->where('votable_id', $qShare->id)->first();
$add(
    'Bình chọn (Vote) & Uy tín',
    'Phát hiện vote đổi chéo (chống gian lận)',
    'svA vote bài svB, sau đó svB vote lại 2 bài svA trong 24h',
    'Phiếu sau bị đánh dấu is_suspicious=true, score=0',
    "is_suspicious=" . ($suspVote?->is_suspicious ? 'true' : 'false') . ", reasons=" . json_encode($suspVote?->suspicion_reasons) . ", score={$qShare->fresh()->score}",
    $suspVote?->is_suspicious === true && $qShare->fresh()->score === 0
);

// === 5. TÌM KIẾM & BOOKMARK ===
$r = httpReq($http, 'GET', '/questions?q=kinh+nghiem+on+tap');
$add(
    'Tìm kiếm & Bookmark',
    'Tìm kiếm tiếng Việt không dấu',
    'GET /questions?q=kinh+nghiem+on+tap',
    'HTTP 200, tìm thấy bài "Kinh nghiệm ôn tập cấu trúc dữ liệu"',
    "HTTP {$r['status']}, có bài khớp: " . (str_contains($r['content'], 'Kinh nghiệm ôn tập cấu trúc dữ liệu') ? 'có' : 'không'),
    $r['status'] === 200 && str_contains($r['content'], 'Kinh nghiệm ôn tập cấu trúc dữ liệu')
);

$r = httpReq($http, 'POST', "/questions/{$q1->id}/bookmark", [], $svB, true);
$rDel = httpReq($http, 'DELETE', "/questions/{$q1->id}/bookmark", [], $svB, true);
$add(
    'Tìm kiếm & Bookmark',
    'Lưu và bỏ lưu câu hỏi qua AJAX',
    'POST rồi DELETE /questions/{id}/bookmark',
    'Lưu: saved=true; Bỏ lưu: saved=false',
    "Lưu HTTP {$r['status']} (saved=" . json_encode($r['json']['saved'] ?? null) . "); Bỏ lưu HTTP {$rDel['status']} (saved=" . json_encode($rDel['json']['saved'] ?? null) . ")",
    $r['status'] === 200 && ($r['json']['saved'] ?? false) === true && ($rDel['json']['saved'] ?? true) === false
);

// === 6. SÁCH & LƯU TRỮ TỆP ===
$img = UploadedFile::fake()->image('sach.png', 200, 200);
$r = httpReq($http, 'POST', '/books', [
    'title' => 'Giáo trình Laravel 12',
    'author' => 'Khoa CNTT',
    'price' => '50000',
    'condition' => 'good',
    'type' => 'sale',
    'contact' => '0900000000',
    'description' => 'Sách ôn tập môn phát triển ứng dụng web.',
], $svA, false, ['image' => $img]);
$book = Book::where('title', 'Giáo trình Laravel 12')->first();
if ($book?->image_path && is_file(storage_path('app/public/' . $book->image_path))) {
    @unlink(storage_path('app/public/' . $book->image_path));
}
$add(
    'Sách & Lưu trữ tệp',
    'Đăng sách kèm ảnh bìa hợp lệ',
    'POST /books kèm file sach.png',
    'HTTP 302, lưu sách và đường dẫn ảnh',
    "HTTP {$r['status']}, id=" . ($book?->id ?? 'null') . ", có image_path: " . ($book?->image_path ? 'có' : 'không'),
    $r['status'] === 302 && $book?->image_path !== null
);

$r = httpReq($http, 'GET', '/storage/../.env');
$add('Sách & Lưu trữ tệp', 'Chặn path traversal tải tệp nhạy cảm', 'GET /storage/../.env', 'Từ chối HTTP 404', "HTTP {$r['status']}", $r['status'] === 404);

// === 7. CHAT RIÊNG & KẾT BẠN ===
$r = httpReq($http, 'POST', "/chat/messages/{$svB->id}", ['body' => 'Chào bạn, hỏi bài SQL nhé!'], $svA, true);
$dm = DirectMessage::where('sender_id', $svA->id)->where('receiver_id', $svB->id)->first();
$add(
    'Chat riêng & Kết bạn',
    'Gửi tin nhắn riêng thành công',
    'svA gửi tin cho svB',
    'HTTP 200/201, tin được lưu vào direct_messages',
    "HTTP {$r['status']}, message_id=" . ($dm?->id ?? 'null'),
    in_array($r['status'], [200, 201], true) && $dm !== null
);

$r = httpReq($http, 'POST', "/chat/messages/{$svA->id}", ['body' => 'Tự nhắn'], $svA, true);
$add('Chat riêng & Kết bạn', 'Chặn tự gửi tin nhắn cho chính mình', 'svA gửi tin cho svA', 'Từ chối HTTP 403/422', "HTTP {$r['status']}", in_array($r['status'], [403, 422], true));

$r = httpReq($http, 'POST', "/friends/request/{$svB->id}", [], $svA, true);
$rAcc = httpReq($http, 'POST', "/friends/accept/{$svA->id}", [], $svB, true);
$fr = Friendship::where('user_id', $svA->id)->where('friend_id', $svB->id)->first();
$add(
    'Chat riêng & Kết bạn',
    'Gửi và chấp nhận lời mời kết bạn',
    'svA gửi lời mời → svB chấp nhận qua JSON',
    'status chuyển thành accepted',
    "Gửi HTTP {$r['status']}; Chấp nhận HTTP {$rAcc['status']}; DB status=" . ($fr?->status ?? 'null'),
    $fr?->status === 'accepted'
);

// === 8. KIỂM DUYỆT & PHÂN QUYỀN ===
$r = httpReq($http, 'POST', '/reports', ['type' => 'question', 'id' => $qByB->id, 'reason' => 'Tự báo cáo bài mình'], $svB);
$add('Kiểm duyệt & Phân quyền', 'Chặn tự báo cáo bài viết của chính mình', 'svB report bài qByB của chính svB', 'Từ chối HTTP 302 kèm lỗi', "HTTP {$r['status']}, lỗi: " . implode('; ', $r['errors']), $r['status'] === 302 && count($r['errors']) >= 1);

$rep = Report::create([
    'reporter_id' => $svC->id, 'reportable_type' => Question::class,
    'reportable_id' => $qByB->id, 'reason' => 'Nội dung spam thử nghiệm', 'status' => 'pending',
]);
$r = httpReq($http, 'POST', "/moderation/{$rep->id}/hide", [], $svA);
$add('Kiểm duyệt & Phân quyền', 'Sinh viên thử truy cập thao tác kiểm duyệt', 'svA gọi POST /moderation/{report}/hide', 'Từ chối HTTP 403', "HTTP {$r['status']}", $r['status'] === 403);

$repBefore = $svB->fresh()->reputation;
$r = httpReq($http, 'POST', "/moderation/{$rep->id}/hide", [], $mod);
$repAfter = $svB->fresh()->reputation;
$add(
    'Kiểm duyệt & Phân quyền',
    'Kiểm duyệt viên ẩn bài vi phạm & trừ 20 đ',
    'Mod xử lý báo cáo ẩn bài qByB của svB',
    'is_hidden=true, tác giả bị trừ 20 đ uy tín',
    "HTTP {$r['status']}; is_hidden=" . ($qByB->fresh()->is_hidden ? 'true' : 'false') . "; rep svB: {$repBefore}→{$repAfter}",
    $qByB->fresh()->is_hidden === true && ($repBefore - $repAfter) === 20
);

$r = httpReq($http, 'POST', "/moderation/restore/question/{$qByB->id}", [], $mod);
$add(
    'Kiểm duyệt & Phân quyền',
    'Khôi phục bài đã ẩn & hoàn điểm uy tín',
    'Mod gọi POST /moderation/restore/question/{id}',
    'is_hidden=false, hoàn lại 20 đ uy tín',
    "HTTP {$r['status']}; is_hidden=" . ($qByB->fresh()->is_hidden ? 'true' : 'false') . "; rep svB={$svB->fresh()->reputation}",
    $qByB->fresh()->is_hidden === false && $svB->fresh()->reputation === $repBefore
);

$r = httpReq($http, 'GET', '/appeals', [], $svA);
$rMod = httpReq($http, 'GET', '/moderation', [], $mod);
$add(
    'Kiểm duyệt & Phân quyền',
    'Đã gỡ bỏ mục Khiếu nại (/appeals)',
    'GET /appeals và kiểm tra nội dung GET /moderation',
    '/appeals trả HTTP 404; /moderation không còn "Khiếu nại chờ xử lý"',
    "/appeals: HTTP {$r['status']}; /moderation có 'Khiếu nại chờ xử lý': " . (str_contains($rMod['content'], 'Khiếu nại chờ xử lý') ? 'có' : 'không'),
    $r['status'] === 404 && $rMod['status'] === 200 && !str_contains($rMod['content'], 'Khiếu nại chờ xử lý')
);

// === 9. QUẢN TRỊ TÀI KHOẢN ===
$r = httpReq($http, 'GET', '/admin/users', [], $svA);
$add('Quản trị tài khoản', 'Sinh viên gọi trang quản lý tài khoản', 'svA gọi GET /admin/users', 'Từ chối HTTP 403', "HTTP {$r['status']}", $r['status'] === 403);

$r = httpReq($http, 'PATCH', "/admin/users/{$admin->id}/role", ['role' => 'student'], $admin);
$add(
    'Quản trị tài khoản',
    'Khóa không cho đổi vai trò Admin',
    'Admin thử đổi role của chính tài khoản Admin thành student',
    'Từ chối HTTP 403/422, role giữ nguyên admin',
    "HTTP {$r['status']}; role hiện tại={$admin->fresh()->role}",
    $admin->fresh()->role === 'admin'
);

$r = httpReq($http, 'PATCH', "/admin/users/{$svC->id}/lock", [], $admin);
$rLogin = httpReq($http, 'POST', '/login', ['email' => 'c@forum.test', 'password' => 'password'], null, true);
$rUnlock = httpReq($http, 'PATCH', "/admin/users/{$svC->id}/unlock", [], $admin);
$lockMsg = $rLogin['json']['message'] ?? '';
$add(
    'Quản trị tài khoản',
    'Khóa tài khoản và chặn đăng nhập',
    'Admin khóa svC → svC thử đăng nhập → mở khóa lại',
    'Khóa thành công; đăng nhập bị chặn; mở khóa thành công',
    "Khóa HTTP {$r['status']}; đăng nhập khi khóa: HTTP {$rLogin['status']} ({$lockMsg}); mở khóa HTTP {$rUnlock['status']}",
    $r['status'] === 302 && $rLogin['status'] === 422 && $lockMsg !== '' && $rUnlock['status'] === 302 && $svC->fresh()->is_banned === false
);

// Output JSON summary
$outJson = __DIR__ . '/../storage/logs/bang_kiem_thu_results.json';
file_put_contents($outJson, json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$passed = count(array_filter($results, fn ($x) => $x['passed']));
$total = count($results);
echo "TONG KET: {$passed}/{$total} DAT\n";
foreach ($results as $row) {
    $flag = $row['passed'] ? 'DAT' : 'FAIL';
    echo sprintf("[%2d] %-4s | %-26s | %s\n", $row['stt'], $flag, $row['group'], $row['feature']);
    if (!$row['passed']) {
        echo "       ACTUAL: {$row['actual']}\n";
    }
}
