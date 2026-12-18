<?php
namespace Database\Seeders;

use App\Models\{Answer, Question, Subject, Tag, User};
use App\Services\{AcceptedAnswerService, VoteService};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@forum.test'],
            ['name' => 'Quản trị', 'password' => 'password', 'role' => 'admin', 'role_assigned' => true]
        );
        $mod = User::firstOrCreate(
            ['email' => 'mod@forum.test'],
            ['name' => 'Kiểm duyệt viên', 'password' => 'password', 'role' => 'moderator', 'role_assigned' => true]
        );
        $teacher = User::firstOrCreate(
            ['email' => 'teacher@forum.test'],
            ['name' => 'Giảng viên Minh', 'password' => 'password', 'role' => 'teacher', 'role_assigned' => true, 'academic_title' => 'Giảng viên']
        );
        $studentA = User::firstOrCreate(['email' => 'a@forum.test'], ['name' => 'Sinh viên A', 'password' => 'password']);
        $studentB = User::firstOrCreate(['email' => 'b@forum.test'], ['name' => 'Sinh viên B', 'password' => 'password']);

        if (User::count() < 12) {
            User::factory(12 - User::count())->create();
        }

        $this->call(CurriculumSubjectSeeder::class);

        $subjects = collect([
            Subject::where('code', 'IN4012N')->firstOrFail(),
            Subject::where('code', 'IN4107')->firstOrFail(),
            Subject::where('code', 'IN4227')->firstOrFail(),
            Subject::where('code', 'IN4309N')->firstOrFail(),
        ]);

        $tags = collect([
            ['php', 'php'],
            ['laravel', 'laravel'],
            ['sql', 'sql'],
            ['java', 'java'],
            ['mạng', 'mang'],
            ['thuật toán', 'thuat-toan'],
        ])->map(fn ($tag) => Tag::firstOrCreate(
            ['slug' => $tag[1]],
            ['name' => $tag[0]]
        ));

        $featuredQuestions = [];
        foreach ([
            [$studentA, $subjects[1], 'sql', 'Khác nhau giữa INNER JOIN và LEFT JOIN là gì?', 'Em chưa hiểu rõ khi nào dùng INNER JOIN và khi nào dùng LEFT JOIN, mong anh chị giải thích kèm ví dụ.'],
            [$studentA, $subjects[1], 'sql', 'Chuẩn hóa dữ liệu đến dạng chuẩn 3NF như thế nào?', 'Em có một bảng đơn hàng chứa cả thông tin khách hàng, nên tách ra sao để đạt 3NF?'],
            [$studentB, $subjects[0], 'php', 'Cách cài đặt PHP trên Windows?', 'Em cần cài môi trường PHP để thực hành lập trình trên Windows.'],
            [$studentB, $subjects[2], 'laravel', 'Laravel middleware hoạt động như thế nào?', 'Middleware kiểm tra request ở những bước nào trước khi tới controller?'],
            [$admin, $subjects[2], 'laravel', 'Hướng dẫn cấu trúc thư mục và quy chuẩn đồ án Laravel 12', 'Tổng hợp các lưu ý về Migration, Service layer và kiểm thử Feature Test cho sinh viên khoa.'],
            [$admin, $subjects[1], 'sql', 'Mẹo tối ưu chỉ mục (Index) và truy vấn trên MySQL 8', 'Khi nào nên dùng composite index và cách đọc EXPLAIN để tránh full table scan.'],
            [$mod, $subjects[3], 'thuật toán', 'Kinh nghiệm ôn tập cấu trúc dữ liệu và thuật toán hiệu quả?', 'Chia sẻ lộ trình luyện tập các dạng bài đồ thị, cây và quy hoạch động cho sinh viên năm hai.'],
        ] as [$author, $subject, $tagName, $title, $body]) {
            $question = Question::firstOrCreate(
                ['title' => $title],
                ['user_id' => $author->id, 'subject_id' => $subject->id, 'body' => $body]
            );
            $question->tags()->sync([$tags->firstWhere('name', $tagName)->id]);
            $featuredQuestions[] = $question;
        }

        $voters = User::whereNotIn('id', [$admin->id, $mod->id, $teacher->id])->get()->values();

        // Seed realistic answers, accepted answers, and votes so reputation strictly matches logs.
        if ($featuredQuestions[0]->answers()->count() === 0) {
            // Admin answers (4 answers, 2 accepted = +30)
            $adminAns1 = Answer::create([
                'question_id' => $featuredQuestions[0]->id,
                'user_id' => $admin->id,
                'body' => 'INNER JOIN chỉ giữ lại các dòng khớp ở cả hai bảng, còn LEFT JOIN giữ toàn bộ bảng bên trái và điền NULL nếu bảng phải không có bản ghi tương ứng.',
            ]);
            AcceptedAnswerService::toggle($featuredQuestions[0], $adminAns1);
            VoteService::cast($teacher, $adminAns1, 1);

            $adminAns2 = Answer::create([
                'question_id' => $featuredQuestions[1]->id,
                'user_id' => $admin->id,
                'body' => 'Để đạt chuẩn 3NF, bạn cần tách thông tin khách hàng ra bảng `customers` riêng và tham chiếu qua `customer_id` để loại bỏ phụ thuộc bắc cầu.',
            ]);
            AcceptedAnswerService::toggle($featuredQuestions[1], $adminAns2);
            VoteService::cast($mod, $adminAns2, 1);

            Answer::create([
                'question_id' => $featuredQuestions[2]->id,
                'user_id' => $admin->id,
                'body' => 'Bạn có thể tải bản PHP Thread Safe ZIP cho Windows, giải nén vào `C:\php`, thêm vào biến môi trường `PATH` và bật các extension cần thiết trong `php.ini`.',
            ]);

            Answer::create([
                'question_id' => $featuredQuestions[3]->id,
                'user_id' => $admin->id,
                'body' => 'Middleware hoạt động theo cơ chế pipeline: kiểm tra request trước khi vào controller và có thể xử lý tiếp response trước khi trả về trình duyệt.',
            ]);

            // Upvotes on Admin's own questions (+5 each)
            foreach ([0, 1, 2, 3] as $idx) {
                if (isset($voters[$idx])) {
                    VoteService::cast($voters[$idx], $featuredQuestions[4], 1);
                }
            }
            foreach ([4, 5, 6] as $idx) {
                if (isset($voters[$idx])) {
                    VoteService::cast($voters[$idx], $featuredQuestions[5], 1);
                }
            }

            // Moderator answers (3 answers, 1 accepted = +15) + upvotes on Mod's question (+20)
            $modAns1 = Answer::create([
                'question_id' => $featuredQuestions[2]->id,
                'user_id' => $mod->id,
                'body' => 'Ngoài cấu hình thủ công, bạn cũng có thể dùng Laragon hoặc XAMPP để có sẵn PHP, MySQL và Composer chạy ổn định trên Windows.',
            ]);
            AcceptedAnswerService::toggle($featuredQuestions[2], $modAns1);
            VoteService::cast($teacher, $modAns1, 1);

            Answer::create([
                'question_id' => $featuredQuestions[0]->id,
                'user_id' => $mod->id,
                'body' => 'Mẹo nhớ nhanh: dùng INNER JOIN khi bắt buộc phải có dữ liệu ở hai phía, dùng LEFT JOIN khi cần thống kê kèm các mục chưa có dữ liệu liên kết.',
            ]);

            Answer::create([
                'question_id' => $featuredQuestions[3]->id,
                'user_id' => $mod->id,
                'body' => 'Trong Laravel 12, bạn có thể đăng ký alias middleware trực tiếp trong `bootstrap/app.php` bằng `withMiddleware(...)`.',
            ]);

            foreach ([0, 1, 2, 3] as $idx) {
                if (isset($voters[$idx])) {
                    VoteService::cast($voters[$idx], $featuredQuestions[6], 1);
                }
            }

            // Teacher answer (accepted on Admin's question = +15 for teacher, +2 for admin)
            $teacherAns = Answer::create([
                'question_id' => $featuredQuestions[4]->id,
                'user_id' => $teacher->id,
                'body' => 'Nhóm nên ưu tiên tách nghiệp vụ phức tạp (như tính uy tín, kiểm duyệt) vào Service class để dễ viết Feature Test tự động.',
            ]);
            AcceptedAnswerService::toggle($featuredQuestions[4], $teacherAns);

            // Student A & B activity
            $studentAAns = Answer::create([
                'question_id' => $featuredQuestions[3]->id,
                'user_id' => $studentA->id,
                'body' => 'Em thấy dùng middleware rất tiện để kiểm tra trạng thái tài khoản bị khóa như `EnsureAccountIsNotBanned`.',
            ]);
            AcceptedAnswerService::toggle($featuredQuestions[3], $studentAAns);
            VoteService::cast($teacher, $studentAAns, 1);
            VoteService::cast($studentB, $featuredQuestions[0], 1);

            Answer::create([
                'question_id' => $featuredQuestions[1]->id,
                'user_id' => $studentB->id,
                'body' => 'Nên kiểm tra thêm khóa ngoại `FOREIGN KEY` sau khi tách bảng để đảm bảo toàn vẹn tham chiếu.',
            ]);
            VoteService::cast($studentA, $featuredQuestions[2], 1);
        }

        $samples = [
            ['Khi nào nên dùng Eloquent relationship?', 'Em đang phân vân giữa truy vấn Eloquent và Query Builder cho quan hệ giữa các bảng.'],
            ['Cách viết truy vấn tìm bản ghi trùng trong SQL?', 'Em muốn tìm các email bị trùng trong một bảng người dùng.'],
            ['Phân biệt interface và abstract class trong Java', 'Trong bài tập Java, trường hợp nào nên chọn interface thay vì abstract class?'],
            ['Subnet mask dùng để làm gì?', 'Em muốn hiểu cách subnet mask xác định phần mạng và phần host của địa chỉ IP.'],
            ['Thuật toán tìm kiếm nhị phân có điều kiện gì?', 'Dữ liệu cần được tổ chức ra sao để áp dụng tìm kiếm nhị phân?'],
            ['Làm sao tạo migration trong Laravel?', 'Em muốn thêm một cột mới vào bảng hiện có bằng migration.'],
            ['Cách chống SQL injection khi dùng PHP?', 'Nên truyền tham số cho câu truy vấn như thế nào để an toàn?'],
            ['Sự khác nhau giữa GET và POST?', 'Em cần chọn phương thức HTTP phù hợp cho form gửi dữ liệu.'],
            ['Làm sao phân trang dữ liệu với Laravel?', 'Một trang danh sách có nhiều bản ghi thì nên triển khai pagination ra sao?'],
            ['Khóa ngoại trong cơ sở dữ liệu có tác dụng gì?', 'Em muốn hiểu lợi ích của foreign key và các kiểu xóa liên đới.'],
            ['Độ phức tạp O(n log n) thường gặp ở đâu?', 'Những thuật toán sắp xếp phổ biến nào có độ phức tạp này?'],
            ['Java xử lý ngoại lệ như thế nào?', 'Em nên dùng try-catch và khai báo throws trong tình huống nào?'],
            ['Cách tạo API route trong Laravel 12?', 'Dự án Blade hiện tại muốn bổ sung một endpoint JSON thì bắt đầu từ đâu?'],
            ['TCP khác UDP ở điểm nào?', 'Em cần so sánh hai giao thức này trong tình huống truyền dữ liệu thực tế.'],
            ['Làm thế nào tối ưu truy vấn có nhiều JOIN?', 'Một truy vấn báo cáo đang chậm, em nên kiểm tra những yếu tố nào?'],
            ['PHP array_map và foreach nên dùng khi nào?', 'Hai cách xử lý danh sách này có khác biệt gì về khả năng đọc và hiệu năng?'],
            ['Cách thiết kế bảng lưu lịch sử thay đổi?', 'Em muốn lưu lại các lần cập nhật trạng thái của một bản ghi.'],
            ['Thuật toán BFS và DFS khác nhau ra sao?', 'Em muốn chọn thuật toán duyệt đồ thị phù hợp cho bài tập tìm đường.'],
        ];
        $authors = $voters;
        $answerBodies = [
            'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',
            'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',
            'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',
        ];

        foreach ($samples as [$title, $body]) {
            $question = Question::firstOrCreate(
                ['title' => $title],
                [
                    'user_id' => $authors->random()->id,
                    'subject_id' => $subjects->random()->id,
                    'body' => $body,
                ]
            );
            $question->tags()->sync($tags->random(2)->pluck('id')->all());

            if ($question->wasRecentlyCreated) {
                $answerCount = random_int(0, 2);
                for ($i = 0; $i < $answerCount; $i++) {
                    Answer::create([
                        'question_id' => $question->id,
                        'user_id' => $authors->random()->id,
                        'body' => $answerBodies[array_rand($answerBodies)],
                    ]);
                }
            }
        }
    }
}
