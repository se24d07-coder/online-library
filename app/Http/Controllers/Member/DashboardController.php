<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Rental;
use App\Models\Reservation;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use RuntimeException;

class DashboardController extends Controller
{
    public function __construct(private LibraryService $library)
    {
    }

    /** Гишүүний самбар: данс, захиалга, түрээс, түүх. */
    public function index(Request $request)
    {
        $user = $request->user()->load('profile');
        $this->library->expireOverdueReservations();

        $pending = $user->reservations()->with('copy.book')
            ->where('status', Reservation::PENDING)->latest()->get();

        $active = $user->rentals()->with('reservation.copy.book', 'extensionRequest')
            ->whereNull('returned_at')->orderBy('due_at')->get();

        $history = $user->reservations()->with('copy.book', 'rental')
            ->latest()->paginate(10, ['*'], 'history');

        $transactions = $user->transactions()->latest()->limit(10)->get();

        return view('member.dashboard', [
            'user' => $user,
            'balance' => $user->balance(),
            'pending' => $pending,
            'active' => $active,
            'history' => $history,
            'transactions' => $transactions,
        ]);
    }

    public function reserve(Request $request, Book $book)
    {
        try {
            $r = $this->library->reserve($request->user(), $book);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.dashboard')->with('success',
            "Захиалга амжилттай! Захиалгын дугаар: {$r->code}. {$r->expires_at->format('Y-m-d H:i')}-аас өмнө номын сангаас авна уу.");
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        abort_unless($reservation->user_id === $request->user()->id, 403);

        try {
            $this->library->cancel($reservation);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Захиалга цуцлагдлаа.');
    }

    public function extend(Request $request, Rental $rental)
    {
        try {
            $this->library->requestExtension($rental->load('reservation.copy.book'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Сунгалтын хүсэлт ажилтанд илгээгдлээ. Шийдвэрийг энд болон имэйлээр мэдэгдэнэ.');
    }
}
