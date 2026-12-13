<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\User;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Ажилтны ширээ: захиалгын дугаар эсвэл утасны дугаараар хайж
 * ном олгох, буцаан авах, данс цэнэглэх.
 */
class DeskController extends Controller
{
    public function __construct(private LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $this->library->expireOverdueReservations();
        $q = trim((string) $request->query('q', ''));

        $overdue = Rental::with('reservation.copy.book', 'reservation.user.profile')
            ->whereNull('returned_at')->where('due_at', '<', now())->orderBy('due_at')->get();

        $todayPending = Reservation::with('copy.book', 'user.profile')
            ->where('status', Reservation::PENDING)->orderBy('expires_at')->limit(20)->get();

        return view('staff.desk', [
            'q' => $q,
            'result' => $q !== '' ? $this->lookupData($q) : null,
            'overdue' => $overdue,
            'todayPending' => $todayPending,
        ]);
    }

    /** AJAX хайлт — хэсэгчилсэн HTML буцаана. */
    public function lookup(Request $request)
    {
        $request->validate(['q' => ['required', 'string', 'max:20']]);
        $this->library->expireOverdueReservations();

        return response()->json([
            'html' => view('staff._lookup', ['result' => $this->lookupData(trim($request->q)), 'q' => trim($request->q)])->render(),
        ]);
    }

    private function lookupData(string $q): ?array
    {
        if (preg_match('/^\d{8}$/', $q)) {
            $member = MemberProfile::where('phone', $q)->first()?->user;
        } else {
            $member = Reservation::where('code', mb_strtoupper($q))->first()?->user;
        }

        if (! $member) {
            return null;
        }

        $member->load('profile');

        return [
            'member' => $member,
            'balance' => $member->balance(),
            'pending' => $member->reservations()->with('copy.book')->where('status', Reservation::PENDING)->get(),
            'active' => $member->rentals()->with('reservation.copy.book', 'extensionRequest')->whereNull('returned_at')->get(),
        ];
    }

    public function issue(Request $request, Reservation $reservation)
    {
        try {
            $rental = $this->library->issue($reservation->load('copy.book', 'user'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.desk', ['q' => $reservation->code])->with('success',
            "Ном олгогдлоо. Буцаах хугацаа: {$rental->due_at->format('Y-m-d H:i')}. Данснаас " . number_format(LibraryService::RENT_FEE) . '₮ хасагдлаа.');
    }

    public function receive(Request $request, Rental $rental)
    {
        try {
            $fine = $this->library->receive($rental->load('reservation.copy', 'reservation.user'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $phone = $rental->reservation->user->profile?->phone;
        $msg = 'Ном буцаан авлаа.' . ($fine > 0 ? ' Хоцорсны торгууль: ' . number_format($fine) . '₮ данснаас хасагдлаа.' : '');

        return redirect()->route('staff.desk', array_filter(['q' => $phone]))->with($fine > 0 ? 'warning' : 'success', $msg);
    }

    public function deposit(Request $request, User $member)
    {
        abort_unless($member->isMember(), 404);
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:500', 'max:1000000'],
        ], [
            'amount.*' => 'Дүн 500₮ - 1,000,000₮ хооронд байна.',
        ]);

        $this->library->deposit($member, (int) $data['amount'], $request->user());

        return redirect()->route('staff.desk', ['q' => $member->profile?->phone])
            ->with('success', number_format($data['amount']) . '₮ цэнэглэлээ.');
    }
}
