<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $guarded = [];
    public function questions() { return $this->hasMany(Question::class); }

    public function getCategoryAttribute(): string
    {
        $code = $this->code;

        // I. Giáo dục đại cương
        if (str_starts_with($code, 'GE') || in_array($code, [
            'IN4530', 'IN4500', 'IN4528', 'IN4008', 'IN4168', 'IN4163N', 'IN4164', 'IN4174N'
        ])) {
            return 'Giáo dục đại cương';
        }

        // II. Cơ sở ngành
        if (in_array($code, [
            'IN4017', 'IN4012N', 'IN4219', 'IN4009N', 'IN4019N', 'IN4307', 'IN4002',
            'IN4121', 'IN4005N', 'IN4126N', 'IN4128P', 'IN4040', 'IN4227'
        ])) {
            return 'Kiến thức cơ sở ngành';
        }

        // V. Khóa luận & Thực tập
        if (in_array($code, ['IN4491', 'IN4408', 'IN4299N', 'IN4206', 'IN4205', 'IN4525', 'IN4526'])) {
            return 'Khóa luận & Thực hành nghề nghiệp';
        }

        // IV. Chuyên sâu Mạng & An ninh
        if (in_array($code, [
            'IN4521', 'IN4531', 'IN4105', 'IN4516', 'IN4208', 'IN4505', 'IN4142P',
            'IN4151', 'IN4228N', 'IN4504', 'IN4532', 'IN4518', 'IN4503', 'IN4520',
            'IN4170', 'IN4517', 'IN4519', 'IN4493'
        ])) {
            return 'Chuyên ngành Mạng máy tính & An ninh';
        }

        // III. Chuyên ngành CNTT
        return 'Chuyên ngành Công nghệ thông tin';
    }

    public static function groupedByCategory()
    {
        return self::all()->sortBy('code')->groupBy('category');
    }
}
