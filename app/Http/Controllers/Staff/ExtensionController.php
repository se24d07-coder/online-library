<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ExtensionRequest;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use RuntimeException;

class ExtensionController extends Controller
{
    public function index()
    {
        $pending = ExtensionRequest::with('rental.reservation.copy.book', 'rental.reservation.user.profile')
            ->where('status', ExtensionRequest::PENDING)->oldest()->get();

        $decided = ExtensionRequest::with('rental.reservation.copy.book', 'rental.reservation.user', 'decider')
            ->where('status', '!=', ExtensionRequest::PENDING)->latest('decided_at')->limit(15)->get();

        return view('staff.extensions', compact('pending', 'decided'));
    }

    public function decide(Request $request, ExtensionRequest $extension, LibraryService $library)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'decision.*' => 'Шийдвэр буруу байна (зөвшөөрөх эсвэл татгалзах).',
            'note.max' => 'Тайлбар 255 тэмдэгтээс ихгүй байна.',
        ]);

        try {
            $library->decideExtension($extension, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Шийдвэр хадгалагдаж, гишүүнд мэдэгдэл илгээгдлээ.');
    }
}
