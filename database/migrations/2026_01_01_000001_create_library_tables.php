<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Номын сангийн үндсэн хүснэгтүүд (3NF хүртэл хэвшүүлсэн).
 *
 *  member_profiles   — зөвхөн гишүүнд хамаарах мэдээлэл (users-тэй 1:1)
 *  categories        — номын ангилал
 *  authors           — зохиогч
 *  books             — номын мэдээлэл (ISBN давтагдахгүй)
 *  author_book       — ном ↔ зохиогч (олон-олон холбоо)
 *  book_copies       — хэвлэмэл номын хувь бүр (нэг номонд олон хувь)
 *  reservations      — 1 өдрийн захиалга
 *  rentals           — 7 хоногийн түрээс
 *  extension_requests— хугацаа сунгах хүсэлт (түрээс бүрт 1 удаа)
 *  transactions      — виртуал дансны гүйлгээ (үлдэгдэл = SUM(amount))
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('last_name');                  // Овог
            $table->string('register_no', 10)->unique();  // РД
            $table->string('phone', 8)->unique();         // Утас
            $table->string('address');                    // Гэрийн хаяг
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 13)->unique();
            $table->string('title')->index();
            $table->text('description');                  // Агуулга
            $table->string('publisher')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('author_book', function (Blueprint $table) {
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->primary(['author_id', 'book_id']);
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('barcode', 20)->unique();
            $table->enum('status', ['available', 'reserved', 'rented', 'lost'])->default('available');
            $table->timestamps();
            $table->index(['book_id', 'status']);
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();          // Захиалгын дугаар
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'collected', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users');
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable()->index();
            $table->unsignedInteger('fine_amount')->default(0);
            $table->timestamps();
        });

        Schema::create('extension_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->unique()->constrained()->cascadeOnDelete(); // 1 удаа
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['bonus', 'deposit', 'rent_fee', 'fine']);
            $table->integer('amount');                    // + орлого, - зарлага
            $table->foreignId('rental_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'transactions', 'extension_requests', 'rentals', 'reservations',
                  'book_copies', 'author_book', 'books', 'authors', 'categories', 'member_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
