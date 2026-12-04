<?php

namespace App\Http\Controllers;

use App\Enums\StatusRujukan;
use App\Http\Requests\Pembimbing\DeliverRujukanRequest;
use App\Models\Rujukan;
use App\Services\RujukanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Surat panggilan orang tua yang dititipkan Guru BK ke Pembimbing Siswa:
 * daftar surat masuk, unduh surat, konfirmasi diterima, dan tandai sudah diserahkan ke orang tua.
 */
/**
 * Mendefinisikan RujukanController beserta aturan dan perilakunya.
 */
class RujukanController extends Controller
{
    /** @var array<string, string> */
    public const FILTERS = [
        'aktif' => 'Perlu tindakan',
        'menunggu' => 'Menunggu diterima',
        'diterima' => 'Belum diserahkan',
        'diserahkan' => 'Sudah diserahkan',
        'semua' => 'Semua',
    ];

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly RujukanService $referrals) {}

    /** Daftar surat panggilan untuk Pembimbing Siswa yang sedang masuk. */
    public function index(Request $request): View
    {
        $mentorId = $request->user()->pembimbing->id_pembimbing;
        $filter = array_key_exists((string) $request->query('status'), self::FILTERS) ? (string) $request->query('status') : 'aktif';
        $mine = fn () => Rujukan::query()->untukPembimbing($mentorId);

        $referrals = $mine()
            ->with(['laporan.siswa', 'laporan.terlapor', 'laporan.guruBk', 'surat.siswa'])
            ->tap(fn (Builder $query) => match ($filter) {
                'aktif' => $query->belumDiserahkan(),
                'semua' => $query,
                default => $query->berstatus(StatusRujukan::from($filter)),
            })
            // Surat baru dulu, lalu yang sudah diterima, lalu yang sudah selesai; di tiap kelompok tanggal panggilan terdekat dulu.
            ->orderByRaw("CASE status_rujukan WHEN 'menunggu' THEN 0 WHEN 'diterima' THEN 1 ELSE 2 END")
            ->orderBy('tanggal_panggilan')
            ->orderBy('id_rujukan')
            ->paginate(10)
            ->withQueryString();

        $counts = $mine()->selectRaw('status_rujukan, COUNT(*) AS total')->groupBy('status_rujukan')->pluck('total', 'status_rujukan');

        return view('referrals.index', [
            'referrals' => $referrals,
            'filters' => self::FILTERS,
            'filter' => $filter,
            'counts' => [
                'aktif' => (int) $counts->get('menunggu', 0) + (int) $counts->get('diterima', 0),
                'menunggu' => (int) $counts->get('menunggu', 0),
                'diterima' => (int) $counts->get('diterima', 0),
                'diserahkan' => (int) $counts->get('diserahkan', 0),
                'semua' => (int) $counts->sum(),
            ],
        ]);
    }

    /** Mengunduh PDF surat panggilan untuk dicetak dan diserahkan ke orang tua. */
    public function letter(Rujukan $referral): Response
    {
        Gate::authorize('view', $referral);

        return SuratPanggilanController::download($referral->surat, $referral->laporan);
    }

    /** Pembimbing Siswa mengonfirmasi surat sudah diterima dari Guru BK. */
    public function receive(Rujukan $referral): RedirectResponse
    {
        Gate::authorize('update', $referral);

        if ($referral->status_rujukan !== StatusRujukan::Menunggu) {
            return back()->with('warning', 'Surat ini sudah dikonfirmasi diterima sebelumnya.');
        }

        $this->referrals->receive($referral);

        return redirect()->route('referrals.index')
            ->with('status', 'Surat '.$referral->surat?->nomor_surat.' ditandai sudah Anda terima. '
                .'Serahkan ke orang tua sebelum '.$referral->tanggal_panggilan->translatedFormat('j F Y').'.');
    }

    /** Pembimbing Siswa menandai surat sudah diserahkan ke orang tua/wali. */
    public function deliver(DeliverRujukanRequest $request, Rujukan $referral): RedirectResponse
    {
        if ($referral->status_rujukan !== StatusRujukan::Diterima) {
            return back()->with('warning', $referral->sudahDiserahkan()
                ? 'Surat ini sudah ditandai diserahkan ke orang tua.'
                : 'Konfirmasi dulu bahwa surat sudah Anda terima sebelum menyerahkannya ke orang tua.');
        }

        $this->referrals->deliver($referral, $request->validated('catatan_penyerahan'));

        return redirect()->route('referrals.index')
            ->with('status', 'Surat '.$referral->surat?->nomor_surat.' ditandai sudah diserahkan ke orang tua. Guru BK sudah diberi tahu.');
    }
}
