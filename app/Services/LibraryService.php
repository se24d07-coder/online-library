<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\ExtensionRequest;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\LibraryNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Номын сангийн бизнесийн дүрмүүд нэг дор (Controller-ууд нимгэн байна).
 * Алдааны үед RuntimeException шиднэ — мессеж нь хэрэглэгчид харагдана.
 */
class LibraryService
{
    public const WELCOME_BONUS = 50000;   // Баталгаажуулахад цэнэглэгдэх дүн
    public const RENT_FEE = 3500;         // Нэг номын түрээс
    public const FINE_PER_DAY = 4000;     // Хоцорсон өдөр бүрийн торгууль
    public const RESERVATION_HOURS = 24;  // Захиалгын хугацаа 1 өдөр
    public const RENTAL_DAYS = 7;         // Түрээсийн хугацаа 7 хоног
    public const EXTENSION_DAYS = 7;      // Сунгалт
    public const MAX_ACTIVE = 5;          // Нэг гишүүний идэвхтэй захиалга+түрээс

    /** Баталгаажуулсан гишүүнд 50,000₮ урамшуулал. */
    public function creditWelcomeBonus(User $user): void
    {
        $already = $user->transactions()->where('type', 'bonus')->exists();
        if (! $already) {
            $user->transactions()->create([
                'type' => 'bonus',
                'amount' => self::WELCOME_BONUS,
                'description' => 'Бүртгэл баталгаажуулсны урамшуулал',
            ]);
        }
    }

    /** 1 өдрийн дотор авагдаагүй захиалгуудыг цуцалж, номыг чөлөөлнө. */
    public function expireOverdueReservations(): int
    {
        $expired = Reservation::with('copy.book', 'user')
            ->where('status', Reservation::PENDING)
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $r) {
            DB::transaction(function () use ($r) {
                $r->update(['status' => Reservation::EXPIRED]);
                $r->copy->update(['status' => BookCopy::AVAILABLE]);
            });
            $r->user->notify(new LibraryNotice(
                "«{$r->copy->book->title}» номын {$r->code} захиалгын хугацаа дууссан тул цуцлагдлаа.",
                route('member.dashboard')
            ));
        }

        return $expired->count();
    }

    public function activeCount(User $member): int
    {
        $pending = $member->reservations()->where('status', Reservation::PENDING)->count();
        $renting = $member->rentals()->whereNull('returned_at')->count();

        return $pending + $renting;
    }

    /** Гишүүн ном захиалах. */
    public function reserve(User $member, Book $book): Reservation
    {
        $this->expireOverdueReservations();

        if (! $member->isMember() || ! $member->hasVerifiedEmail()) {
            throw new RuntimeException('Зөвхөн баталгаажсан гишүүн ном захиалах боломжтой.');
        }
        if ($member->balance() < self::RENT_FEE) {
            throw new RuntimeException('Дансны үлдэгдэл хүрэлцэхгүй байна (дор хаяж ' . number_format(self::RENT_FEE) . '₮).');
        }
        if ($this->activeCount($member) >= self::MAX_ACTIVE) {
            throw new RuntimeException('Нэг дор ' . self::MAX_ACTIVE . '-аас олон ном захиалах/түрээслэх боломжгүй.');
        }
        $hasSame = $member->reservations()
            ->where('status', Reservation::PENDING)
            ->whereHas('copy', fn ($c) => $c->where('book_id', $book->id))->exists()
            || $member->rentals()->whereNull('returned_at')
                ->whereHas('reservation.copy', fn ($c) => $c->where('book_id', $book->id))->exists();
        if ($hasSame) {
            throw new RuntimeException('Та энэ номыг аль хэдийн захиалсан эсвэл түрээсэлж байна.');
        }

        $reservation = DB::transaction(function () use ($member, $book) {
            // lockForUpdate — хоёр хүн нэг хувийг зэрэг захиалахаас сэргийлнэ (MySQL/PostgreSQL)
            $copy = BookCopy::where('book_id', $book->id)
                ->where('status', BookCopy::AVAILABLE)
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                throw new RuntimeException('Уучлаарай, энэ номын чөлөөтэй хувь одоогоор алга.');
            }

            $copy->update(['status' => BookCopy::RESERVED]);

            return Reservation::create([
                'code' => $this->newCode(),
                'user_id' => $member->id,
                'book_copy_id' => $copy->id,
                'status' => Reservation::PENDING,
                'expires_at' => now()->addHours(self::RESERVATION_HOURS),
            ]);
        });

        $this->notifyStaff(
            "Шинэ захиалга {$reservation->code}: «{$book->title}» — {$member->name}",
            route('staff.desk', ['q' => $reservation->code])
        );

        return $reservation;
    }

    /** Гишүүн өөрийн захиалгыг цуцлах. */
    public function cancel(Reservation $r): void
    {
        if ($r->status !== Reservation::PENDING) {
            throw new RuntimeException('Энэ захиалгыг цуцлах боломжгүй.');
        }
        DB::transaction(function () use ($r) {
            $r->update(['status' => Reservation::CANCELLED]);
            $r->copy->update(['status' => BookCopy::AVAILABLE]);
        });
    }

    /** Ажилтан номыг гишүүнд олгох (түрээс эхлэх, 3500₮ хасах). */
    public function issue(Reservation $r, User $staff): Rental
    {
        $this->expireOverdueReservations();
        $r->refresh();

        if ($r->status !== Reservation::PENDING) {
            throw new RuntimeException("{$r->code} захиалга идэвхгүй байна ({$r->statusLabel()}).");
        }
        if ($r->user->balance() < self::RENT_FEE) {
            throw new RuntimeException('Гишүүний дансны үлдэгдэл хүрэлцэхгүй. Эхлээд цэнэглэнэ үү.');
        }

        return DB::transaction(function () use ($r, $staff) {
            $rental = Rental::create([
                'reservation_id' => $r->id,
                'issued_by' => $staff->id,
                'issued_at' => now(),
                'due_at' => now()->addDays(self::RENTAL_DAYS),
            ]);
            $r->update(['status' => Reservation::COLLECTED]);
            $r->copy->update(['status' => BookCopy::RENTED]);
            Transaction::create([
                'user_id' => $r->user_id,
                'type' => 'rent_fee',
                'amount' => -self::RENT_FEE,
                'rental_id' => $rental->id,
                'created_by' => $staff->id,
                'description' => '«' . $r->copy->book->title . '» түрээс',
            ]);

            return $rental;
        });
    }

    /** Ажилтан ном буцаан авах — хоцорсон бол өдөрт 4000₮ торгууль. */
    public function receive(Rental $rental, User $staff): int
    {
        if (! $rental->isActive()) {
            throw new RuntimeException('Энэ ном аль хэдийн буцаагдсан.');
        }

        $now = now();
        $fine = $rental->lateDays($now) * self::FINE_PER_DAY;

        DB::transaction(function () use ($rental, $staff, $now, $fine) {
            $rental->update([
                'returned_at' => $now,
                'received_by' => $staff->id,
                'fine_amount' => $fine,
            ]);
            $rental->reservation->copy->update(['status' => BookCopy::AVAILABLE]);

            if ($fine > 0) {
                Transaction::create([
                    'user_id' => $rental->reservation->user_id,
                    'type' => 'fine',
                    'amount' => -$fine,
                    'rental_id' => $rental->id,
                    'created_by' => $staff->id,
                    'description' => $rental->lateDays($now) . ' өдөр хоцорсон',
                ]);
            }
            // Шийдэгдээгүй сунгалтын хүсэлт байвал хаана
            $rental->extensionRequest()->where('status', ExtensionRequest::PENDING)->update([
                'status' => ExtensionRequest::REJECTED,
                'decided_by' => $staff->id,
                'decided_at' => $now,
                'note' => 'Ном буцаагдсан',
            ]);
        });

        return $fine;
    }

    /** Гишүүн сунгалтын хүсэлт илгээх (түрээс бүрт 1 удаа). */
    public function requestExtension(Rental $rental, User $member): ExtensionRequest
    {
        if ($rental->reservation->user_id !== $member->id) {
            throw new RuntimeException('Энэ түрээс таных биш байна.');
        }
        if (! $rental->isActive()) {
            throw new RuntimeException('Буцаагдсан номын хугацааг сунгах боломжгүй.');
        }
        if ($rental->isOverdue()) {
            throw new RuntimeException('Хугацаа хэтэрсэн түрээсийг сунгах боломжгүй.');
        }
        if ($rental->extensionRequest()->exists()) {
            throw new RuntimeException('Сунгалтын хүсэлтийг зөвхөн 1 удаа илгээнэ.');
        }

        $req = $rental->extensionRequest()->create(['status' => ExtensionRequest::PENDING]);

        $title = $rental->reservation->copy->book->title;
        $this->notifyStaff(
            "Сунгалтын хүсэлт: «{$title}» — {$member->name}",
            route('staff.extensions')
        );

        return $req;
    }

    /** Ажилтан сунгалтын хүсэлтийг шийдвэрлэх. */
    public function decideExtension(ExtensionRequest $req, User $staff, bool $approve, ?string $note = null): void
    {
        if ($req->status !== ExtensionRequest::PENDING) {
            throw new RuntimeException('Энэ хүсэлт аль хэдийн шийдэгдсэн.');
        }

        DB::transaction(function () use ($req, $staff, $approve, $note) {
            $req->update([
                'status' => $approve ? ExtensionRequest::APPROVED : ExtensionRequest::REJECTED,
                'decided_by' => $staff->id,
                'decided_at' => now(),
                'note' => $note,
            ]);
            if ($approve) {
                $req->rental->update(['due_at' => $req->rental->due_at->copy()->addDays(self::EXTENSION_DAYS)]);
            }
        });

        $rental = $req->rental->fresh('reservation.copy.book', 'reservation.user');
        $title = $rental->reservation->copy->book->title;
        $msg = $approve
            ? "«{$title}» номын хугацаа сунгагдлаа. Шинэ хугацаа: " . $rental->due_at->format('Y-m-d H:i')
            : "«{$title}» номын сунгалтын хүсэлтээс татгалзлаа." . ($note ? " Тайлбар: {$note}" : '');

        // Вэб мэдэгдэл + Gmail-ээр имэйл. Имэйл явахгүй байсан ч шийдвэр хадгалагдана.
        $member = $rental->reservation->user;
        $member->notify(new LibraryNotice($msg, route('member.dashboard')));
        try {
            $member->notify(new LibraryNotice($msg, route('member.dashboard'), mail: true, database: false));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Ажилтан гишүүний дансыг цэнэглэх. */
    public function deposit(User $member, int $amount, User $staff): void
    {
        $member->transactions()->create([
            'type' => 'deposit',
            'amount' => $amount,
            'created_by' => $staff->id,
            'description' => 'Номын санд бэлнээр цэнэглэсэн',
        ]);
        $member->notify(new LibraryNotice('Таны данс ' . number_format($amount) . '₮-өөр цэнэглэгдлээ.', route('member.dashboard')));
    }

    private function notifyStaff(string $message, string $url): void
    {
        $staff = User::whereIn('role', [User::STAFF, User::MANAGER])->get();
        Notification::send($staff, new LibraryNotice($message, $url));
    }

    private function newCode(): string
    {
        do {
            $code = 'R' . strtoupper(Str::random(5));
            $code = strtr($code, ['0' => '7', 'O' => 'P', 'I' => 'J', 'L' => 'K', '1' => '8']); // андуурагдах тэмдэгтгүй
        } while (Reservation::where('code', $code)->exists());

        return $code;
    }
}
