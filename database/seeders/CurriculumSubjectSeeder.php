<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class CurriculumSubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            // I. Giáo dục quốc phòng
            ['GE4165', 'Đường lối quốc phòng và an ninh của Đảng Cộng sản Việt Nam'],
            ['GE4150', 'Công tác quốc phòng, an ninh'],
            ['GE4166', 'Quân sự chung'],
            ['GE4167', 'Kỹ thuật chiến đấu bộ binh và chiến thuật'],

            // II. Giáo dục thể chất
            ['GE4306', 'Giáo dục thể chất 1'],
            ['GE4334', 'Giáo dục thể chất 2 (Bơi lội)'],
            ['GE4335', 'Bóng đá'],
            ['GE4336', 'Bóng chuyền'],
            ['GE4337', 'Cầu lông'],
            ['GE4338', 'Võ thuật Vovinam'],
            ['GE4339', 'Võ thuật Karatedo'],
            ['GE4340', 'Cờ vua'],
            ['GE4341', 'Bóng bàn'],
            ['GE4342', 'Bóng ném'],
            ['GE4343', 'Bóng rổ'],
            ['GE4344', 'Tennis (Quần vợt)'],
            ['GE4345', 'Đá cầu'],

            // III. Đại cương chung bắt buộc
            ['IN4530', 'Nhập môn ngành Công nghệ thông tin'],
            ['IN4500', 'Nhập môn ngành Khoa học máy tính'],
            ['GE4091', 'Triết học Mác - Lênin'],
            ['GE4092', 'Kinh tế chính trị Mác - Lênin'],
            ['GE4039', 'Pháp luật Việt Nam đại cương'],
            ['GE4056', 'Tư tưởng Hồ Chí Minh'],
            ['GE4093', 'Chủ nghĩa xã hội khoa học'],
            ['GE4094', 'Lịch sử Đảng Cộng sản Việt Nam'],

            // III. Đại cương chung tự chọn
            ['IN4528', 'Văn bản và lưu trữ học đại cương'],
            ['IN4008', 'Kế toán đại cương'],
            ['IN4168', 'Chuyên đề Luật CNTT, An ninh mạng, Sở hữu trí tuệ'],
            ['IN4163N', 'Khởi nghiệp'],
            ['IN4164', 'Kỹ năng tìm kiếm việc làm'],
            ['IN4174N', 'Hệ thống thông tin địa lý (GIS)'],

            // B.I. Kiến thức cơ sở ngành
            ['IN4017', 'Toán rời rạc'],
            ['IN4012N', 'Lập trình căn bản'],
            ['IN4219', 'Xác suất thống kê cho tin học'],
            ['IN4009N', 'Kiến trúc máy tính và hợp ngữ'],
            ['IN4019N', 'Lý thuyết đồ thị'],
            ['IN4307', 'Đại số tuyến tính'],
            ['IN4002', 'Cấu trúc dữ liệu và Giải thuật'],
            ['IN4121', 'Lập trình hướng đối tượng'],
            ['IN4005N', 'Hệ điều hành'],
            ['IN4126N', 'Lý thuyết thông tin'],
            ['IN4128P', 'Ngôn ngữ lập trình JAVA'],
            ['IN4040', 'Phương pháp nghiên cứu khoa học'],
            ['IN4227', 'Nhập môn Mạng máy tính'],

            // B.II. Kiến thức chuyên ngành & Chuyên sâu
            ['IN4303', 'Lắp ráp và cài đặt máy tính'],
            ['IN4107', 'Cơ sở dữ liệu'],
            ['IN4229', 'Phân tích và thiết kế hệ thống thông tin'],
            ['IN4304', 'Lập trình Python và ứng dụng'],
            ['IN4305', 'Kỹ nghệ phần mềm'],
            ['IN4150N', 'Nhập môn trí tuệ nhân tạo'],
            ['IN4146', 'Thiết kế và cài đặt mạng máy tính'],
            ['IN4119N', 'Lập trình .NET (C#)'],
            ['IN4527', 'Niên luận công nghệ thông tin'],
            ['IN4521', 'Mạng không dây và di động'],
            ['IN4309N', 'Lập trình Web ASPX'],
            ['IN4167', 'Lập trình mạng'],
            ['IN4531', 'Niên luận mạng máy tính và an ninh'],
            ['IN4506', 'Thiết kế đồ họa'],
            ['IN4014', 'Phương pháp tính'],
            ['IN4524', 'Cơ sở dữ liệu thời gian'],
            ['IN4102N', 'Bảo trì hệ thống máy tính'],
            ['IN4300', 'Ngoại ngữ chuyên ngành'],
            ['IN4101', 'Bảo mật thông tin'],
            ['IN4105', 'Hệ quản trị CSDL SQL Server'],
            ['IN4130', 'Nguyên lý ngôn ngữ lập trình'],
            ['IN4147', 'Thiết kế và tích hợp giao diện'],
            ['IN4152N', 'Xử lý ảnh'],
            ['IN4516', 'Hệ quản trị CSDL Oracle'],
            ['IN4211', 'Phát triển phần mềm hướng đối tượng'],
            ['IN4523', 'Cơ sở dữ liệu phân tán'],
            ['IN4201P', 'Khai phá dữ liệu'],
            ['IN4308', 'IoT và ứng dụng'],
            ['IN4208', 'Tính toán song song'],
            ['IN4505', 'Hệ quản trị CSDL My SQL và PostgreSQL'],
            ['IN4142P', 'Quản trị hệ thống mạng Windows'],
            ['IN4151', 'Xây dựng ứng dụng phân tán'],
            ['IN4209', 'Truyền thông đa phương tiện'],
            ['IN4228N', 'BlockChain và ứng dụng'],
            ['IN4514N', 'Lập trình Web MVC'],
            ['IN4171N', 'Thị giác máy tính'],
            ['IN4203', 'Lập trình cho thiết bị di động'],
            ['IN4502N', 'Lập Trình Web PHP'],
            ['IN4175N', 'Máy học ứng dụng'],
            ['IN4504', 'An ninh mạng'],
            ['IN4532', 'Bảo trì hệ thống máy tính và mạng'],
            ['IN4518', 'Bảo mật Website'],
            ['IN4503', 'Quản trị hệ thống mạng Linux'],
            ['IN4520', 'Giải quyết sự cố mạng'],
            ['IN4170', 'Mô phỏng và đánh giá hiệu năng mạng'],
            ['IN4517', 'Kỹ thuật phát hiện tấn công mạng'],
            ['IN4519', 'Tường lửa'],

            // B.III. Khối kiến thức thực hành nghề nghiệp
            ['IN4421', 'Thực tế ngành CNTT'],
            ['IN4491', 'Thực tập cơ sở'],
            ['IN4493', 'Thực tế ngành Mạng máy tính và an ninh'],
            ['IN4408', 'Thực tập tốt nghiệp'],

            // B.IV. Khóa luận tốt nghiệp/Học phần thay thế
            ['IN4299N', 'Khóa luận tốt nghiệp'],
            ['IN4206', 'Thương mại điện tử'],
            ['IN4205', 'Phát triển phần mềm mã nguồn mở'],
            ['IN4525', 'Định tuyến mạng'],
            ['IN4526', 'Điện toán đám mây'],
        ];

        foreach ($subjects as [$code, $name]) {
            Subject::updateOrCreate(
                ['code' => $code],
                ['name' => $name]
            );
        }
    }
}
