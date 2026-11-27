<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\StoreMessageRequest;
use App\Models\Konsultasi;
use App\Services\CounselingService;
use App\Services\InboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pesan chat konsultasi: kotak masuk, kirim pesan, dan ambil pesan baru.
 */
class MessageController extends Controller
{
    /** Tab "Pesan": daftar percakapan. */
    public function index(Request $request, InboxService $inbox): View
    {
        return view('messages.index', ['threads' => $inbox->threadsFor($request->user())]);
    }

    /** Mengirim pesan chat. */
    public function store(StoreMessageRequest $request, Konsultasi $consultation, CounselingService $service): RedirectResponse
    {
        Gate::authorize('view', $consultation);

        $service->sendMessage($request->user(), $consultation, $request->validated('isi_pesan'));

        return redirect()->to(route('consultations.show', $consultation).'#bawah');
    }

    /** JSON: pesan baru setelah id tertentu, untuk pembaruan percakapan otomatis. */
    public function poll(Request $request, Konsultasi $consultation, CounselingService $service): JsonResponse
    {
        Gate::authorize('view', $consultation);

        $user = $request->user();
        $mine = $service->senderOf($user);
        $messages = $service->messagesAfter($consultation, (int) $request->query('after', 0));

        $service->markAsRead($user, $consultation);

        return response()->json([
            'closed' => $consultation->fresh()->isClosed(),
            'messages' => $messages->map(fn ($m) => [
                'id' => $m->id_pesan,
                'mine' => $m->pengirim === $mine,
                'text' => $m->isi_pesan,
                'time' => $m->waktu_kirim?->format('H.i'),
            ])->values(),
        ]);
    }
}
