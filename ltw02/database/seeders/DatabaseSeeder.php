<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Linh', 'Nam', 'An', 'Quản trị viên'] as $i => $name) {
            $email = ['linh', 'nam', 'an', 'admin'][$i].'@example.test';
            DB::table('users')->updateOrInsert(['email' => $email], [
                'name' => $name, 'password' => Hash::make(config('market.demo_password')), 'admin' => $i === 3,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['Hòa Khánh', 'Liên Chiểu', 'Thanh Khê'] as $name) {
            DB::table('areas')->insertOrIgnore(['name' => $name]);
        }
        $areas = DB::table('areas')->pluck('id')->values();
        $members = DB::table('users')->whereIn('email', ['linh@example.test', 'nam@example.test', 'an@example.test'])
            ->orderBy('id')->pluck('id')->values();
        $catalog = [
            'Giáo trình' => [
                ['Giáo trình Lập trình web', 65000, 'Có vài trang được đánh dấu bằng bút chì.'],
                ['Sách Cấu trúc dữ liệu', 80000, 'Bìa mềm, có bài tập cuối chương.'],
                ['Giáo trình Toán rời rạc', 55000, 'Giữ đủ trang, gáy sách còn chắc.'],
                ['Sách Cơ sở dữ liệu', 70000, 'Có ghi chú ở phần truy vấn SQL.'],
                ['Tập bài tập tiếng Anh B1', 45000, 'Một vài bài đầu đã điền bằng bút chì.'],
                ['Giáo trình Xác suất thống kê', 60000, 'Có phần công thức tóm tắt cuối sách.'],
                ['Sách Nhập môn mạng máy tính', 75000, 'Có hình minh họa các mô hình mạng.'],
                ['Tập đề ôn học kỳ', 0, 'Tặng bộ đề in để ôn cùng nhóm.'],
            ],
            'Điện tử' => [
                ['Tai nghe Bluetooth', 180000, 'Còn hộp sạc, có thể thử tại chỗ.'],
                ['Chuột không dây', 90000, 'Kèm đầu thu USB và pin.'],
                ['Bàn phím USB', 120000, 'Đã vệ sinh, đủ các phím.'],
                ['Cáp HDMI 2 mét', 40000, 'Có thể thử với màn hình tại điểm hẹn.'],
                ['Đế tản nhiệt laptop', 130000, 'Hai quạt còn chạy, dùng cổng USB.'],
                ['Loa vi tính mini', 150000, 'Kèm dây nguồn, có núm chỉnh âm lượng.'],
                ['Túi chống sốc laptop 14 inch', 60000, 'Lớp lót sạch, khóa kéo còn tốt.'],
                ['Hub USB bốn cổng', 85000, 'Dùng để kết nối chuột và bàn phím.'],
            ],
            'Xe đạp' => [
                ['Xe đạp đi học 26 inch', 550000, 'Phanh và lốp còn dùng tốt, xem xe tại chỗ.'],
                ['Xe đạp mini có giỏ', 480000, 'Có giỏ trước và chân chống.'],
                ['Khóa dây xe đạp', 45000, 'Kèm hai chìa khóa.'],
                ['Đèn sau xe đạp', 50000, 'Có ba chế độ sáng, kèm dây gắn.'],
                ['Bơm tay xe đạp', 65000, 'Hợp van thông dụng, có giá gắn khung.'],
                ['Mũ bảo hiểm xe đạp', 80000, 'Dây chỉnh cỡ, có vài vết xước nhẹ.'],
                ['Giỏ đựng đồ gắn xe', 70000, 'Giỏ kim loại, còn bộ gá.'],
            ],
            'Đồ phòng trọ' => [
                ['Đèn bàn học', 0, 'Tặng vì chuyển trọ, đèn vẫn dùng tốt.'],
                ['Kệ sách ba tầng', 160000, 'Kệ nhẹ, có thể tháo khi vận chuyển.'],
                ['Quạt bàn nhỏ', 140000, 'Ba mức gió, đã lau lồng quạt.'],
                ['Bàn học gấp gọn', 100000, 'Chân gập chắc, phù hợp phòng nhỏ.'],
                ['Nồi cơm điện 1 lít', 220000, 'Kèm xửng hấp, thử nấu tại chỗ.'],
                ['Hộp nhựa đựng tài liệu', 35000, 'Có nắp, đựng vừa giấy A4.'],
                ['Giá treo quần áo', 95000, 'Khung rời, dễ mang bằng xe máy.'],
            ],
        ];
        $index = 0;
        foreach ($catalog as $category => $items) {
            DB::table('categories')->insertOrIgnore(['name' => $category]);
            $categoryId = DB::table('categories')->where('name', $category)->value('id');
            foreach ($items as [$title, $price, $description]) {
                DB::table('listings')->updateOrInsert(['title' => $title], [
                    'search_title' => Str::lower(Str::ascii($title, 'vi')), 'price' => $price,
                    'description' => $description, 'category_id' => $categoryId, 'area_id' => $areas[$index % 3],
                    'user_id' => $members[$index % 3], 'condition' => $index % 2 ? 'Như mới' : 'Đã dùng',
                    'status' => 'live', 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $index++;
            }
        }
    }
}
