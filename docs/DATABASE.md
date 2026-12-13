# Өгөгдлийн сангийн зохион байгуулалт

## ER диаграм

```mermaid
erDiagram
    users ||--o| member_profiles : "1:1"
    users ||--o{ reservations : "захиална"
    users ||--o{ transactions : "данс"
    categories ||--o{ books : ""
    books ||--o{ author_book : ""
    authors ||--o{ author_book : ""
    books ||--o{ book_copies : "хувь"
    book_copies ||--o{ reservations : ""
    reservations ||--o| rentals : "олгосон бол"
    rentals ||--o| extension_requests : "1 удаа"
    rentals ||--o{ transactions : "төлбөр/торгууль"

    users { bigint id PK; string name; string email UK; enum role; timestamp email_verified_at; string password }
    member_profiles { bigint id PK; bigint user_id FK,UK; string last_name; string register_no UK; string phone UK; string address }
    categories { bigint id PK; string name UK }
    authors { bigint id PK; string name UK }
    books { bigint id PK; string isbn UK; string title; text description; string publisher; smallint published_year; bigint category_id FK }
    author_book { bigint author_id PK,FK; bigint book_id PK,FK }
    book_copies { bigint id PK; bigint book_id FK; string barcode UK; enum status }
    reservations { bigint id PK; string code UK; bigint user_id FK; bigint book_copy_id FK; enum status; timestamp expires_at }
    rentals { bigint id PK; bigint reservation_id FK,UK; bigint issued_by FK; bigint received_by FK; timestamp issued_at; timestamp due_at; timestamp returned_at; int fine_amount }
    extension_requests { bigint id PK; bigint rental_id FK,UK; enum status; bigint decided_by FK; timestamp decided_at; string note }
    transactions { bigint id PK; bigint user_id FK; enum type; int amount; bigint rental_id FK; bigint created_by FK; string description }
```

Laravel-ийн стандарт хүснэгтүүд болох `sessions`, `cache`, `jobs`, `notifications`, `password_reset_tokens` нэмэлтээр бий.

## Хэвшүүлэлт (Normalization)

**1NF.** Багана бүр атомар утгатай. Нэг номын олон зохиогчийг нэг баганад таслалаар хадгалахгүй. Тэдгээрийг `author_book` холбох хүснэгтээр олон-олон холбоонд гаргасан.

**2NF.** Нийлмэл түлхүүртэй цорын ганц хүснэгт `author_book` бөгөөд түлхүүрээс гадна өөр багана агуулаагүй. Иймд хэсэгчилсэн хамаарал үүсэхгүй.

**3NF.** Транзитив хамаарлыг тусад нь гаргасан:
- Ангиллын нэрийг `books` дотор давтахгүй. `categories` хүснэгт рүү FK-аар холбоно.
- Зөвхөн гишүүнд хамаатай РД, утас, хаяг `member_profiles`-д байна. Ингэснээр ажилтны мөрөнд NULL багана үүсэхгүй.
- `rentals` хүснэгт гишүүн болон номын хувийг давтаж хадгалахгүй. Эдгээрийг `reservation_id`-аар дамжин олно (reservation → user, book_copy).
- **Дансны үлдэгдлийг багана болгон хадгалдаггүй.** Үлдэгдэл = `SUM(transactions.amount)`. Ингэснээр үлдэгдэл ба гүйлгээ хоорондоо зөрөх боломжгүй, бүх өөрчлөлтийн түүх үлдэнэ.

**Ухамсартай denormalization:** `book_copies.status` баганыг reservations/rentals хүснэгтээс тооцоолж гаргах боломжтой. Гэхдээ "чөлөөтэй хувь" хайлт хурдан байх, `lockForUpdate`-ээр зэрэг захиалгаас хамгаалах зорилгоор хадгалсан. Төлөв бүр `DB::transaction` дотор өөрчлөгддөг тул зөрөхгүй.

## Бүрэн бүтэн байдлын хязгаарлалт

- `UNIQUE`: email, РД, утас, ISBN, barcode, захиалгын код, `rentals.reservation_id` (нэг захиалга нэг л удаа олгогдоно), `extension_requests.rental_id` (сунгалт 1 удаа).
- `FOREIGN KEY` + `restrictOnDelete`: түүхтэй номыг устгах боломжгүй.
- `INDEX`: `(book_id, status)`, `(status, expires_at)`, `(user_id, created_at)`, `books.title`. Хайлт болон хугацаа шалгах асуулгыг хурдасгана.
