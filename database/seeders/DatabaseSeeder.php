<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\User;
use App\Services\LibraryService;
use Illuminate\Database\Seeder;

/**
 * Туршилтын өгөгдөл.
 *   Менежер:  manager@library.mn / Password123
 *   Ажилтан:  staff@library.mn   / Password123
 *   Гишүүн:   member@library.mn  / Password123  (баталгаажсан, 50,000₮)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Менежер', 'email' => 'manager@library.mn', 'password' => 'Password123', 'role' => User::MANAGER])
            ->forceFill(['email_verified_at' => now()])->save();
        User::create(['name' => 'Ажилтан', 'email' => 'staff@library.mn', 'password' => 'Password123', 'role' => User::STAFF])
            ->forceFill(['email_verified_at' => now()])->save();

        $member = User::create(['name' => 'Болд', 'email' => 'member@library.mn', 'password' => 'Password123', 'role' => User::MEMBER]);
        $member->forceFill(['email_verified_at' => now()])->save();
        $member->profile()->create([
            'last_name' => 'Дорж', 'register_no' => 'УБ99112233', 'phone' => '99112233',
            'address' => 'Улаанбаатар, СБД, 1-р хороо',
        ]);
        app(LibraryService::class)->creditWelcomeBonus($member);

        $books = [
            ['Уран зохиол', 'Тунгалаг Тамир', ['Ч.Лодойдамба'], '9789992900011', 'Тамир голын хөндийд өрнөх, хувьсгалын үеийн монгол ард түмний амьдралыг харуулсан роман.', 1962],
            ['Уран зохиол', 'Хөх судар', ['В.Инжинаш'], '9789992900028', 'Монголын түүхэн роман — Их Юан улсын үеийн түүхийг уран сайхны хэлбэрээр өгүүлнэ.', 1871],
            ['Түүх', 'Монголын нууц товчоо', ['Тодорхойгүй'], '9789992900035', 'Чингис хааны удмын түүх, Монгол улсын үүслийг өгүүлсэн XIII зууны дурсгал.', 1240],
            ['Уран зохиол', '1984', ['George Orwell'], '9780451524935', 'Тотолитар нийгэм, хяналт, үнэний тухай дистопи роман.', 1949],
            ['Уран зохиол', 'Алхимич', ['Paulo Coelho'], '9780062315007', 'Мөрөөдлөө дагаж аялах хоньчин хүүгийн тухай сургаалт роман.', 1988],
            ['Түүх', 'Sapiens', ['Yuval Noah Harari'], '9780062316097', 'Хүн төрөлхтний товч түүх — танин мэдэхүйн хувьсгалаас өнөөг хүртэл.', 2011],
            ['Програмчлал', 'Clean Code', ['Robert C. Martin'], '9780132350884', 'Цэвэр, уншигдахуйц код бичих зарчмууд, рефакторинг, нэршил, функцийн дизайн.', 2008],
            ['Програмчлал', 'The Pragmatic Programmer', ['David Thomas', 'Andrew Hunt'], '9780135957059', 'Програмистын ур чадвар, хандлага, практик зөвлөгөөнүүд.', 2019],
            ['Програмчлал', 'Introduction to Algorithms', ['Thomas H. Cormen', 'Charles E. Leiserson', 'Ronald L. Rivest', 'Clifford Stein'], '9780262033848', 'Алгоритм ба өгөгдлийн бүтцийн суурь сурах бичиг: эрэмбэлэлт, граф, динамик программчлал.', 2009],
        ];

        foreach ($books as $i => [$cat, $title, $authors, $isbn, $desc, $year]) {
            $book = Book::create([
                'title' => $title, 'isbn' => $isbn, 'description' => $desc, 'published_year' => $year,
                'category_id' => Category::firstOrCreate(['name' => $cat])->id,
            ]);
            $book->authors()->sync(collect($authors)->map(fn ($a) => Author::firstOrCreate(['name' => $a])->id));
            $copies = ($i % 3) + 1; // 1-3 хувь
            for ($c = 1; $c <= $copies; $c++) {
                $book->copies()->create(['barcode' => sprintf('B%05d-%02d', $book->id, $c), 'status' => BookCopy::AVAILABLE]);
            }
        }
    }
}
