# Онлайн номын сан — Бие даалт 2 (Laravel 13, MVC)

## 1. Суулгах (Windows)

Шаардлага: **PHP 8.3+**, **Composer**, **Git**. XAMPP-ийн PHP 8.2 хангалтгүй.

```bat
git clone https://github.com/se24d07-coder/online-library.git
cd online-library
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

`php -v` нь 8.3-аас доош (жишээ нь XAMPP-ийн 8.2) байвал PHP 8.4-ийг суулгана: `winget install PHP.PHP.NTS.8.4`.
Шинэ PHP-ийн `php.ini`-д `curl, fileinfo, mbstring, openssl, pdo_sqlite, sqlite3, zip, intl` extension-уудыг асаасан байх ёстой.

Хөтөч дээр http://127.0.0.1:8000 хаягийг нээнэ.

Сонголтоор, захиалгын 1 өдрийн хугацааг минут тутам шалгуулах бол 2 дахь цонхонд `php artisan schedule:work` ажиллуулна.
Ажиллуулаагүй байсан ч хайлт, захиалга, олголтын үед автоматаар шалгагддаг.

Тест ажиллуулах: `php artisan test` (13 тест).

### Туршилтын хэрэглэгчид (нууц үг: `Password123`)

| Түвшин | Имэйл | Нэвтрэх хуудас |
|---|---|---|
| Менежер | manager@library.mn | /staff/login |
| Ажилтан | staff@library.mn | /staff/login |
| Гишүүн (50,000₮) | member@library.mn | /login |

## 2. Gmail-ээр имэйл илгээх

1. Google акаунт → Security → **2-Step Verification**-ийг асаана.
2. https://myaccount.google.com/apppasswords хаягаар орж **App password** (16 тэмдэгт) үүсгэнэ.
3. `.env` файлд дараахыг тохируулна:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=таны.хаяг@gmail.com
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"
MAIL_FROM_ADDRESS=таны.хаяг@gmail.com
MAIL_FROM_NAME="Онлайн номын сан"
APP_URL=http://127.0.0.1:8000
```

4. `php artisan config:clear`

Gmail тохируулаагүй үед (`MAIL_MAILER=log`) имэйл `storage/logs/laravel.log` файлд бичигдэнэ. Баталгаажуулах холбоосыг тэндээс хуулж болно.

## 3. Шаардлага бүрийн хэрэгжилт

| Шаардлага | Хаана / яаж |
|---|---|
| **Өгөгдлийн сан (normalization)** | 3NF, 11 хүснэгт, дэлгэрэнгүйг `docs/DATABASE.md`-д үзнэ үү |
| **MVC** | Model: `app/Models`, View: `resources/views` (Blade), Controller: `app/Http/Controllers`. Бизнесийн дүрэм `app/Services/LibraryService.php`-д байна |
| **Ялгаатай түвшний нэвтрэлт** | `/login` нь гишүүнд, `/staff/login` нь ажилтан/менежерт. `role` middleware (`app/Http/Middleware/EnsureRole.php`) |
| **Баталгаажуулалт** | Сервер талд `app/Http/Requests/*` (РД `УБ99112233`, утас 8 орон, ISBN гэх мэт), клиент талд HTML5 + Bootstrap `was-validated` |
| **Гүйцэтгэл** | AJAX хайлт (300мс debounce, өмнөх хүсэлтийг цуцлах). Хайлтын үр дүн ба ангиллыг **Cache**-д хадгалж, ном засахад хүчингүй болгоно. `withCount` ашиглан N+1 асуулгаас зайлсхийнэ, DB index-тэй |
| **Аюулгүй байдал** | CSRF token, Blade `{{ }}` (XSS), Eloquent binding (SQL injection), bcrypt нууц үг, нэвтрэлтийн throttle (1 минутад 5 оролдлого), session regenerate, signed URL, `$fillable` (mass assignment), open-redirect хамгаалалт, `lockForUpdate` |
| **Вэбээс мэйл** | Бүртгэл баталгаажуулах холбоос, сунгалтын шийдвэрийг Gmail SMTP-ээр илгээнэ |
| **Real-time мэдэгдэл** | Шинэ захиалга, сунгалтын хүсэлт ирэхэд ажилтанд, шийдвэр гарахад гишүүнд мэдэгдэл очно. Хонх 5 сек тутам AJAX-аар шинэчлэгдэж toast гаргана (`public/js/app.js`, `NotificationController`) |

## 4. Хуудсууд (10)

1. Ном хайх (нүүр): нэр, агуулга, зохиогч, ISBN-ээр, AJAX
2. Номын дэлгэрэнгүй, захиалах
3. Гишүүнээр бүртгүүлэх
4. Нэвтрэх: гишүүн / ажилтан гэсэн 2 таб
5. Имэйл баталгаажуулах
6. Гишүүний самбар: данс, захиалга, түрээс, сунгалт, түүх, гүйлгээ
7. Ажилтны ширээ: захиалгын дугаар/утсаар хайх, олгох, буцаан авах, цэнэглэх
8. Сунгалтын хүсэлтүүд: зөвшөөрөх/татгалзах
9. Менежер: номын жагсаалт
10. Менежер: ном нэмэх/засах, хувь, ангилал

## 5. Бизнесийн дүрэм

- Баталгаажуулахад данс **+50,000₮** болно.
- Захиалга **1 өдөр** хүчинтэй. Хугацаандаа авахгүй бол автоматаар цуцлагдаж, ном өөр хүнд нээгдэнэ.
- Ажилтан номыг олгоход **−3,500₮** хасагдаж, түрээсийн хугацаа **7 хоног** болно.
- Хоцорсон хуанлийн өдөр бүрд **−4,000₮** торгууль ногдоно.
- Сунгалтын хүсэлтийг түрээс бүрт **1 удаа** гаргана. Ажилтан шийдвэрлэж, зөвшөөрвөл +7 хоног сунгана. Шийдвэрийн төлөв гишүүнд харагдана.
- Тогтмол утгуудыг `LibraryService`-ийн эхэнд тодорхойлсон.
