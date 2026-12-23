<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\User;
use App\Services\MapsLinkService;
use App\Services\RiderBalanceService;
use App\Services\TariffCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public const AREAS = [
        'Banjarbaru',
        'Martapura',
        'Banjarmasin',
        'Sekitarnya (Gambut, Landasan Ulin, Kertak Hanyar, dll.)',
    ];

    public const LAYANAN = [
        'reguler' => ['nama' => 'Reguler', 'sub' => 'Maks. 2 jemput ke 1 tujuan, atau 1 jemput ke banyak tujuan'],
        'express' => ['nama' => 'Express', 'sub' => 'Prioritas, pola titik sama seperti Reguler'],
        'express_belanja' => ['nama' => 'Express Shopping', 'sub' => 'Prioritas, maks. 2 titik belanja ke 1 tujuan'],
        'shop' => ['nama' => 'Shopping', 'sub' => 'Maks. 2 titik belanja ke 1 tempat tujuan'],
    ];

    public const METODE_BAYAR = ['Tunai', 'QRIS', 'Transfer', 'Bayar di tujuan'];

    public const STATUS = [
        'baru' => 'Menunggu rider',
        'ditugaskan' => 'Ditugaskan ke rider',
        'jemput' => 'Rider menuju penjemputan',
        'diambil' => 'Barang dibawa rider',
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
    ];

    public function __construct(
        private readonly TariffCalculatorService $tariffService,
        private readonly RiderBalanceService $balanceService,
        private readonly MapsLinkService $mapsService
    ) {}

    private function hasAdminAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));

        return $user->role === 'admin' || in_array(strtolower((string) $user->email), $adminEmails, true);
    }

    private function hasStaffAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->hasAdminAccess($user) || $user->role === 'kasir';
    }

    private function cekBlokDokumenRider(Rider $rider): ?string
    {
        if (! method_exists($rider, 'evaluasiDokumen')) {
            return null;
        }

        $eval = $rider->evaluasiDokumen();
        if (! empty($eval['ditahan'])) {
            $rider->update(['online' => false]);
            $pesan = collect($eval['items'] ?? [])
                ->where('level', 'ditahan')
                ->pluck('pesan')
                ->implode(' ');

            return 'Akun rider ditahan sementara: '.($pesan ?: 'masa berlaku dokumen <= 7 hari atau sudah lewat.');
        }

        return null;
    }

    /**
     * Validasi pola multi-titik:
     * - Shopping (shop, express_belanja): maks. 2 titik jemput & 1 tujuan.
     * - Reguler (reguler, express): (maks. 2 jemput & 1 tujuan) ATAU (1 jemput & banyak tujuan).
     */
    private function validateMultiPointPattern(string $layanan, int $jemputCount, int $tujuanCount): ?string
    {
        $isShop = in_array($layanan, ['shop', 'express_belanja'], true);

        if ($isShop) {
            if ($jemputCount > 2) {
                return 'Layanan Shopping maksimal 2 titik belanja/pengambilan.';
            }
            if ($tujuanCount > 1) {
                return 'Layanan Shopping hanya bisa diantar ke 1 alamat tujuan.';
            }

            return null;
        }

        $validModeA = ($jemputCount <= 2 && $tujuanCount === 1);
        $validModeB = ($jemputCount === 1 && $tujuanCount >= 1);

        if (! ($validModeA || $validModeB)) {
            return 'Reguler hanya mendukung maks. 2 titik jemput ke 1 tujuan, atau 1 titik jemput ke banyak tujuan.';
        }

        return null;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            $role = 'pelanggan';
            $isAdmin = false;
        } else {
            $allowedRoles = ['seller', 'kasir', 'rider', 'admin'];
            $accountRole = in_array($user->role, $allowedRoles, true) ? $user->role : 'seller';
            $hasAdminAccess = $this->hasAdminAccess($user);

            $requestedRole = $request->query('role');
            if ($requestedRole && in_array($requestedRole, $allowedRoles, true)) {
                if ($requestedRole !== 'admin' || $hasAdminAccess) {
                    $request->session()->put('ku_role', $requestedRole);
                }
            }

            $role = $request->session()->get('ku_role', $accountRole);
            if (! in_array($role, $allowedRoles, true) || ($role === 'admin' && ! $hasAdminAccess)) {
                $role = $accountRole;
            }
            $request->session()->put('ku_role', $role);
            $isAdmin = $role === 'admin' && $hasAdminAccess;
        }

        $defaultTabs = [
            'pelanggan' => 'pesan',
            'seller' => 'pesan',
            'kasir' => 'baru',
            'rider' => 'order',
            'admin' => 'order',
        ];
        $tab = $request->query('tab', $defaultTabs[$role] ?? 'pesan');
        $filter = $request->query('filter', 'aktif');

        $kodeCari = '';
        if ($request->has('kode')) {
            $kodeCari = strtoupper(trim((string) $request->query('kode', '')));
            if ($kodeCari !== '') {
                $request->session()->put('ku_kode', $kodeCari);
            } else {
                $request->session()->forget('ku_kode');
            }
        } elseif ($tab === 'lacak') {
            $kodeCari = strtoupper(trim((string) $request->session()->get('ku_kode', '')));
        }

        $tarif = Setting::current();
        $riders = Rider::all()->keyBy('id');
        $setorans = Setoran::orderByDesc('waktu')->limit(300)->get();
        $riderMe = $user ? Rider::where('user_id', $user->id)->first() : null;

        $trackedOrder = null;
        if ($tab === 'lacak' && $kodeCari !== '') {
            $trackedOrder = Order::where('kode', $kodeCari)->first();
        }

        if (! $user) {
            $orders = $trackedOrder ? collect([$trackedOrder]) : collect();
        } elseif ($isAdmin || $role === 'kasir') {
            $orders = Order::orderByDesc('dibuat')->limit(500)->get();
        } elseif ($role === 'rider') {
            $orders = $riderMe
                ? Order::where(function ($q) use ($riderMe) {
                    $q->where('rider_id', $riderMe->id)
                        ->orWhere(function ($sub) {
                            $sub->where('status', 'baru')->whereNull('rider_id');
                        });
                })->orderByDesc('dibuat')->limit(300)->get()
                : collect();
        } else {
            $orders = Order::where(function ($q) use ($user, $trackedOrder) {
                $q->where('dibuat_oleh', $user->id);
                if ($trackedOrder) {
                    $q->orWhere('id', $trackedOrder->id);
                }
            })->orderByDesc('dibuat')->limit(200)->get();
        }

        if ($filter === 'multititik') {
            $orders = $orders->filter(function (Order $o): bool {
                $j = is_array($o->titik_jemput_list) ? count($o->titik_jemput_list) : 0;
                $t = is_array($o->alamat_tujuan_list) ? count($o->alamat_tujuan_list) : 0;

                return $j > 1 || $t > 1 || (bool) $o->titik_tambahan;
            })->values();
        }

        $orderIds = $orders->pluck('id');
        $messagesByOrder = $orderIds->isNotEmpty()
            ? OrderMessage::whereIn('order_id', $orderIds)
                ->orderBy('dikirim_at')
                ->get()
                ->groupBy('order_id')
            : collect();

        $saldosRider = [];
        foreach ($riders as $r) {
            $saldosRider[(int) $r->id] = $this->balanceService->hitungSaldo((int) $r->id, $orders, $setorans);
        }

        $saldoSaya = $riderMe
            ? $this->balanceService->hitungSaldo((int) $riderMe->id, $orders, $setorans)
            : null;

        $pendingUsers = $isAdmin
            ? User::with('rider')->where('is_verified', false)->orderByDesc('created_at')->get()
            : collect();

        $verifiedUsers = $isAdmin
            ? User::with('rider')->where('is_verified', true)->orderByDesc('created_at')->get()
            : collect();

        return view('kuorder.index', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'role' => $role,
            'tab' => $tab,
            'filter' => $filter,
            'kodeCari' => $kodeCari,
            'trackedOrder' => $trackedOrder,
            'tarif' => $tarif,
            'orders' => $orders,
            'riders' => $riders,
            'saldosRider' => $saldosRider,
            'saldoSaya' => $saldoSaya,
            'riderMe' => $riderMe,
            'pendingUsers' => $pendingUsers,
            'verifiedUsers' => $verifiedUsers,
            'messagesByOrder' => $messagesByOrder,
            'areas' => self::AREAS,
            'layananList' => self::LAYANAN,
            'metodeList' => self::METODE_BAYAR,
            'statusMap' => self::STATUS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'layanan' => ['nullable', 'in:reguler,express,express_belanja,shop'],
            'jarak_km' => ['nullable', 'numeric', 'min:0'],
            'berat_list' => ['nullable', 'string', 'max:120'],
            'toko' => ['nullable', 'string', 'max:150'],
            'daftar_belanja' => ['nullable', 'string'],
            'estimasi_belanja' => ['nullable', 'numeric', 'min:0'],
            'jika_kosong' => ['nullable', 'string', 'max:80'],
            'sumber_modal' => ['nullable', 'in:kantor,rider'],
            'is_kue' => ['nullable', 'boolean'],
            'is_kaca' => ['nullable', 'boolean'],
            'titik_tambahan' => ['nullable', 'boolean'],
            'titik_alamat' => ['nullable', 'string'],
            'titik_kontak' => ['nullable', 'string', 'max:150'],
            'titik_km' => ['nullable', 'numeric', 'min:0'],
            'metode_bayar' => ['nullable', 'string', 'max:30'],

            // Pengirim / titik jemput utama
            'pNama' => ['nullable', 'string', 'max:120'],
            'pHp' => ['nullable', 'string', 'max:30'],
            'pArea' => ['nullable', 'string', 'max:120'],
            'pAlamat' => ['nullable', 'string'],
            'pengirim_maps_url' => ['nullable', 'url', 'max:500'],
            'pengirim_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pengirim_lng' => ['nullable', 'numeric', 'between:-180,180'],

            // Beberapa titik pengambilan
            'jemput_points' => ['nullable', 'array', 'max:10'],
            'jemput_points.*.nama' => ['nullable', 'string', 'max:120'],
            'jemput_points.*.hp' => ['nullable', 'string', 'max:30'],
            'jemput_points.*.area' => ['nullable', 'string', 'max:120'],
            'jemput_points.*.alamat' => ['nullable', 'string', 'max:1000'],
            'jemput_points.*.maps_url' => ['nullable', 'url', 'max:500'],
            'jemput_points.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'jemput_points.*.lng' => ['nullable', 'numeric', 'between:-180,180'],

            // Penerima / alamat tujuan utama
            'rNama' => ['nullable', 'string', 'max:120'],
            'rHp' => ['nullable', 'string', 'max:30'],
            'rArea' => ['nullable', 'string', 'max:120'],
            'rAlamat' => ['nullable', 'string'],
            'penerima_maps_url' => ['nullable', 'url', 'max:500'],
            'penerima_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'penerima_lng' => ['nullable', 'numeric', 'between:-180,180'],

            // Beberapa alamat pengantaran
            'tujuan_points' => ['nullable', 'array', 'max:10'],
            'tujuan_points.*.nama' => ['nullable', 'string', 'max:120'],
            'tujuan_points.*.hp' => ['nullable', 'string', 'max:30'],
            'tujuan_points.*.area' => ['nullable', 'string', 'max:120'],
            'tujuan_points.*.alamat' => ['nullable', 'string', 'max:1000'],
            'tujuan_points.*.maps_url' => ['nullable', 'url', 'max:500'],
            'tujuan_points.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'tujuan_points.*.lng' => ['nullable', 'numeric', 'between:-180,180'],

            // Data Pemesan
            'pemesan_nama' => ['nullable', 'string', 'max:120'],
            'pemesan_hp' => ['nullable', 'string', 'max:30'],
            'pemesan_email' => ['nullable', 'email', 'max:150'],
            'pemesan_catatan' => ['nullable', 'string', 'max:500'],

            'titik_maps_url' => ['nullable', 'url', 'max:500'],
            'titik_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'titik_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'barang' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'cod' => ['nullable', 'numeric', 'min:0'],
            'ongkir' => ['nullable', 'numeric', 'min:0'],
            'bayar' => ['nullable', 'in:tunai_kurir,lunas'],
            'sumber' => ['nullable', 'in:online,kasir,admin'],
            'metode' => ['nullable', 'string', 'max:20'],
            'diterima' => ['nullable', 'numeric', 'min:0'],
            'rider_id' => ['nullable', 'exists:riders,id'],
        ]);

        $setting = Setting::current();
        $user = $request->user();
        $sumber = $data['sumber'] ?? 'online';
        $isStaff = $this->hasStaffAccess($user) && in_array($sumber, ['kasir', 'admin'], true);
        if (! $isStaff) {
            $sumber = 'online';
        }
        $lay = $data['layanan'] ?? 'reguler';
        $isBel = in_array($lay, ['express_belanja', 'shop'], true);

        $defaultArea = self::AREAS[0];

        $jemputRaw = collect($data['jemput_points'] ?? [])
            ->map(function (array $row) use ($data, $defaultArea): array {
                return [
                    'nama' => trim((string) ($row['nama'] ?? ($data['pNama'] ?? ''))),
                    'hp' => trim((string) ($row['hp'] ?? ($data['pHp'] ?? ''))),
                    'area' => trim((string) ($row['area'] ?? ($data['pArea'] ?? $defaultArea))),
                    'alamat' => trim((string) ($row['alamat'] ?? '')),
                    'maps_url' => isset($row['maps_url']) ? trim((string) $row['maps_url']) : null,
                    'lat' => isset($row['lat']) && $row['lat'] !== '' ? (float) $row['lat'] : null,
                    'lng' => isset($row['lng']) && $row['lng'] !== '' ? (float) $row['lng'] : null,
                ];
            })
            ->filter(fn (array $row): bool => $row['alamat'] !== '' || ! empty($row['maps_url']))
            ->values();

        if ($jemputRaw->isEmpty()) {
            $pAlamatFallback = trim((string) ($data['pAlamat'] ?? ''));
            $pMapsFallback = isset($data['pengirim_maps_url']) ? trim((string) $data['pengirim_maps_url']) : null;
            if ($pAlamatFallback !== '' || ! empty($pMapsFallback)) {
                $jemputRaw = collect([[
                    'nama' => trim((string) ($data['pNama'] ?? '')),
                    'hp' => trim((string) ($data['pHp'] ?? '')),
                    'area' => trim((string) ($data['pArea'] ?? $defaultArea)),
                    'alamat' => $pAlamatFallback,
                    'maps_url' => $pMapsFallback,
                    'lat' => isset($data['pengirim_lat']) ? (float) $data['pengirim_lat'] : null,
                    'lng' => isset($data['pengirim_lng']) ? (float) $data['pengirim_lng'] : null,
                ]]);
            }
        }

        $tujuanRaw = collect($data['tujuan_points'] ?? [])
            ->map(function (array $row) use ($data, $defaultArea): array {
                return [
                    'nama' => trim((string) ($row['nama'] ?? ($data['rNama'] ?? ''))),
                    'hp' => trim((string) ($row['hp'] ?? ($data['rHp'] ?? ''))),
                    'area' => trim((string) ($row['area'] ?? ($data['rArea'] ?? $defaultArea))),
                    'alamat' => trim((string) ($row['alamat'] ?? '')),
                    'maps_url' => isset($row['maps_url']) ? trim((string) $row['maps_url']) : null,
                    'lat' => isset($row['lat']) && $row['lat'] !== '' ? (float) $row['lat'] : null,
                    'lng' => isset($row['lng']) && $row['lng'] !== '' ? (float) $row['lng'] : null,
                ];
            })
            ->filter(fn (array $row): bool => $row['alamat'] !== '' || ! empty($row['maps_url']))
            ->values();

        if ($tujuanRaw->isEmpty()) {
            $rAlamatFallback = trim((string) ($data['rAlamat'] ?? ''));
            $rMapsFallback = isset($data['penerima_maps_url']) ? trim((string) $data['penerima_maps_url']) : null;
            if ($rAlamatFallback !== '' || ! empty($rMapsFallback)) {
                $tujuanRaw = collect([[
                    'nama' => trim((string) ($data['rNama'] ?? '')),
                    'hp' => trim((string) ($data['rHp'] ?? '')),
                    'area' => trim((string) ($data['rArea'] ?? $defaultArea)),
                    'alamat' => $rAlamatFallback,
                    'maps_url' => $rMapsFallback,
                    'lat' => isset($data['penerima_lat']) ? (float) $data['penerima_lat'] : null,
                    'lng' => isset($data['penerima_lng']) ? (float) $data['penerima_lng'] : null,
                ]]);
            }
        }

        if ($jemputRaw->isEmpty() || $tujuanRaw->isEmpty()) {
            return redirect()->back()->withInput()->withErrors([
                'pAlamat' => 'Minimal isi 1 titik pengambilan dan 1 alamat pengantaran.',
            ]);
        }

        if ($patternError = $this->validateMultiPointPattern($lay, $jemputRaw->count(), $tujuanRaw->count())) {
            return redirect()->back()->withInput()->withErrors([
                'layanan' => $patternError,
            ]);
        }

        $jemputResolved = $jemputRaw->map(function (array $row): array {
            $resolved = $this->resolvePointForSave(
                $row['maps_url'],
                $row['alamat'],
                $row['area'],
                $row['lat'],
                $row['lng'],
            );

            return array_merge($row, $resolved);
        })->values();

        $tujuanResolved = $tujuanRaw->map(function (array $row): array {
            $resolved = $this->resolvePointForSave(
                $row['maps_url'],
                $row['alamat'],
                $row['area'],
                $row['lat'],
                $row['lng'],
            );

            return array_merge($row, $resolved);
        })->values();

        $pFirst = $jemputResolved->first();
        $rFirst = $tujuanResolved->first();

        $pNama = trim((string) ($data['pNama'] ?? '')) ?: ($pFirst['nama'] ?? '');
        $pHp = trim((string) ($data['pHp'] ?? '')) ?: ($pFirst['hp'] ?? '');
        $pArea = trim((string) ($data['pArea'] ?? '')) ?: ($pFirst['area'] ?? $defaultArea);
        $pAlamat = trim((string) ($data['pAlamat'] ?? '')) ?: ($pFirst['alamat'] ?? '');

        $rNama = trim((string) ($data['rNama'] ?? '')) ?: ($rFirst['nama'] ?? '');
        $rHp = trim((string) ($data['rHp'] ?? '')) ?: ($rFirst['hp'] ?? '');
        $rArea = trim((string) ($data['rArea'] ?? '')) ?: ($rFirst['area'] ?? $defaultArea);
        $rAlamat = trim((string) ($data['rAlamat'] ?? '')) ?: ($rFirst['alamat'] ?? '');

        $pemesanNama = trim((string) ($data['pemesan_nama'] ?? '')) ?: ($pNama ?: ($user?->name ?? ''));
        $pemesanHp = trim((string) ($data['pemesan_hp'] ?? '')) ?: ($pHp ?: ($user?->phone ?? ''));
        $pemesanEmail = isset($data['pemesan_email']) ? trim((string) $data['pemesan_email']) : null;
        $pemesanCatatan = isset($data['pemesan_catatan']) ? trim((string) $data['pemesan_catatan']) : null;

        $extraJemput = max(0, $jemputResolved->count() - 1);
        $extraTujuan = max(0, $tujuanResolved->count() - 1);
        $extraStops = $extraJemput + $extraTujuan;

        $titikOn = $request->boolean('titik_tambahan') || $extraStops > 0;
        $titikAlamat = trim((string) ($data['titik_alamat'] ?? ''));
        $tPoint = ($titikOn || $titikAlamat !== '' || ! empty($data['titik_maps_url']))
            ? $this->resolvePointForSave(
                $data['titik_maps_url'] ?? null,
                $titikAlamat,
                $rArea,
                isset($data['titik_lat']) ? (float) $data['titik_lat'] : null,
                isset($data['titik_lng']) ? (float) $data['titik_lng'] : null,
            )
            : ['maps_url' => null, 'lat' => null, 'lng' => null];

        $jarakKm = (float) ($data['jarak_km'] ?? 0);
        if ($jarakKm <= 0) {
            $sameAddress = mb_strtolower($pAlamat) === mb_strtolower($rAlamat)
                && $this->mapsService->cleanArea($pArea) === $this->mapsService->cleanArea($rArea);

            $dist = $this->mapsService->calculateDistanceKm(
                $pFirst['lat'],
                $pFirst['lng'],
                $rFirst['lat'],
                $rFirst['lng'],
                $pArea,
                $rArea,
                false,
                $sameAddress
            );
            $jarakKm = $dist['km'];
        }

        $titikKm = (float) ($data['titik_km'] ?? 0);
        if ($request->boolean('titik_tambahan') && $titikKm <= 0 && ($tPoint['lat'] !== null || $titikAlamat !== '')) {
            $tDist = $this->mapsService->calculateDistanceKm(
                $pFirst['lat'],
                $pFirst['lng'],
                $tPoint['lat'],
                $tPoint['lng'],
                $pArea,
                $rArea,
                false,
                false
            );
            $titikKm = $tDist['km'];
        }

        $computed = $this->tariffService->hitungOngkir($setting, [
            'layanan' => $lay,
            'jarak_km' => $jarakKm,
            'berat_list' => $data['berat_list'] ?? '1',
            'daftar_belanja' => $data['daftar_belanja'] ?? '',
            'titik_jemput_list' => $jemputResolved->all(),
            'alamat_tujuan_list' => $tujuanResolved->all(),
            'extra_stops' => $extraStops,
            'titik_tambahan' => $request->boolean('titik_tambahan'),
            'titik_km' => $titikKm,
            'is_kue' => false,
            'is_kaca' => false,
        ]);

        $ongkir = ($isStaff && isset($data['ongkir']) && $data['ongkir'] !== null && $data['ongkir'] !== '')
            ? (int) $data['ongkir']
            : $computed;

        $metodeBayar = $data['metode_bayar'] ?? ($data['metode'] ?? 'Tunai');
        $bayar = $data['bayar'] ?? ($metodeBayar === 'Bayar di tujuan' ? 'tunai_kurir' : 'lunas');

        $now = (int) round(microtime(true) * 1000);
        $kode = 'KU'.strtoupper(substr(base_convert((string) $now, 10, 36), -5)).strtoupper(substr(bin2hex(random_bytes(2)), 0, 2));

        $kasirMetode = null;
        $kasirDiterima = null;
        $kasirKembali = null;
        if ($isStaff && $bayar === 'lunas') {
            $kasirMetode = $data['metode'] ?? $metodeBayar;
            $kasirDiterima = (int) ($data['diterima'] ?? $ongkir);
            $kasirKembali = max(0, $kasirDiterima - $ongkir);
        }

        $barangLabel = trim($data['barang'] ?? '') ?: ($isBel ? (trim($data['toko'] ?? '') ?: 'Belanja') : 'Paket');
        $assignedRiderId = null;
        if ($isStaff && ! empty($data['rider_id'])) {
            $calonRider = Rider::find((int) $data['rider_id']);
            if ($calonRider && ($blok = $this->cekBlokDokumenRider($calonRider))) {
                return redirect()->back()->with('toast', $blok);
            }
            $assignedRiderId = (int) $data['rider_id'];
        }

        $logWaktu = ['baru' => $now];
        if ($assignedRiderId) {
            $logWaktu['ditugaskan'] = $now;
        }

        $catatanGabungan = trim((string) ($data['catatan'] ?? ''));
        if ($pemesanCatatan) {
            $catatanGabungan = $catatanGabungan !== ''
                ? $catatanGabungan.' | Pemesan: '.$pemesanCatatan
                : 'Pemesan: '.$pemesanCatatan;
        }

        $orderPayload = [
            'kode' => $kode,
            'dibuat' => $now,
            'sumber' => $sumber,
            'layanan' => $lay,
            'jarak_km' => $jarakKm,
            'berat_list' => trim($data['berat_list'] ?? '1') ?: '1',
            'status' => $assignedRiderId ? 'ditugaskan' : 'baru',
            'rider_id' => $assignedRiderId,
            'dibuat_oleh' => $user?->id,
            'pengirim_nama' => $pNama,
            'pengirim_hp' => $pHp,
            'pengirim_area' => $pArea,
            'pengirim_alamat' => $pAlamat,
            'pengirim_maps_url' => $pFirst['maps_url'],
            'pengirim_lat' => $pFirst['lat'],
            'pengirim_lng' => $pFirst['lng'],
            'titik_jemput_list' => $jemputResolved->all(),
            'penerima_nama' => $rNama,
            'penerima_hp' => $rHp,
            'penerima_area' => $rArea,
            'penerima_alamat' => $rAlamat,
            'penerima_maps_url' => $rFirst['maps_url'],
            'penerima_lat' => $rFirst['lat'],
            'penerima_lng' => $rFirst['lng'],
            'alamat_tujuan_list' => $tujuanResolved->all(),
            'nama_pemesan' => $pemesanNama,
            'hp_pemesan' => $pemesanHp,
            'email_pemesan' => $pemesanEmail,
            'catatan_pemesan' => $pemesanCatatan,
            'barang' => $barangLabel,
            'toko' => trim($data['toko'] ?? ''),
            'daftar_belanja' => trim($data['daftar_belanja'] ?? ''),
            'estimasi_belanja' => (int) ($data['estimasi_belanja'] ?? 0),
            'jika_kosong' => $data['jika_kosong'] ?? null,
            'is_kue' => false,
            'is_kaca' => false,
            'titik_tambahan' => $titikOn,
            'titik_alamat' => $titikAlamat,
            'titik_maps_url' => $tPoint['maps_url'],
            'titik_lat' => $tPoint['lat'],
            'titik_lng' => $tPoint['lng'],
            'titik_kontak' => trim($data['titik_kontak'] ?? ''),
            'titik_km' => $titikKm,
            'catatan' => $catatanGabungan,
            'cod' => (int) ($data['cod'] ?? 0),
            'ongkir' => $ongkir,
            'ongkir_sistem' => $computed,
            'ongkir_dikonfirmasi' => $isStaff,
            'bayar' => $bayar,
            'metode_bayar' => $metodeBayar,
            'kasir_metode' => $kasirMetode,
            'kasir_diterima' => $kasirDiterima,
            'kasir_kembali' => $kasirKembali,
            'log_waktu' => $logWaktu,
        ];

        if (Schema::hasColumn('orders', 'sumber_modal')) {
            $orderPayload['sumber_modal'] = $data['sumber_modal'] ?? 'kantor';
        }

        Order::create($orderPayload);

        $request->session()->put('ku_kode', $kode);

        return redirect()->back()->with('toast', 'Pesanan terkirim! Kode lacak Anda: '.$kode);
    }

    public function sesuaikanOngkir(Request $request, int $id)
    {
        if (! $this->hasStaffAccess($request->user())) {
            abort(403, 'Hanya admin atau kasir yang dapat menyesuaikan ongkir.');
        }

        $data = $request->validate([
            'ongkir' => ['required', 'numeric', 'min:0'],
            'jarak_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::findOrFail($id);
        $update = [
            'ongkir' => (int) $data['ongkir'],
            'ongkir_dikonfirmasi' => true,
        ];
        if (isset($data['jarak_km']) && $data['jarak_km'] !== '') {
            $update['jarak_km'] = (float) $data['jarak_km'];
        }

        $order->update($update);

        return redirect()->back()->with('toast', 'Ongkir order '.$order->kode.' dikonfirmasi.');
    }

    public function tugaskan(Request $request, int $id)
    {
        if (! $this->hasAdminAccess($request->user())) {
            abort(403, 'Hanya admin yang dapat menugaskan rider.');
        }

        $data = $request->validate(['rider_id' => ['required', 'exists:riders,id']]);
        $rider = Rider::findOrFail((int) $data['rider_id']);
        if ($blok = $this->cekBlokDokumenRider($rider)) {
            return redirect()->back()->with('toast', $blok);
        }

        $order = Order::findOrFail($id);
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['ditugaskan'] = $now;

        $order->update([
            'status' => 'ditugaskan',
            'rider_id' => $rider->id,
            'catatan_admin' => null,
            'log_waktu' => $log,
        ]);

        return redirect()->back()->with('toast', 'Order ditugaskan ke rider.');
    }

    public function alihkan(Request $request, int $id)
    {
        if (! $this->hasAdminAccess($request->user())) {
            abort(403, 'Hanya admin yang dapat mengalihkan order ke rider lain.');
        }

        $data = $request->validate([
            'rider_id' => ['required', 'exists:riders,id'],
            'alasan' => ['nullable', 'string', 'max:250'],
        ]);

        $newRiderId = (int) $data['rider_id'];
        $alasan = trim((string) ($data['alasan'] ?? ''));
        $now = (int) round(microtime(true) * 1000);

        $newRider = Rider::findOrFail($newRiderId);
        if ($blok = $this->cekBlokDokumenRider($newRider)) {
            return redirect()->back()->with('toast', $blok);
        }

        $result = DB::transaction(function () use ($id, $newRider, $alasan, $now) {
            $order = Order::where('id', $id)->lockForUpdate()->first();
            if (! $order) {
                return [false, 'Order tidak ditemukan.', 404];
            }

            if (! in_array($order->status, ['baru', 'ditugaskan', 'jemput', 'diambil'], true)) {
                return [false, 'Order yang sudah selesai atau dibatalkan tidak dapat dialihkan.', 200];
            }

            if ((int) $order->rider_id === $newRider->id) {
                return [false, 'Order sudah berada pada rider tersebut.', 200];
            }

            $oldRiderName = $order->rider_id
                ? (Rider::find($order->rider_id)?->nama ?? 'Rider sebelumnya')
                : 'Pool';

            $note = 'Dialihkan admin dari '.$oldRiderName.' ke '.$newRider->nama
                .($alasan !== '' ? ': '.$alasan : '');

            $log = $order->log_waktu ?? [];
            $log['dialihkan'] = $now;
            $log['ditugaskan'] = $now;

            $order->update([
                'status' => 'ditugaskan',
                'rider_id' => $newRider->id,
                'catatan_admin' => $note,
                'log_waktu' => $log,
            ]);

            return [true, 'Order '.$order->kode.' berhasil dialihkan ke '.$newRider->nama.'.', 200];
        });

        if ($result[2] === 404) {
            abort(404, $result[1]);
        }

        return redirect()->back()->with('toast', $result[1]);
    }

    public function editAlamat(Request $request, int $id)
    {
        if (! $this->hasAdminAccess($request->user())) {
            abort(403, 'Hanya admin yang dapat mengubah alamat order.');
        }

        $data = $request->validate([
            'pengirim_area' => ['required', 'string', 'max:120'],
            'pengirim_alamat' => ['required', 'string', 'max:1000'],
            'pengirim_maps_url' => ['nullable', 'url', 'max:500'],
            'penerima_area' => ['required', 'string', 'max:120'],
            'penerima_alamat' => ['required', 'string', 'max:1000'],
            'penerima_maps_url' => ['nullable', 'url', 'max:500'],
            'nama_pemesan' => ['nullable', 'string', 'max:120'],
            'hp_pemesan' => ['nullable', 'string', 'max:30'],
            'email_pemesan' => ['nullable', 'email', 'max:150'],
            'catatan_pemesan' => ['nullable', 'string', 'max:500'],
            'titik_alamat' => ['nullable', 'string', 'max:1000'],
            'titik_maps_url' => ['nullable', 'url', 'max:500'],
            'titik_kontak' => ['nullable', 'string', 'max:150'],
            'jarak_km' => ['nullable', 'numeric', 'min:0'],
            'generate_maps' => ['nullable', 'boolean'],
            'recalculate_distance' => ['nullable', 'boolean'],
        ]);

        $order = Order::findOrFail($id);
        if (in_array($order->status, ['selesai', 'batal'], true)) {
            return redirect()->back()->with('toast', 'Alamat order yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $forceGenerate = $request->boolean('generate_maps');
        $pPoint = $this->resolvePointForSave(
            $forceGenerate ? null : ($data['pengirim_maps_url'] ?? null),
            trim($data['pengirim_alamat']),
            trim($data['pengirim_area']),
        );
        $rPoint = $this->resolvePointForSave(
            $forceGenerate ? null : ($data['penerima_maps_url'] ?? null),
            trim($data['penerima_alamat']),
            trim($data['penerima_area']),
        );

        $log = $order->log_waktu ?? [];
        $log['alamat_diedit'] = (int) round(microtime(true) * 1000);

        $update = [
            'pengirim_area' => trim($data['pengirim_area']),
            'pengirim_alamat' => trim($data['pengirim_alamat']),
            'pengirim_maps_url' => $pPoint['maps_url'],
            'pengirim_lat' => $pPoint['lat'],
            'pengirim_lng' => $pPoint['lng'],
            'penerima_area' => trim($data['penerima_area']),
            'penerima_alamat' => trim($data['penerima_alamat']),
            'penerima_maps_url' => $rPoint['maps_url'],
            'penerima_lat' => $rPoint['lat'],
            'penerima_lng' => $rPoint['lng'],
            'log_waktu' => $log,
        ];

        foreach (['nama_pemesan', 'hp_pemesan', 'email_pemesan', 'catatan_pemesan'] as $col) {
            if ($request->has($col)) {
                $val = trim((string) ($data[$col] ?? ''));
                $update[$col] = $val !== '' ? $val : null;
            }
        }

        if ($request->has('titik_alamat') || $request->has('titik_maps_url')) {
            $tAlamat = trim((string) ($data['titik_alamat'] ?? $order->titik_alamat ?? ''));
            $tUrlInput = $forceGenerate ? null : ($data['titik_maps_url'] ?? $order->titik_maps_url);
            if ($tAlamat !== '' || ! empty($tUrlInput)) {
                $tPoint = $this->resolvePointForSave(
                    $tUrlInput,
                    $tAlamat,
                    trim($data['penerima_area']),
                );
                $update['titik_alamat'] = $tAlamat;
                $update['titik_maps_url'] = $tPoint['maps_url'];
                $update['titik_lat'] = $tPoint['lat'];
                $update['titik_lng'] = $tPoint['lng'];
            } else {
                $update['titik_alamat'] = '';
                $update['titik_maps_url'] = null;
                $update['titik_lat'] = null;
                $update['titik_lng'] = null;
            }
        }
        if ($request->has('titik_kontak')) {
            $update['titik_kontak'] = trim((string) ($data['titik_kontak'] ?? ''));
        }

        if (isset($data['jarak_km']) && $data['jarak_km'] !== '') {
            $update['jarak_km'] = (float) $data['jarak_km'];
        } elseif ($request->boolean('recalculate_distance')) {
            $dist = $this->mapsService->calculateDistanceKm(
                $pPoint['lat'],
                $pPoint['lng'],
                $rPoint['lat'],
                $rPoint['lng'],
                trim($data['pengirim_area']),
                trim($data['penerima_area']),
                true,
                false
            );
            $update['jarak_km'] = $dist['km'];
        }

        $order->update($update);

        return redirect()->back()->with('toast', 'Alamat & titik Maps order '.$order->kode.' berhasil diperbarui.');
    }

    public function cekRuteMaps(Request $request)
    {
        $data = $request->validate([
            'pAlamat' => ['nullable', 'string', 'max:1000'],
            'pArea' => ['nullable', 'string', 'max:120'],
            'pMapsUrl' => ['nullable', 'string', 'max:500'],
            'rAlamat' => ['nullable', 'string', 'max:1000'],
            'rArea' => ['nullable', 'string', 'max:120'],
            'rMapsUrl' => ['nullable', 'string', 'max:500'],
            'jemput_points' => ['nullable', 'array', 'max:10'],
            'tujuan_points' => ['nullable', 'array', 'max:10'],
            'titikTambahan' => ['nullable', 'boolean'],
            'titikAlamat' => ['nullable', 'string', 'max:1000'],
            'titikMapsUrl' => ['nullable', 'string', 'max:500'],
            'layanan' => ['nullable', 'in:reguler,express,express_belanja,shop'],
            'berat_list' => ['nullable', 'string', 'max:120'],
            'daftar_belanja' => ['nullable', 'string'],
            'is_kue' => ['nullable', 'boolean'],
            'is_kaca' => ['nullable', 'boolean'],
            'forceGenerate' => ['nullable', 'boolean'],
        ]);

        $forceGenerate = $request->boolean('forceGenerate');
        $pAlamat = trim((string) ($data['pAlamat'] ?? ''));
        $pArea = trim((string) ($data['pArea'] ?? ''));
        $rAlamat = trim((string) ($data['rAlamat'] ?? ''));
        $rArea = trim((string) ($data['rArea'] ?? ''));
        $layanan = (string) ($data['layanan'] ?? 'reguler');

        $pPoint = $this->mapsService->resolveLocation(
            $data['pMapsUrl'] ?? null,
            $pAlamat,
            $pArea,
            true,
            $forceGenerate
        );
        $rPoint = $this->mapsService->resolveLocation(
            $data['rMapsUrl'] ?? null,
            $rAlamat,
            $rArea,
            true,
            $forceGenerate
        );

        $titikOn = $request->boolean('titikTambahan');
        $titikAlamat = trim((string) ($data['titikAlamat'] ?? ''));
        $tPoint = ['maps_url' => null, 'lat' => null, 'lng' => null, 'source' => 'none'];
        if ($titikOn || $titikAlamat !== '' || ! empty($data['titikMapsUrl'])) {
            $tPoint = $this->mapsService->resolveLocation(
                $data['titikMapsUrl'] ?? null,
                $titikAlamat,
                $rArea,
                true,
                $forceGenerate
            );
        }

        $sameAddress = mb_strtolower($pAlamat) === mb_strtolower($rAlamat)
            && $this->mapsService->cleanArea($pArea) === $this->mapsService->cleanArea($rArea);

        $dist = $this->mapsService->calculateDistanceKm(
            $pPoint['lat'],
            $pPoint['lng'],
            $rPoint['lat'],
            $rPoint['lng'],
            $pArea,
            $rArea,
            true,
            $sameAddress
        );

        $titikKm = 0.0;
        if ($titikOn && ($tPoint['lat'] !== null || $titikAlamat !== '')) {
            $tDist = $this->mapsService->calculateDistanceKm(
                $pPoint['lat'],
                $pPoint['lng'],
                $tPoint['lat'],
                $tPoint['lng'],
                $pArea,
                $rArea,
                true,
                false
            );
            $titikKm = $tDist['km'];
        }

        $jemputList = collect(is_array($data['jemput_points'] ?? null) ? $data['jemput_points'] : [])
            ->filter(fn ($row) => is_array($row) && (trim((string) ($row['alamat'] ?? '')) !== '' || ! empty($row['maps_url'])))
            ->values()
            ->all();
        $tujuanList = collect(is_array($data['tujuan_points'] ?? null) ? $data['tujuan_points'] : [])
            ->filter(fn ($row) => is_array($row) && (trim((string) ($row['alamat'] ?? '')) !== '' || ! empty($row['maps_url'])))
            ->values()
            ->all();

        $jemputCount = max(1, count($jemputList));
        $tujuanCount = max(1, count($tujuanList));
        $patternError = $this->validateMultiPointPattern($layanan, $jemputCount, $tujuanCount);

        $extraStops = max(0, $jemputCount - 1) + max(0, $tujuanCount - 1);

        $setting = Setting::current();
        $ongkir = $this->tariffService->hitungOngkir($setting, [
            'layanan' => $layanan,
            'jarak_km' => $dist['km'],
            'berat_list' => $data['berat_list'] ?? '1',
            'daftar_belanja' => $data['daftar_belanja'] ?? '',
            'titik_jemput_list' => $jemputList,
            'alamat_tujuan_list' => $tujuanList,
            'extra_stops' => $extraStops,
            'titik_tambahan' => $titikOn,
            'titik_km' => $titikKm,
            'is_kue' => false,
            'is_kaca' => false,
        ]);

        return response()->json([
            'ok' => $patternError === null,
            'pattern_error' => $patternError,
            'pengirim' => $pPoint,
            'penerima' => $rPoint,
            'titik' => $tPoint,
            'jarak_km' => $dist['km'],
            'titik_km' => $titikKm,
            'extra_stops' => $extraStops,
            'method' => $dist['method'],
            'ongkir' => $ongkir,
            'directions_url' => $this->mapsService->generateDirectionsUrl(
                $pAlamat,
                $pArea,
                $pPoint['lat'],
                $pPoint['lng'],
                $rAlamat,
                $rArea,
                $rPoint['lat'],
                $rPoint['lng']
            ),
        ]);
    }

    /**
     * @return array{maps_url: ?string, lat: ?float, lng: ?float}
     */
    private function resolvePointForSave(
        ?string $mapsUrl,
        string $alamat,
        string $area,
        ?float $fallbackLat = null,
        ?float $fallbackLng = null,
    ): array {
        $rawUrl = trim((string) $mapsUrl);
        $resolved = $this->mapsService->resolveAndExtractCoordinates($rawUrl, true);
        $lat = $resolved['lat'] ?? $fallbackLat;
        $lng = $resolved['lng'] ?? $fallbackLng;

        if ($lat === null && trim($alamat) !== '') {
            $geo = $this->mapsService->geocodeAddress($alamat, $area, false);
            if ($geo) {
                $lat = $geo['lat'];
                $lng = $geo['lng'];
            }
        }

        if ($rawUrl === '' && trim($alamat) === '' && $lat === null) {
            return ['maps_url' => null, 'lat' => null, 'lng' => null];
        }

        $finalUrl = $rawUrl !== ''
            ? ($resolved['url'] ?? $rawUrl)
            : $this->mapsService->generateSearchUrl($alamat, $area, $lat, $lng);

        return [
            'maps_url' => $finalUrl,
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    /**
     * @return array{rider_lat: ?float, rider_lng: ?float, rider_maps_url: ?string, rider_lokasi_update_at: ?int}
     */
    private function extractRiderLocation(Request $request, Order $order, int $now): array
    {
        $lat = $request->filled('rider_lat') ? (float) $request->input('rider_lat') : null;
        $lng = $request->filled('rider_lng') ? (float) $request->input('rider_lng') : null;
        $rawUrl = trim((string) $request->input('rider_maps_url', ''));

        if ($rawUrl !== '') {
            $resolved = $this->mapsService->resolveAndExtractCoordinates($rawUrl, true);
            $lat = $resolved['lat'] ?? $lat;
            $lng = $resolved['lng'] ?? $lng;
        }

        if ($lat !== null && $lng !== null) {
            $mapsUrl = $rawUrl !== ''
                ? $rawUrl
                : $this->mapsService->generateSearchUrl('Lokasi Rider '.$order->kode, $order->penerima_area ?? '', $lat, $lng);

            return [
                'rider_lat' => $lat,
                'rider_lng' => $lng,
                'rider_maps_url' => $mapsUrl,
                'rider_lokasi_update_at' => $now,
            ];
        }

        if ($rawUrl !== '') {
            return [
                'rider_lat' => $order->rider_lat,
                'rider_lng' => $order->rider_lng,
                'rider_maps_url' => $rawUrl,
                'rider_lokasi_update_at' => $now,
            ];
        }

        return [
            'rider_lat' => $order->rider_lat,
            'rider_lng' => $order->rider_lng,
            'rider_maps_url' => $order->rider_maps_url,
            'rider_lokasi_update_at' => $order->rider_lokasi_update_at,
        ];
    }

    public function ambil(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        if (! $rider) {
            return redirect()->back()->with('toast', 'Profil rider belum ada.');
        }

        if ($blok = $this->cekBlokDokumenRider($rider)) {
            return redirect()->back()->with('toast', $blok);
        }

        $now = (int) round(microtime(true) * 1000);
        $result = DB::transaction(function () use ($id, $rider, $now) {
            $order = Order::where('id', $id)->lockForUpdate()->first();
            if (! $order) {
                return [false, 'Order tidak ditemukan.', false];
            }

            $allowed = $order->status === 'baru' || ($order->status === 'ditugaskan' && (int) $order->rider_id === (int) $rider->id);
            if (! $allowed) {
                return [false, 'Order sudah diambil rider lain.', false];
            }

            $log = $order->log_waktu ?? [];
            $log['jemput'] = $now;

            $order->update([
                'status' => 'jemput',
                'rider_id' => $rider->id,
                'log_waktu' => $log,
            ]);

            return [true, 'Order '.$order->kode.' jadi milikmu!', true];
        });

        return redirect()->route('kuorder.app', ['tab' => $result[2] ? 'antar' : 'order'])
            ->with('toast', $result[1]);
    }

    public function tolak(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->firstOrFail();
        $order = Order::where('id', $id)
            ->where('rider_id', $rider->id)
            ->where('status', 'ditugaskan')
            ->firstOrFail();

        $order->update([
            'status' => 'baru',
            'rider_id' => null,
            'ditolak' => (int) round(microtime(true) * 1000),
        ]);

        return redirect()->back()->with('toast', 'Order dikembalikan.');
    }

    public function langkah(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->firstOrFail();
        if ($blok = $this->cekBlokDokumenRider($rider)) {
            return redirect()->back()->with('toast', $blok);
        }

        $data = $request->validate([
            'status' => ['required', 'in:jemput,diambil'],
            'foto_ambil' => ['nullable', 'image', 'max:5120'],
            'rider_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'rider_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'rider_maps_url' => ['nullable', 'url', 'max:500'],
        ]);
        $order = Order::where('id', $id)->where('rider_id', $rider->id)->firstOrFail();

        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log[$data['status']] = $now;

        $update = array_merge([
            'status' => $data['status'],
            'log_waktu' => $log,
        ], $this->extractRiderLocation($request, $order, $now));

        if ($request->hasFile('foto_ambil')) {
            if ($order->foto_ambil) {
                Storage::disk('public')->delete($order->foto_ambil);
            }
            $update['foto_ambil'] = $request->file('foto_ambil')->store('order-bukti', 'public');
        }

        $order->update($update);

        return redirect()->back()->with('toast', 'Status diperbarui: '.(self::STATUS[$data['status']] ?? $data['status']));
    }

    public function selesaikan(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->firstOrFail();
        if ($blok = $this->cekBlokDokumenRider($rider)) {
            return redirect()->back()->with('toast', $blok);
        }

        $request->validate([
            'diterima_oleh' => ['nullable', 'string', 'max:120'],
            'foto_antar' => ['nullable', 'image', 'max:5120'],
            'rider_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'rider_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'rider_maps_url' => ['nullable', 'url', 'max:500'],
        ]);

        $order = Order::where('id', $id)->where('rider_id', $rider->id)->firstOrFail();

        $setting = Setting::current();
        $komisi = min(100, max(0, (int) $setting->komisi));
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['selesai'] = $now;

        $pendapatan = (int) round($order->ongkir * $komisi / 100);
        $update = array_merge([
            'status' => 'selesai',
            'pendapatan_rider' => $pendapatan,
            'diterima_oleh' => trim((string) $request->input('diterima_oleh', '')) ?: $order->penerima_nama,
            'log_waktu' => $log,
        ], $this->extractRiderLocation($request, $order, $now));

        if ($request->hasFile('foto_antar')) {
            if ($order->foto_antar) {
                Storage::disk('public')->delete($order->foto_antar);
            }
            $update['foto_antar'] = $request->file('foto_antar')->store('order-bukti', 'public');
        }

        $order->update($update);

        return redirect()->route('kuorder.app', ['tab' => 'dompet'])
            ->with('toast', 'Order selesai! +Rp'.number_format($pendapatan, 0, ',', '.'));
    }

    public function kembalikan(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->firstOrFail();
        $order = Order::where('id', $id)->where('rider_id', $rider->id)->firstOrFail();

        if (! in_array($order->status, ['ditugaskan', 'jemput', 'diambil'], true)) {
            return redirect()->back()->with('toast', 'Order tidak dapat dikembalikan pada status ini.');
        }

        $alasan = trim((string) $request->input('alasan', ''));
        $order->update([
            'status' => 'baru',
            'rider_id' => null,
            'catatan_admin' => 'Dikembalikan rider ('.$rider->nama.'): '.($alasan !== '' ? $alasan : 'Tanpa keterangan'),
        ]);

        return redirect()->route('kuorder.app', ['tab' => 'order'])
            ->with('toast', 'Order dikembalikan ke admin.');
    }

    public function batalkan(Request $request, int $id)
    {
        $user = $request->user();
        $order = Order::findOrFail($id);

        if (in_array($order->status, ['selesai', 'batal'], true)) {
            return redirect()->back()->with('toast', 'Order sudah selesai atau dibatalkan.');
        }

        $rider = $user ? Rider::where('user_id', $user->id)->first() : null;
        $isAssignedRider = $rider && (int) $order->rider_id === (int) $rider->id;

        if (! $this->hasStaffAccess($user) && ! $isAssignedRider) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan order ini.');
        }

        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['batal'] = $now;

        $order->update([
            'status' => 'batal',
            'alasan_batal' => trim((string) $request->input('alasan', 'Dibatalkan')),
            'log_waktu' => $log,
        ]);

        return redirect()->back()->with('toast', 'Order dibatalkan.');
    }
}