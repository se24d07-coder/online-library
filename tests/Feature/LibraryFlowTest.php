<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\ExtensionRequest;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Ажиллуулах: php artisan test
 */
class LibraryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function member(): User
    {
        return User::where('email', 'member@library.mn')->first();
    }

    private function staff(): User
    {
        return User::where('email', 'staff@library.mn')->first();
    }

    public function test_guest_can_search_books_with_ajax(): void
    {
        $this->get('/')->assertOk()->assertSee('Clean Code');

        $this->getJson('/books/search?q=Orwell&field=author')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertSee('1984');

        $this->getJson('/books/search?q=9780132350884&field=isbn')->assertJsonPath('total', 1);
    }

    public function test_registration_sends_verification_and_verify_gives_50000(): void
    {
        $this->post('/register', [
            'last_name' => 'Бат', 'name' => 'Сараа', 'register_no' => 'УК01234567', 'phone' => '88112233',
            'email' => 'saraa@example.com', 'address' => 'Улаанбаатар, ХУД', 'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'saraa@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(0, $user->balance());
        Notification::assertSentTo($user, VerifyEmail::class);

        // Баталгаажаагүй гишүүн самбар руу орж чадахгүй
        $this->get('/member')->assertRedirect(route('verification.notice'));

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect(route('member.dashboard'));
        $this->get($url); // давтан дарахад дахин цэнэглэгдэхгүй

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame(50000, $user->fresh()->balance());
    }

    public function test_registration_validation(): void
    {
        $this->post('/register', [
            'last_name' => '123', 'name' => '', 'register_no' => 'AB123', 'phone' => '123',
            'email' => 'not-an-email', 'address' => 'x', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['last_name', 'name', 'register_no', 'phone', 'email', 'address', 'password']);
    }

    public function test_full_reserve_issue_return_flow_with_fine(): void
    {
        $member = $this->member();
        $book = Book::where('title', 'Clean Code')->first();

        $this->actingAs($member)->post(route('member.reserve', $book))->assertRedirect(route('member.dashboard'));
        $reservation = Reservation::first();
        $this->assertSame(Reservation::PENDING, $reservation->status);
        $this->assertSame(BookCopy::RESERVED, $reservation->copy->status);

        // Ажилтан захиалгын дугаараар хайна
        $this->actingAs($this->staff())->getJson(route('staff.lookup', ['q' => $reservation->code]))
            ->assertOk()->assertSee('Clean Code');

        $this->post(route('staff.issue', $reservation))->assertRedirect();
        $rental = Rental::first();
        $this->assertSame(50000 - 3500, $member->balance());
        $this->assertSame(BookCopy::RENTED, $rental->reservation->copy->status);
        $this->assertEquals(7, (int) round($rental->issued_at->diffInDays($rental->due_at, true)));

        // 9 хоногийн дараа буцаавал 2 өдөр хоцорно → 8000₮
        $this->travel(9)->days();
        $this->post(route('staff.receive', $rental))->assertRedirect();

        $rental->refresh();
        $this->assertNotNull($rental->returned_at);
        $this->assertSame(8000, $rental->fine_amount);
        $this->assertSame(50000 - 3500 - 8000, $member->balance());
        $this->assertSame(BookCopy::AVAILABLE, $rental->reservation->copy->fresh()->status);
    }

    public function test_reservation_expires_after_one_day(): void
    {
        $member = $this->member();
        $book = Book::where('title', '1984')->first();
        $this->actingAs($member)->post(route('member.reserve', $book));

        $this->travel(25)->hours();
        $this->artisan('library:expire-reservations')->assertSuccessful();

        $r = Reservation::first();
        $this->assertSame(Reservation::EXPIRED, $r->status);
        $this->assertSame(BookCopy::AVAILABLE, $r->copy->status);

        // Хугацаа дууссан захиалгыг олгох боломжгүй
        $this->actingAs($this->staff())->post(route('staff.issue', $r))->assertSessionHas('error');
    }

    public function test_extension_request_once_and_staff_decision_visible(): void
    {
        $member = $this->member();
        $book = Book::where('title', 'Sapiens')->first();
        $this->actingAs($member)->post(route('member.reserve', $book));
        $this->actingAs($this->staff())->post(route('staff.issue', Reservation::first()));
        $rental = Rental::first();
        $oldDue = $rental->due_at->copy();

        $this->actingAs($member)->post(route('member.extend', $rental))->assertSessionHas('success');
        $this->actingAs($member)->post(route('member.extend', $rental))->assertSessionHas('error'); // 2 дахь удаа болохгүй

        $req = ExtensionRequest::first();
        $this->actingAs($this->staff())->get(route('staff.extensions'))->assertOk()->assertSee('Sapiens');
        $this->post(route('staff.extensions.decide', $req), ['decision' => 'approve'])->assertSessionHas('success');

        $this->assertSame(ExtensionRequest::APPROVED, $req->fresh()->status);
        $this->assertTrue($rental->fresh()->due_at->equalTo($oldDue->addDays(7)));

        $this->actingAs($member)->get(route('member.dashboard'))->assertSee('Зөвшөөрсөн');
    }

    public function test_roles_are_separated(): void
    {
        $member = $this->member();
        $manager = User::where('email', 'manager@library.mn')->first();

        $this->actingAs($member)->get('/staff')->assertForbidden();
        $this->actingAs($member)->get('/manager/books')->assertForbidden();
        $this->actingAs($this->staff())->get('/manager/books')->assertForbidden();
        $this->actingAs($manager)->get('/manager/books')->assertOk();
        $this->actingAs($manager)->get('/staff')->assertOk();
    }

    public function test_staff_cannot_login_through_member_portal(): void
    {
        $this->post('/login', ['email' => 'staff@library.mn', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/staff/login', ['email' => 'staff@library.mn', 'password' => 'Password123'])
            ->assertRedirect(route('staff.desk'));
    }

    public function test_manager_can_create_book_and_search_cache_is_invalidated(): void
    {
        $manager = User::where('email', 'manager@library.mn')->first();
        $this->getJson('/books/search?q=Refactoring')->assertJsonPath('total', 0); // кэшлэгдэнэ

        $this->actingAs($manager)->post(route('manager.books.store'), [
            'title' => 'Refactoring', 'isbn' => '978-0134757599', 'description' => 'Кодын бүтцийг сайжруулах арга техник.',
            'authors' => 'Martin Fowler', 'category_id' => 1, 'add_copies' => 2,
        ])->assertRedirect(route('manager.books.index'));

        $this->assertSame(2, Book::where('isbn', '9780134757599')->first()->copies()->count());
        $this->getJson('/books/search?q=Refactoring')->assertJsonPath('total', 1);
    }

    public function test_notification_poll_returns_unread(): void
    {
        Notification::swap(new \Illuminate\Notifications\ChannelManager($this->app)); // жинхэнэ database мэдэгдэл
        $member = $this->member();
        $this->actingAs($member)->post(route('member.reserve', Book::first()));

        $this->actingAs($this->staff())->getJson(route('notifications.poll'))
            ->assertOk()->assertJsonPath('unread', 1);
    }

    public function test_xss_is_escaped_in_search(): void
    {
        $this->get('/?q=' . urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
