<?php

namespace App\Http\Controllers\Mitra;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DashboardController
{
    private function normalizeTicketCode(?string $raw): string
    {
        $clean = strtoupper(trim((string) $raw));
        if ($clean === '') {
            return '';
        }

        if (preg_match('/(BKS[\s_-]*[A-Z0-9]+(?:[\s_-]+[A-Z0-9]+)*)/i', $clean, $m)) {
            $clean = $m[1];
        }

        $clean = preg_replace('/[\s_]+/', '-', $clean);
        $clean = preg_replace('/-+/', '-', $clean);

        return trim((string) $clean, '-');
    }

    private function resolveBayarStatus(object $row): string
    {
        $raw = strtolower((string) (
            $row->bayar
            ?? $row->payment_status
            ?? $row->midtrans_status
            ?? 'pending'
        ));

        if (in_array($raw, ['settlement', 'paid', 'capture', 'success', 'lunas', 'aktif'], true)) {
            return 'settlement';
        }

        if (in_array($raw, ['expire', 'expired', 'deny', 'cancel', 'cancelled', 'failed', 'failure', 'kedaluwarsa', 'dibatalkan'], true)) {
            return 'expire';
        }

        return 'pending';
    }

    private function isBayarLunas(string $bayar): bool
    {
        return in_array(strtolower($bayar), ['settlement', 'paid', 'capture', 'success', 'lunas', 'aktif'], true);
    }

    private function decodeTicketsPayload($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function resolveBatasAmbilRow(object $row, $toko, Carbon $dibuat): Carbon
    {
        $candidates = [
            $row->batas_ambil ?? null,
            $row->pickup_deadline ?? null,
            $toko->pickup_end ?? null,
            $toko->pickup_akhir ?? null,
        ];

        $payload = $this->decodeTicketsPayload($row->tickets_payload ?? null);
        if (! empty($payload)) {
            $storeId = (int) ($toko->id ?? ($row->store_id ?? 0));
            foreach ($payload as $pt) {
                $arr = is_array($pt) ? $pt : (array) $pt;
                $ptStoreId = (int) ($arr['toko_id'] ?? 0);
                if ($storeId === 0 || $ptStoreId === 0 || $ptStoreId === $storeId) {
                    if (! empty($arr['batas_ambil'])) {
                        $ts = is_numeric($arr['batas_ambil'])
                            ? (int) $arr['batas_ambil']
                            : Carbon::parse($arr['batas_ambil'])->timestamp;

                        return Carbon::createFromTimestamp($ts, $dibuat->getTimezone());
                    }
                }
            }
        }

        foreach ($candidates as $val) {
            if (! empty($val)) {
                return $this->parseBatasCarbon($val, $dibuat);
            }
        }

        return $dibuat->copy()->setTime(21, 0, 0);
    }

    private function extractTicketSummary(object $row, $toko): array
    {
        $payload = $this->decodeTicketsPayload($row->tickets_payload ?? null);
        $storeId = (int) ($toko->id ?? ($row->store_id ?? 0));
        $matchedTicket = null;

        foreach ($payload as $pt) {
            $arr = is_array($pt) ? $pt : (array) $pt;
            $ptStoreId = (int) ($arr['toko_id'] ?? 0);
            if ($storeId === 0 || $ptStoreId === 0 || $ptStoreId === $storeId) {
                $matchedTicket = $arr;
                break;
            }
        }

        $kode = (string) ($matchedTicket['kode'] ?? ($row->kode ?? $row->order_code ?? ('BKS-' . $row->id)));
        $itemSummary = (string) ($row->item ?? $row->items_summary ?? '');

        if ($itemSummary === '' && $matchedTicket && ! empty($matchedTicket['items']) && is_array($matchedTicket['items'])) {
            $itemSummary = collect($matchedTicket['items'])->map(function ($it) {
                $arr = is_array($it) ? $it : (array) $it;
                $nama = (string) ($arr['nama'] ?? 'Paket Surplus');
                $qty = max(1, (int) ($arr['qty'] ?? 1));

                return $nama . ' ×' . $qty;
            })->implode(', ');
        }

        if ($itemSummary === '') {
            $itemSummary = 'Paket Surplus';
        }

        $total = isset($matchedTicket['total'])
            ? (int) $matchedTicket['total']
            : (int) ($row->total ?? $row->total_amount ?? 0);

        $statusAmbil = (string) ($row->status_ambil ?? $row->pickup_status ?? '');
        if ($statusAmbil === '') {
            $ptStatus = strtolower((string) ($matchedTicket['status'] ?? ''));
            $statusAmbil = match ($ptStatus) {
                'selesai' => 'selesai',
                'kedaluwarsa', 'expired' => 'kedaluwarsa',
                default => 'menunggu',
            };
        }

        return [
            'kode' => $kode,
            'item' => $itemSummary,
            'total' => $total,
            'status_ambil' => $statusAmbil,
            'ticket' => $matchedTicket,
        ];
    }

    public function index(Request $request)
    {
        $toko = $this->resolveToko($request);
        $tokoBuka = $this->isTokoBuka($toko);

        $data = $this->buildDashboardData($toko);

        return view('mitra.dashboard', [
            'toko' => $toko,
            'tokoBuka' => $tokoBuka,
            'kpi' => $data['kpi'],
            'menunggu' => $data['menunggu'],
            'syncAwal' => [
                'kpi' => $data['kpi'],
                'menunggu' => $data['menunggu_sync'],
            ],
        ]);
    }

    public function syncDashboard(Request $request)
    {
        $toko = $this->resolveToko($request);
        $data = $this->buildDashboardData($toko);

        return response()->json([
            'tokoBuka' => $this->isTokoBuka($toko),
            'kpi' => $data['kpi'],
            'menunggu' => $data['menunggu_sync'],
        ]);
    }

    public function pesanan(Request $request)
    {
        $toko = $this->resolveToko($request);

        $tab = (string) $request->query('tab', 'menunggu');
        if (! in_array($tab, ['menunggu', 'selesai', 'kedaluwarsa'], true)) {
            $tab = 'menunggu';
        }

        $periode = (string) $request->query('periode', 'semua');
        $tanggalFilter = (string) $request->query('tanggal', '');
        $bulanFilter = (string) $request->query('bulan', '');

        $rows = collect();

        if (Schema::hasTable('orders')) {
            $query = DB::table('orders');
            if ($toko && Schema::hasColumn('orders', 'store_id')) {
                $query->where(function ($q) use ($toko) {
                    $q->where('store_id', $toko->id);
                    if (Schema::hasColumn('orders', 'tickets_payload')) {
                        $q->orWhere('tickets_payload', 'like', '%"toko_id":' . (int) $toko->id . '%');
                    }
                });
            }
            $rows = $query->orderByDesc('id')->get();
        }

        $normalized = $rows->map(function ($row) use ($toko) {
            $summary = $this->extractTicketSummary($row, $toko);
            $statusAmbil = $summary['status_ambil'];
            if (! in_array($statusAmbil, ['menunggu', 'selesai', 'kedaluwarsa'], true)) {
                $statusAmbil = 'menunggu';
            }

            $bayar = $this->resolveBayarStatus($row);

            $dibuat = ! empty($row->created_at) ? Carbon::parse($row->created_at) : now();
            $batasAmbil = $this->resolveBatasAmbilRow($row, $toko, $dibuat);
            $diambilAt = ! empty($row->diambil_at) ? Carbon::parse($row->diambil_at) : null;

            return (object) [
                'kode' => $summary['kode'],
                'pembeli' => (string) ($row->pembeli ?? $row->customer_name ?? 'Pembeli'),
                'item' => $summary['item'],
                'total' => $summary['total'],
                'bayar' => $bayar,
                'metode' => (string) ($row->metode ?? $row->payment_method ?? 'QRIS'),
                'dibuat' => $dibuat,
                'batas_ambil' => $batasAmbil,
                'status_ambil' => $statusAmbil,
                'jam_ambil' => $diambilAt ? $diambilAt->format('H:i') : null,
                'tanggal_ambil_label' => $diambilAt ? $diambilAt->translatedFormat('d M Y') : null,
                'tanggal_ambil_ymd' => $diambilAt ? $diambilAt->format('Y-m-d') : $dibuat->format('Y-m-d'),
                'tanggal_ambil_ym' => $diambilAt ? $diambilAt->format('Y-m') : $dibuat->format('Y-m'),
            ];
        });

        $validForMitra = $normalized->filter(function ($o) {
            if ($o->status_ambil === 'kedaluwarsa') {
                return true;
            }

            return $this->isBayarLunas($o->bayar);
        });

        $hitung = [
            'menunggu' => $validForMitra->where('status_ambil', 'menunggu')->count(),
            'selesai' => $validForMitra->where('status_ambil', 'selesai')->count(),
            'kedaluwarsa' => $validForMitra->where('status_ambil', 'kedaluwarsa')->count(),
        ];

        $daftar = $validForMitra->where('status_ambil', $tab);

        if ($tab === 'selesai') {
            if ($periode === 'hari_ini') {
                $today = now()->format('Y-m-d');
                $daftar = $daftar->where('tanggal_ambil_ymd', $today);
            } elseif ($periode === 'kemarin') {
                $yesterday = now()->subDay()->format('Y-m-d');
                $daftar = $daftar->where('tanggal_ambil_ymd', $yesterday);
            } elseif ($periode === '7_hari') {
                $cutoff = now()->subDays(7)->format('Y-m-d');
                $daftar = $daftar->filter(fn ($o) => $o->tanggal_ambil_ymd >= $cutoff);
            }

            if ($tanggalFilter !== '') {
                $daftar = $daftar->where('tanggal_ambil_ymd', $tanggalFilter);
            }

            if ($bulanFilter !== '') {
                $daftar = $daftar->where('tanggal_ambil_ym', $bulanFilter);
            }
        }

        $rp = static fn ($nominal) => 'Rp ' . number_format((int) $nominal, 0, ',', '.');

        return view('mitra.pesanan', [
            'tab' => $tab,
            'daftar' => $daftar->values(),
            'hitung' => $hitung,
            'rp' => $rp,
            'periode' => $periode,
            'tanggalFilter' => $tanggalFilter,
            'bulanFilter' => $bulanFilter,
        ]);
    }

    public function toggleToko(Request $request)
    {
        $toko = $this->resolveToko($request);
        $statusInput = $request->input('status');

        $bukaBaru = match ($statusInput) {
            'buka', 'aktif', '1', 1, true => true,
            'tutup', 'nonaktif', '0', 0, false => false,
            default => ! $this->isTokoBuka($toko),
        };

        if ($toko && Schema::hasTable('stores')) {
            $updates = [];
            if (Schema::hasColumn('stores', 'is_open')) {
                $updates['is_open'] = $bukaBaru;
            }
            if (Schema::hasColumn('stores', 'is_active')) {
                $updates['is_active'] = $bukaBaru;
            }
            if (! empty($updates)) {
                DB::table('stores')->where('id', $toko->id)->update($updates);
            }
        }

        $pesan = $bukaBaru ? 'Toko berhasil dibuka.' : 'Toko berhasil ditutup sementara.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'tipe' => 'success',
                'message' => $pesan,
                'tokoBuka' => $bukaBaru,
            ]);
        }

        return back()->with('success', $pesan);
    }

    public function aksi(Request $request)
    {
        $aksi = (string) $request->input('aksi', '');

        if ($aksi === 'validasi-tiket') {
            $validated = $request->validate([
                'kode' => ['required', 'string', 'max:120'],
            ]);

            $kode = $this->normalizeTicketCode($validated['kode']);
            $toko = $this->resolveToko($request);
            $ditemukan = false;
            $kodeTerdeteksi = $kode;

            if ($kode !== '' && Schema::hasTable('orders')) {
                $query = DB::table('orders')->orderByDesc('id');
                if ($toko && Schema::hasColumn('orders', 'store_id')) {
                    $query->where(function ($q) use ($toko) {
                        $q->where('store_id', $toko->id);
                        if (Schema::hasColumn('orders', 'tickets_payload')) {
                            $q->orWhere('tickets_payload', 'like', '%"toko_id":' . (int) $toko->id . '%');
                        }
                    });
                }

                $candidates = $query->limit(300)->get();
                $matchedOrder = null;
                $matchedIndex = null;

                foreach ($candidates as $row) {
                    $rowKode = $this->normalizeTicketCode((string) ($row->kode ?? $row->order_code ?? $row->order_id ?? ''));
                    if ($rowKode !== '' && $rowKode === $kode) {
                        $matchedOrder = $row;
                        $kodeTerdeteksi = $rowKode;
                        break;
                    }

                    $payload = $this->decodeTicketsPayload($row->tickets_payload ?? null);
                    foreach ($payload as $idx => $pt) {
                        $arr = is_array($pt) ? $pt : (array) $pt;
                        $ptKode = $this->normalizeTicketCode((string) ($arr['kode'] ?? ''));
                        if ($ptKode !== '' && $ptKode === $kode) {
                            $matchedOrder = $row;
                            $matchedIndex = $idx;
                            $kodeTerdeteksi = $ptKode;
                            break 2;
                        }
                    }
                }

                if ($matchedOrder) {
                    $ditemukan = true;
                    $updateData = [];

                    if (Schema::hasColumn('orders', 'status_ambil')) {
                        $updateData['status_ambil'] = 'selesai';
                    }
                    if (Schema::hasColumn('orders', 'diambil_at')) {
                        $updateData['diambil_at'] = now();
                    }

                    $payload = $this->decodeTicketsPayload($matchedOrder->tickets_payload ?? null);
                    if (! empty($payload)) {
                        $allDone = true;
                        foreach ($payload as $idx => &$pt) {
                            $arr = is_array($pt) ? $pt : (array) $pt;
                            $ptKode = $this->normalizeTicketCode((string) ($arr['kode'] ?? ''));
                            if ($matchedIndex !== null ? ($idx === $matchedIndex) : ($ptKode === $kode)) {
                                $arr['status'] = 'selesai';
                            }
                            if (($arr['status'] ?? '') !== 'selesai') {
                                $allDone = false;
                            }
                            $pt = $arr;
                        }
                        unset($pt);

                        if (Schema::hasColumn('orders', 'tickets_payload')) {
                            $updateData['tickets_payload'] = json_encode($payload);
                        }
                        if ($allDone && Schema::hasColumn('orders', 'status')) {
                            $updateData['status'] = 'selesai';
                        }
                    }

                    if (! empty($updateData)) {
                        DB::table('orders')->where('id', $matchedOrder->id)->update($updateData);
                    }
                }
            }

            $pesan = $ditemukan
                ? "Kode {$kodeTerdeteksi} terdeteksi! Pesanan sudah diambil dan ditandai selesai."
                : "Kode tiket {$kode} tidak ditemukan pada pesanan aktif toko.";
            $tipe = $ditemukan ? 'success' : 'error';

            if ($request->expectsJson() || $request->ajax()) {
                $data = $this->buildDashboardData($toko);

                return response()->json([
                    'tipe' => $tipe,
                    'message' => $pesan,
                    'kode' => $kodeTerdeteksi,
                    'sync' => [
                        'kpi' => $data['kpi'],
                        'menunggu' => $data['menunggu_sync'],
                    ],
                ], $ditemukan ? 200 : 404);
            }

            return back()->with($tipe, $pesan);
        }

        if ($aksi === 'tarik-dana') {
            $validated = $request->validate([
                'jumlah' => ['required', 'numeric', 'min:50000'],
            ]);

            $toko = $this->resolveToko($request);
            $jumlah = (int) $validated['jumlah'];

            if ($toko && Schema::hasTable('withdrawals')) {
                $insert = [];
                if (Schema::hasColumn('withdrawals', 'store_id')) {
                    $insert['store_id'] = $toko->id;
                }
                if (Schema::hasColumn('withdrawals', 'amount')) {
                    $insert['amount'] = $jumlah;
                } elseif (Schema::hasColumn('withdrawals', 'nominal')) {
                    $insert['nominal'] = $jumlah;
                }
                if (Schema::hasColumn('withdrawals', 'status')) {
                    $insert['status'] = 'menunggu';
                }
                if (Schema::hasColumn('withdrawals', 'created_at')) {
                    $insert['created_at'] = now();
                }
                if (Schema::hasColumn('withdrawals', 'updated_at')) {
                    $insert['updated_at'] = now();
                }
                if (! empty($insert)) {
                    DB::table('withdrawals')->insert($insert);
                }
            }

            return back()->with('success', 'Pengajuan penarikan dana sebesar Rp ' . number_format($jumlah, 0, ',', '.') . ' berhasil dikirim.');
        }

        if ($aksi === 'balas-ulasan') {
            $validated = $request->validate([
                'id' => ['required'],
                'balasan' => ['required', 'string', 'min:3', 'max:300'],
            ]);

            $toko = $this->resolveToko($request);
            $reviewTable = Schema::hasTable('reviews') ? 'reviews' : (Schema::hasTable('ulasan') ? 'ulasan' : null);

            if ($reviewTable) {
                $query = DB::table($reviewTable)->where('id', $validated['id']);
                if ($toko && Schema::hasColumn($reviewTable, 'store_id')) {
                    $query->where('store_id', $toko->id);
                }

                $updates = [];
                foreach (['balasan', 'reply', 'store_reply'] as $col) {
                    if (Schema::hasColumn($reviewTable, $col)) {
                        $updates[$col] = trim($validated['balasan']);
                        break;
                    }
                }
                if (Schema::hasColumn($reviewTable, 'updated_at')) {
                    $updates['updated_at'] = now();
                }
                if (! empty($updates)) {
                    $query->update($updates);
                }
            }

            return back()->with('success', 'Balasan ulasan berhasil disimpan.');
        }

        if ($aksi === 'simpan-profil') {
            $validated = $request->validate([
                'nama_toko' => ['required', 'string', 'max:80'],
                'telepon' => ['required', 'string', 'max:30'],
                'deskripsi' => ['nullable', 'string', 'max:300'],
                'alamat' => ['required', 'string', 'max:255'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'jam_buka' => ['required', 'string', 'max:10'],
                'jam_tutup' => ['required', 'string', 'max:10'],
                'pickup_mulai' => ['required', 'string', 'max:10'],
                'pickup_akhir' => ['required', 'string', 'max:10'],
                'bank' => ['required', 'string', 'max:30'],
                'no_rek' => ['required', 'string', 'max:25'],
                'atas_nama' => ['required', 'string', 'max:80'],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ]);

            $toko = $this->resolveToko($request);
            if ($toko && Schema::hasTable('stores')) {
                $map = [
                    'nama_toko' => ['name', 'nama_toko'],
                    'telepon' => ['phone', 'telepon'],
                    'deskripsi' => ['description', 'deskripsi'],
                    'alamat' => ['address', 'alamat'],
                    'latitude' => ['latitude', 'lat'],
                    'longitude' => ['longitude', 'lng'],
                    'jam_buka' => ['open_time', 'jam_buka'],
                    'jam_tutup' => ['close_time', 'jam_tutup'],
                    'pickup_mulai' => ['pickup_start', 'pickup_mulai'],
                    'pickup_akhir' => ['pickup_end', 'pickup_akhir'],
                    'bank' => ['bank_name', 'bank', 'bank_code'],
                    'no_rek' => ['account_number', 'no_rek', 'nomor_rekening', 'bank_account', 'bank_account_number', 'rekening'],
                    'atas_nama' => ['account_holder', 'atas_nama', 'bank_account_holder', 'account_name'],
                ];

                $updates = [];
                $missingBankCols = [];

                foreach ($map as $inputKey => $candidates) {
                    $matched = false;
                    foreach ($candidates as $col) {
                        if (Schema::hasColumn('stores', $col)) {
                            $value = $validated[$inputKey];
                            if ($inputKey === 'no_rek') {
                                $value = trim((string) $value);
                            }
                            $updates[$col] = $value;
                            $matched = true;
                            break;
                        }
                    }

                    if (! $matched && in_array($inputKey, ['bank', 'no_rek', 'atas_nama'], true)) {
                        $missingBankCols[] = $inputKey;
                    }
                }

                $fotoCols = array_values(array_filter(
                    ['photo', 'foto', 'image', 'avatar'],
                    fn ($col) => Schema::hasColumn('stores', $col)
                ));

                if ($request->boolean('hapus_foto')) {
                    foreach ($fotoCols as $col) {
                        $updates[$col] = null;
                    }
                } elseif ($request->hasFile('foto')) {
                    $fotoLama = $toko->photo ?? $toko->foto ?? $toko->image ?? $toko->avatar ?? null;
                    $fotoBaru = $this->uploadFotoProduk($request, $fotoLama);

                    if ($fotoBaru !== null) {
                        foreach ($fotoCols as $col) {
                            $updates[$col] = $fotoBaru;
                        }
                    }
                }

                if (Schema::hasColumn('stores', 'updated_at')) {
                    $updates['updated_at'] = now();
                }

                if (! empty($updates)) {
                    try {
                        DB::table('stores')->where('id', $toko->id)->update($updates);
                    } catch (QueryException) {
                        unset($updates['photo'], $updates['foto'], $updates['image'], $updates['avatar']);
                        if (! empty($updates)) {
                            DB::table('stores')->where('id', $toko->id)->update($updates);
                        }

                        return back()->with('error', 'Profil tersimpan, tetapi foto gagal disimpan karena ukuran kolom foto di database masih terbatas.');
                    }
                }

                if (! empty($missingBankCols)) {
                    return back()->with(
                        'error',
                        'Profil tersimpan, tetapi kolom rekening (' . implode(', ', $missingBankCols) . ') belum ada di tabel stores.'
                    );
                }
            }

            return back()->with('success', 'Profil toko berhasil diperbarui.');
        }

        return back()->with('error', 'Aksi tidak dikenali.');
    }

    public function produk(Request $request)
    {
        $toko = $this->resolveToko($request);
        $rows = collect();

        $kategoriMap = [];
        if (Schema::hasTable('categories')) {
            $nameCol = Schema::hasColumn('categories', 'name')
                ? 'name'
                : (Schema::hasColumn('categories', 'nama') ? 'nama' : null);
            if ($nameCol) {
                $kategoriMap = DB::table('categories')->pluck($nameCol, 'id')->all();
            }
        }

        $kategoriOptionsMap = [
            'roti-pastry' => 'Roti & Pastry',
            'roti-kue' => 'Roti & Kue',
            'makanan-berat' => 'Makanan Berat',
            'minuman' => 'Minuman',
            'paket-surplus' => 'Paket Surplus',
        ];

        if (Schema::hasTable('products')) {
            $query = DB::table('products');
            if ($toko && Schema::hasColumn('products', 'store_id')) {
                $query->where('store_id', $toko->id);
            }
            $rows = $query->orderByDesc('id')->get();
        }

        $now = now();

        $produk = $rows->map(function ($p) use ($toko, $kategoriMap, $kategoriOptionsMap, $now) {
            $tayangRaw = $p->tayang ?? $p->is_published ?? $p->is_active ?? $p->active ?? true;
            $tayang = filter_var($tayangRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($tayang === null) {
                $tayang = (bool) $tayangRaw;
            }

            $stok = (int) ($p->stok ?? $p->stock ?? 0);

            $fotoRaw = $p->foto ?? $p->photo ?? $p->image ?? $p->thumbnail ?? null;
            $foto = $this->resolveFotoProduk($fotoRaw);

            $batasRaw = $p->batas_ambil
                ?? $p->pickup_deadline
                ?? $p->pickup_end
                ?? ($toko->pickup_end ?? ($toko->pickup_akhir ?? '21:00'));
            $batasAmbil = $this->parseBatasCarbon($batasRaw, $now);

            $efektifRaw = $p->batas_efektif ?? null;
            $batasEfektif = $efektifRaw ? $this->parseBatasCarbon($efektifRaw, $now) : $batasAmbil->copy();

            $sisaMenit = (int) $now->diffInMinutes($batasEfektif, false);
            if ($sisaMenit <= 0) {
                $sisaLabel = 'Waktu habis';
            } elseif ($sisaMenit >= 60) {
                $jam = intdiv($sisaMenit, 60);
                $menit = $sisaMenit % 60;
                $sisaLabel = $jam . ' j ' . $menit . ' m lagi';
            } else {
                $sisaLabel = $sisaMenit . ' m lagi';
            }

            $namaProduk = (string) ($p->nama ?? $p->name ?? 'Paket Surplus');

            $rawNormal = $p->harga_normal ?? $p->original_price ?? $p->price_original ?? $p->harga_asli ?? null;
            $rawDiskon = $p->surplus_price ?? $p->harga_diskon ?? $p->discount_price ?? $p->discounted_price ?? $p->harga_jual ?? null;
            $rawPrice = $p->harga ?? $p->price ?? null;
            $rawPersen = $p->persen_diskon ?? $p->discount_percent ?? $p->diskon_persen ?? $p->diskon ?? null;

            $hargaNormal = (int) ($rawNormal ?? $rawPrice ?? $rawDiskon ?? 0);
            $hargaDiskon = $rawDiskon !== null ? (int) $rawDiskon : null;
            $persenDiskon = ($rawPersen !== null && is_numeric($rawPersen)) ? (int) round((float) $rawPersen) : null;

            if ($hargaDiskon === null && ($persenDiskon === null || $persenDiskon <= 0)) {
                if (stripos($namaProduk, 'bolen') !== false && $hargaNormal === 8000) {
                    $hargaDiskon = 5000;
                    $persenDiskon = (int) round((($hargaNormal - $hargaDiskon) / $hargaNormal) * 100);
                } elseif ($persenDiskon !== null && $persenDiskon > 0 && $hargaNormal > 0) {
                    $hargaDiskon = (int) max(0, round(($hargaNormal * (100 - $persenDiskon) / 100) / 100) * 100);
                } else {
                    $hargaDiskon = $hargaNormal;
                    $persenDiskon = 0;
                }
            } else {
                if ($hargaDiskon === null && $hargaNormal > 0 && $persenDiskon !== null) {
                    $hargaDiskon = (int) max(0, round(($hargaNormal * (100 - $persenDiskon) / 100) / 100) * 100);
                }
                if ($persenDiskon === null && $hargaNormal > 0 && $hargaDiskon !== null && $hargaDiskon < $hargaNormal) {
                    $persenDiskon = max(0, min(100, (int) round((($hargaNormal - $hargaDiskon) / $hargaNormal) * 100)));
                }
                $persenDiskon = max(0, min(100, (int) ($persenDiskon ?? 0)));
                $hargaDiskon = (int) ($hargaDiskon ?? $hargaNormal);
            }

            $kategoriId = $p->category_id ?? $p->kategori_id ?? null;
            $kategoriDariRelasi = ($kategoriId !== null && isset($kategoriMap[$kategoriId])) ? $kategoriMap[$kategoriId] : null;
            $kategoriRaw = (string) ($p->kategori ?? $p->category ?? $p->category_name ?? $kategoriDariRelasi ?? 'Paket Surplus');
            $kategoriSlug = (string) ($p->kategori_slug ?? ($kategoriId !== null ? (string) $kategoriId : Str::slug($kategoriRaw)));

            $kategoriNama = $kategoriDariRelasi
                ?? ($kategoriOptionsMap[strtolower($kategoriRaw)] ?? (str_contains($kategoriRaw, '-') && ! str_contains($kategoriRaw, ' ')
                    ? Str::title(str_replace('-', ' & ', $kategoriRaw))
                    : $kategoriRaw));

            return (object) [
                'id' => $p->id,
                'nama' => $namaProduk,
                'kategori' => $kategoriNama,
                'kategori_slug' => $kategoriSlug,
                'deskripsi' => (string) ($p->deskripsi ?? $p->description ?? ''),
                'foto' => $foto,
                'stok' => $stok,
                'tayang' => $tayang,
                'harga_normal' => $hargaNormal,
                'harga_diskon' => $hargaDiskon,
                'harga_jual' => $hargaDiskon,
                'persen_diskon' => $persenDiskon,
                'batas_ambil' => $batasAmbil,
                'batas_efektif' => $batasEfektif,
                'sisa_label' => $sisaLabel,
                'created_at' => ! empty($p->created_at) ? Carbon::parse($p->created_at) : $now,
            ];
        })->values();

        $kategoriOptions = [];
        if (! empty($kategoriMap)) {
            foreach ($kategoriMap as $id => $nama) {
                $kategoriOptions[(string) $id] = (string) $nama;
            }
        } else {
            $kategoriOptions = $kategoriOptionsMap;
        }

        $rp = static fn ($nominal) => 'Rp ' . number_format((int) $nominal, 0, ',', '.');

        return view('mitra.produk', [
            'toko' => $toko,
            'produk' => $produk,
            'kategori' => $kategoriOptions,
            'rp' => $rp,
        ]);
    }

    private function resolveFotoProduk($fotoRaw): ?string
    {
        if (empty($fotoRaw)) {
            return null;
        }

        $foto = trim((string) $fotoRaw);

        if (str_starts_with($foto, 'data:image/')) {
            return $foto;
        }

        if (preg_match('#^https?://#i', $foto)) {
            return $foto;
        }

        $clean = ltrim(str_replace('\\', '/', $foto), '/');
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }

        if (str_starts_with($clean, 'storage/') || str_starts_with($clean, 'images/') || str_starts_with($clean, 'img/')) {
            return '/' . $clean;
        }

        return '/storage/' . $clean;
    }

    private function uploadFotoProduk(Request $request, ?string $oldFoto = null): ?string
    {
        if (! $request->hasFile('foto')) {
            return $oldFoto;
        }

        $file = $request->file('foto');
        if (! $file->isValid()) {
            return $oldFoto;
        }

        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $uploadPreset = env('CLOUDINARY_UPLOAD_PRESET');
        if ($cloudName && $uploadPreset) {
            try {
                $response = Http::timeout(20)
                    ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                    ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                        'upload_preset' => $uploadPreset,
                        'folder' => 'bungkusin/products',
                    ]);

                if ($response->successful()) {
                    $url = $response->json('secure_url');
                    if (is_string($url) && $url !== '') {
                        return $url;
                    }
                }
            } catch (\Throwable) {
                // fallback ke base64 jika Cloudinary gagal
            }
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        $bytes = @file_get_contents($file->getRealPath());
        if ($bytes !== false && strlen($bytes) <= 1_500_000) {
            return 'data:' . $mime . ';base64,' . base64_encode($bytes);
        }

        return $oldFoto;
    }

    private function parseBatasCarbon($value, Carbon $reference): Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy();
        }

        $str = trim((string) $value);
        if ($str === '') {
            return $reference->copy()->setTime(21, 0, 0);
        }

        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $str)) {
            $parts = explode(':', $str);
            $jam = (int) ($parts[0] ?? 21);
            $menit = (int) ($parts[1] ?? 0);
            $detik = (int) ($parts[2] ?? 0);

            return $reference->copy()->setTime($jam, $menit, $detik);
        }

        try {
            return Carbon::parse($str);
        } catch (\Throwable) {
            return $reference->copy()->setTime(21, 0, 0);
        }
    }

    private function generateUniqueProductSlug(string $nama): string
    {
        $baseSlug = Str::slug($nama);
        if ($baseSlug === '') {
            $baseSlug = 'produk';
        }

        $slug = $baseSlug . '-' . Str::lower(Str::random(6));

        while (DB::table('products')->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . Str::lower(Str::random(8));
        }

        return $slug;
    }

    public function produkStore(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'stok' => ['required', 'integer', 'min:0', 'max:500'],
            'harga_normal' => ['required', 'numeric', 'min:0'],
            'persen_diskon' => ['nullable', 'integer', 'min:0', 'max:100'],
            'batas_ambil' => ['nullable', 'date'],
            'tayang' => ['nullable'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! Schema::hasTable('products')) {
            return back()->with('error', 'Tabel produk belum tersedia.');
        }

        $toko = $this->resolveToko($request);
        $hargaNormal = (int) $validated['harga_normal'];
        $persen = (int) ($validated['persen_diskon'] ?? 0);
        $hargaDiskon = (int) max(0, round(($hargaNormal * (100 - $persen) / 100) / 100) * 100);
        $fotoValue = $this->uploadFotoProduk($request);
        $slugValue = Schema::hasColumn('products', 'slug')
            ? $this->generateUniqueProductSlug($validated['nama'])
            : null;
        $batasAmbil = ! empty($validated['batas_ambil'])
            ? Carbon::parse($validated['batas_ambil'])
            : now()->setTime(21, 0, 0);

        $insert = [];
        $candidates = [
            'store_id' => $toko->id ?? null,
            'name' => $validated['nama'],
            'nama' => $validated['nama'],
            'slug' => $slugValue,
            'category' => $validated['kategori'] ?? null,
            'kategori' => $validated['kategori'] ?? null,
            'stock' => (int) $validated['stok'],
            'stok' => (int) $validated['stok'],
            'price' => $hargaDiskon,
            'harga' => $hargaDiskon,
            'original_price' => $hargaNormal,
            'harga_normal' => $hargaNormal,
            'surplus_price' => $hargaDiskon,
            'discount_price' => $hargaDiskon,
            'harga_diskon' => $hargaDiskon,
            'discount_percentage' => $persen,
            'discount_percent' => $persen,
            'persen_diskon' => $persen,
            'photo' => $fotoValue,
            'foto' => $fotoValue,
            'image' => $fotoValue,
            'pickup_deadline' => $batasAmbil->format('Y-m-d H:i:s'),
            'batas_ambil' => $batasAmbil->format('Y-m-d H:i:s'),
            'pickup_end' => $batasAmbil->format('H:i:s'),
            'is_published' => $request->boolean('tayang', true),
            'tayang' => $request->boolean('tayang', true),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        foreach ($candidates as $col => $val) {
            if ($val !== null && Schema::hasColumn('products', $col)) {
                $insert[$col] = $val;
            }
        }

        if (! empty($insert)) {
            DB::table('products')->insert($insert);
        }

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function produkUpdate(Request $request, $product)
    {
        if (! Schema::hasTable('products')) {
            return back()->with('error', 'Tabel produk belum tersedia.');
        }

        $toko = $this->resolveToko($request);
        $query = DB::table('products')->where('id', $product);
        if ($toko && Schema::hasColumn('products', 'store_id')) {
            $query->where('store_id', $toko->id);
        }

        $existing = $query->first();
        if (! $existing) {
            return back()->with('error', 'Produk tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama' => ['nullable', 'string', 'max:80'],
            'name' => ['nullable', 'string', 'max:80'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:80'],
            'stok' => ['nullable', 'integer', 'min:0', 'max:500'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:500'],
            'harga_normal' => ['nullable', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'persen_diskon' => ['nullable', 'integer', 'min:0', 'max:100'],
            'discount_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'batas_ambil' => ['nullable', 'string', 'max:40'],
            'pickup_deadline' => ['nullable', 'string', 'max:40'],
            'tayang' => ['nullable'],
            'is_published' => ['nullable'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $nama = trim((string) ($validated['nama'] ?? $validated['name'] ?? ($existing->name ?? $existing->nama ?? '')));
        $kategori = $validated['kategori'] ?? $validated['category'] ?? null;
        $stok = $validated['stok'] ?? $validated['stock'] ?? null;

        $hargaNormalRaw = $validated['harga_normal'] ?? $validated['original_price'] ?? null;
        $hargaNormal = $hargaNormalRaw !== null
            ? (int) $hargaNormalRaw
            : (int) ($existing->original_price ?? $existing->harga_normal ?? $existing->price ?? 0);

        $persenRaw = $validated['persen_diskon'] ?? $validated['discount_percentage'] ?? null;
        $persen = $persenRaw !== null
            ? (int) $persenRaw
            : (int) ($existing->discount_percentage ?? $existing->persen_diskon ?? 0);

        $hargaDiskon = (int) max(0, round(($hargaNormal * (100 - $persen) / 100) / 100) * 100);

        $batasRaw = $validated['batas_ambil'] ?? $validated['pickup_deadline'] ?? null;
        $batasCarbon = null;
        if ($batasRaw !== null && trim((string) $batasRaw) !== '') {
            $ref = ! empty($existing->pickup_deadline)
                ? Carbon::parse($existing->pickup_deadline)
                : now();
            $batasCarbon = $this->parseBatasCarbon($batasRaw, $ref);
        }

        $oldFoto = $existing->photo ?? $existing->foto ?? $existing->image ?? null;
        $fotoValue = $this->uploadFotoProduk($request, $oldFoto);

        $tayangInput = $validated['tayang'] ?? $validated['is_published'] ?? null;
        $tayangBool = $tayangInput !== null ? filter_var($tayangInput, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
        if ($tayangInput !== null && $tayangBool === null) {
            $tayangBool = (bool) $tayangInput;
        }

        $candidates = [
            'name' => $nama !== '' ? $nama : null,
            'nama' => $nama !== '' ? $nama : null,
            'category' => $kategori,
            'kategori' => $kategori,
            'stock' => $stok !== null ? (int) $stok : null,
            'stok' => $stok !== null ? (int) $stok : null,
            'price' => $hargaNormalRaw !== null || $persenRaw !== null ? $hargaDiskon : null,
            'harga' => $hargaNormalRaw !== null || $persenRaw !== null ? $hargaDiskon : null,
            'original_price' => $hargaNormalRaw !== null ? $hargaNormal : null,
            'harga_normal' => $hargaNormalRaw !== null ? $hargaNormal : null,
            'surplus_price' => $hargaNormalRaw !== null || $persenRaw !== null ? $hargaDiskon : null,
            'discount_price' => $hargaNormalRaw !== null || $persenRaw !== null ? $hargaDiskon : null,
            'harga_diskon' => $hargaNormalRaw !== null || $persenRaw !== null ? $hargaDiskon : null,
            'discount_percentage' => $persenRaw !== null ? $persen : null,
            'discount_percent' => $persenRaw !== null ? $persen : null,
            'persen_diskon' => $persenRaw !== null ? $persen : null,
            'photo' => $request->hasFile('foto') ? $fotoValue : null,
            'foto' => $request->hasFile('foto') ? $fotoValue : null,
            'image' => $request->hasFile('foto') ? $fotoValue : null,
            'pickup_deadline' => $batasCarbon ? $batasCarbon->format('Y-m-d H:i:s') : null,
            'batas_ambil' => $batasCarbon ? $batasCarbon->format('Y-m-d H:i:s') : null,
            'pickup_end' => $batasCarbon ? $batasCarbon->format('H:i:s') : null,
            'is_published' => $tayangBool,
            'tayang' => $tayangBool,
            'updated_at' => now(),
        ];

        $updates = [];
        foreach ($candidates as $col => $val) {
            if ($val !== null && Schema::hasColumn('products', $col)) {
                $updates[$col] = $val;
            }
        }

        if (! empty($updates)) {
            $query->update($updates);
        }

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function produkDestroy(Request $request, $product)
    {
        if (! Schema::hasTable('products')) {
            return back()->with('error', 'Tabel produk belum tersedia.');
        }

        $toko = $this->resolveToko($request);
        $query = DB::table('products')->where('id', $product);

        if ($toko && Schema::hasColumn('products', 'store_id')) {
            $query->where('store_id', $toko->id);
        }

        try {
            $deleted = $query->delete();
        } catch (\Throwable) {
            return back()->with('error', 'Produk tidak dapat dihapus karena masih terkait dengan data pesanan.');
        }

        if ($deleted > 0) {
            return back()->with('success', 'Produk berhasil dihapus.');
        }

        return back()->with('error', 'Produk tidak ditemukan atau gagal dihapus.');
    }

    public function produkStok(Request $request, $product)
    {
        if (! Schema::hasTable('products')) {
            return back()->with('error', 'Tabel produk belum tersedia.');
        }

        $toko = $this->resolveToko($request);
        $query = DB::table('products')->where('id', $product);
        if ($toko && Schema::hasColumn('products', 'store_id')) {
            $query->where('store_id', $toko->id);
        }

        $existing = $query->first();
        if (! $existing) {
            return back()->with('error', 'Produk tidak ditemukan.');
        }

        $current = (int) ($existing->stock ?? $existing->stok ?? 0);
        if ($request->has('stok') || $request->has('stock')) {
            $newStock = max(0, (int) $request->input('stok', $request->input('stock')));
        } else {
            $arah = strtolower((string) $request->input('arah', ''));
            if ($arah === 'tambah' || $arah === 'plus' || $arah === 'inc') {
                $delta = 1;
            } elseif ($arah === 'kurang' || $arah === 'minus' || $arah === 'dec') {
                $delta = -1;
            } else {
                $delta = (int) $request->input('delta', 0);
            }
            $newStock = max(0, $current + $delta);
        }

        $updates = [];
        foreach (['stock', 'stok'] as $col) {
            if (Schema::hasColumn('products', $col)) {
                $updates[$col] = $newStock;
            }
        }
        if (Schema::hasColumn('products', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        if (! empty($updates)) {
            $query->update($updates);
        }

        return back()->with('success', 'Stok produk berhasil diperbarui.');
    }

    public function produkTayang(Request $request, $product)
    {
        if (! Schema::hasTable('products')) {
            return back()->with('error', 'Tabel produk belum tersedia.');
        }

        $toko = $this->resolveToko($request);
        $query = DB::table('products')->where('id', $product);
        if ($toko && Schema::hasColumn('products', 'store_id')) {
            $query->where('store_id', $toko->id);
        }

        $existing = $query->first();
        if (! $existing) {
            return back()->with('error', 'Produk tidak ditemukan.');
        }

        $currentRaw = $existing->is_published ?? $existing->tayang ?? $existing->is_active ?? true;
        $current = filter_var($currentRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $currentRaw;

        if ($request->has('tayang') || $request->has('is_published')) {
            $raw = $request->input('tayang', $request->input('is_published'));
            $next = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $next = $next !== null ? $next : (bool) $raw;
        } else {
            $next = ! $current;
        }

        $updates = [];
        foreach (['is_published', 'tayang'] as $col) {
            if (Schema::hasColumn('products', $col)) {
                $updates[$col] = $next;
            }
        }
        if (Schema::hasColumn('products', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        if (! empty($updates)) {
            $query->update($updates);
        }

        return back()->with('success', 'Status tayang produk berhasil diperbarui.');
    }

    public function keuangan(Request $request)
    {
        $toko = $this->resolveToko($request);
        $user = $request->user();

        $orders = collect();
        if (Schema::hasTable('orders')) {
            $query = DB::table('orders');
            if ($toko && Schema::hasColumn('orders', 'store_id')) {
                $query->where('store_id', $toko->id);
            }
            $orders = $query->orderByDesc('id')->get();
        }

        $komisiPersen = 10;
        $minWithdraw = 50000;

        $paidOrders = $orders->filter(fn ($r) => $this->isBayarLunas($this->resolveBayarStatus($r)));

        $totalKotor = $paidOrders->sum(fn ($r) => (int) ($r->total ?? $r->total_amount ?? 0));
        $totalKomisi = (int) round($totalKotor * ($komisiPersen / 100));
        $totalBersih = max(0, $totalKotor - $totalKomisi);

        $tertahan = $paidOrders->filter(function ($r) {
            $status = (string) ($r->status_ambil ?? $r->pickup_status ?? 'menunggu');

            return $status === 'menunggu';
        })->sum(function ($r) use ($komisiPersen) {
            $kotor = (int) ($r->total ?? $r->total_amount ?? 0);

            return (int) round($kotor * (1 - ($komisiPersen / 100)));
        });

        $wdRows = collect();
        if (Schema::hasTable('withdrawals')) {
            $wdQuery = DB::table('withdrawals');
            if ($toko && Schema::hasColumn('withdrawals', 'store_id')) {
                $wdQuery->where('store_id', $toko->id);
            }
            $wdRows = $wdQuery->orderByDesc('id')->get();
        }

        $withdraw = $wdRows->map(function ($w) use ($toko) {
            $statusRaw = strtolower((string) ($w->status ?? 'menunggu'));
            $status = match ($statusRaw) {
                'berhasil', 'approved', 'paid', 'settlement', 'success' => 'berhasil',
                'ditolak', 'rejected', 'failed', 'cancel' => 'ditolak',
                default => 'menunggu',
            };

            $bank = (string) ($w->bank_name ?? $w->bank ?? ($toko->bank_name ?? $toko->bank ?? 'BNI'));
            $noRek = (string) ($w->account_number ?? $w->no_rek ?? ($toko->account_number ?? $toko->no_rek ?? '0000'));
            $tujuan = (string) ($w->destination ?? ($bank . ' •••• ' . substr($noRek, -4)));

            return (object) [
                'tanggal' => ! empty($w->created_at) ? Carbon::parse($w->created_at) : now(),
                'tujuan' => $tujuan,
                'jumlah' => (int) ($w->amount ?? $w->nominal ?? 0),
                'status' => $status,
            ];
        });

        $dicairkan = (int) $withdraw
            ->whereIn('status', ['berhasil', 'menunggu'])
            ->sum('jumlah');

        $saldo = max(0, $totalBersih - $tertahan - $dicairkan);

        $ringkas = (object) [
            'kotor' => $totalKotor,
            'komisi' => $totalKomisi,
            'bersih' => $totalBersih,
            'tertahan' => $tertahan,
            'dicairkan' => $dicairkan,
            'saldo' => $saldo,
        ];

        $profil = (object) [
            'bank' => (string) ($toko->bank_name ?? $toko->bank ?? 'BNI'),
            'no_rek' => (string) ($toko->account_number ?? $toko->no_rek ?? '00000000'),
            'atas_nama' => (string) ($toko->account_holder ?? $toko->atas_nama ?? ($toko->name ?? ($user->name ?? 'Mitra BungkusIn'))),
        ];

        $riwayat = $paidOrders->map(function ($r) use ($komisiPersen) {
            $statusAmbil = (string) ($r->status_ambil ?? $r->pickup_status ?? 'menunggu');

            $status = $statusAmbil === 'selesai'
                ? 'tersedia'
                : 'tertahan';

            $kotor = (int) ($r->total ?? $r->total_amount ?? 0);
            $komisiOrder = (int) round($kotor * ($komisiPersen / 100));

            return (object) [
                'tanggal' => ! empty($r->created_at) ? Carbon::parse($r->created_at) : now(),
                'kode' => (string) ($r->kode ?? $r->order_code ?? ('BKS-' . $r->id)),
                'kotor' => $kotor,
                'komisi' => $komisiOrder,
                'bersih' => max(0, $kotor - $komisiOrder),
                'status' => $status,
            ];
        });

        $rp = static fn ($nominal) => 'Rp ' . number_format((int) $nominal, 0, ',', '.');

        return view('mitra.keuangan', [
            'toko' => $toko,
            'ringkas' => $ringkas,
            'komisi' => $komisiPersen,
            'saldo' => $saldo,
            'minWithdraw' => $minWithdraw,
            'profil' => $profil,
            'withdraw' => $withdraw,
            'riwayat' => $riwayat,
            'rp' => $rp,
        ]);
    }

    public function ulasan(Request $request)
    {
        $toko = $this->resolveToko($request);
        $rows = collect();

        $reviewTable = Schema::hasTable('reviews') ? 'reviews' : (Schema::hasTable('ulasan') ? 'ulasan' : null);
        if ($reviewTable) {
            $query = DB::table($reviewTable);
            if ($toko && Schema::hasColumn($reviewTable, 'store_id')) {
                $query->where('store_id', $toko->id);
            }
            $rows = $query->orderByDesc('id')->get();
        }

        $ulasan = $rows->map(function ($r) {
            $rating = max(1, min(5, (int) ($r->rating ?? $r->bintang ?? 5)));
            $balasan = $r->balasan ?? $r->reply ?? $r->store_reply ?? null;

            return (object) [
                'id' => $r->id,
                'pembeli' => (string) ($r->pembeli ?? $r->customer_name ?? $r->nama ?? 'Pembeli'),
                'produk' => (string) ($r->produk ?? $r->product_name ?? $r->item ?? 'Paket Surplus'),
                'rating' => $rating,
                'komentar' => (string) ($r->komentar ?? $r->comment ?? $r->ulasan ?? ''),
                'balasan' => $balasan !== '' ? $balasan : null,
                'tanggal' => ! empty($r->created_at) ? Carbon::parse($r->created_at) : now(),
            ];
        })->values();

        $distribusi = [
            5 => $ulasan->where('rating', 5)->count(),
            4 => $ulasan->where('rating', 4)->count(),
            3 => $ulasan->where('rating', 3)->count(),
            2 => $ulasan->where('rating', 2)->count(),
            1 => $ulasan->where('rating', 1)->count(),
        ];

        $rata = $ulasan->count() > 0 ? round($ulasan->avg('rating'), 1) : 0.0;

        return view('mitra.ulasan', [
            'toko' => $toko,
            'ulasan' => $ulasan,
            'rata' => $rata,
            'distribusi' => $distribusi,
        ]);
    }

    public function profil(Request $request)
    {
        $toko = $this->resolveToko($request);
        $user = $request->user();

        $fotoRaw = $toko->photo ?? $toko->foto ?? $toko->image ?? $toko->avatar ?? null;
        $fotoUrl = $this->resolveFotoProduk($fotoRaw);

        $verifikasiRaw = strtolower((string) ($toko->verification_status ?? $toko->status_verifikasi ?? ($toko->is_verified ?? false ? 'approved' : 'pending')));
        $verifikasi = in_array($verifikasiRaw, ['approved', 'verified', 'aktif', 'active', '1'], true)
            ? 'approved'
            : 'pending';

        $profil = (object) [
            'verifikasi' => $verifikasi,
            'foto' => $fotoUrl,
            'nama_toko' => (string) ($toko->name ?? $toko->nama_toko ?? 'Toko Mitra'),
            'telepon' => (string) ($toko->phone ?? $toko->telepon ?? ($user->phone ?? '')),
            'deskripsi' => (string) ($toko->description ?? $toko->deskripsi ?? ''),
            'alamat' => (string) ($toko->address ?? $toko->alamat ?? ''),
            'latitude' => (string) ($toko->latitude ?? $toko->lat ?? ''),
            'longitude' => (string) ($toko->longitude ?? $toko->lng ?? ''),
            'jam_buka' => (string) ($toko->open_time ?? $toko->jam_buka ?? '08:00'),
            'jam_tutup' => (string) ($toko->close_time ?? $toko->jam_tutup ?? '21:00'),
            'pickup_mulai' => (string) ($toko->pickup_start ?? $toko->pickup_mulai ?? '19:00'),
            'pickup_akhir' => (string) ($toko->pickup_end ?? $toko->pickup_akhir ?? '21:00'),
            'bank' => (string) ($toko->bank_name ?? $toko->bank ?? $toko->bank_code ?? 'BNI'),
            'no_rek' => (string) ($toko->account_number ?? $toko->no_rek ?? $toko->nomor_rekening ?? $toko->bank_account ?? $toko->bank_account_number ?? $toko->rekening ?? ''),
            'atas_nama' => (string) ($toko->account_holder ?? $toko->atas_nama ?? $toko->bank_account_holder ?? $toko->account_name ?? ($user->name ?? '')),
        ];

        $bank = ['BCA', 'BNI', 'BRI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Bank Nagari'];

        return view('mitra.profil', [
            'toko' => $toko,
            'profil' => $profil,
            'bank' => $bank,
        ]);
    }

    private function resolveToko(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        if (method_exists($user, 'store') && $user->store) {
            return $user->store;
        }

        if (method_exists($user, 'toko') && $user->toko) {
            return $user->toko;
        }

        if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'user_id')) {
            return DB::table('stores')->where('user_id', $user->id)->first();
        }

        return null;
    }

    private function isTokoBuka($toko): bool
    {
        if (! $toko) {
            return false;
        }

        if (isset($toko->is_open)) {
            return (bool) $toko->is_open;
        }

        if (isset($toko->is_active)) {
            return (bool) $toko->is_active;
        }

        return false;
    }

    private function buildDashboardData($toko): array
    {
        $orders = collect();
        if (Schema::hasTable('orders')) {
            $query = DB::table('orders');
            if ($toko && Schema::hasColumn('orders', 'store_id')) {
                $query->where(function ($q) use ($toko) {
                    $q->where('store_id', $toko->id);
                    if (Schema::hasColumn('orders', 'tickets_payload')) {
                        $q->orWhere('tickets_payload', 'like', '%"toko_id":' . (int) $toko->id . '%');
                    }
                });
            }
            $orders = $query->orderByDesc('id')->get();
        }

        $today = now()->format('Y-m-d');
        $selesaiHariIni = $orders->filter(function ($r) use ($today, $toko) {
            $summary = $this->extractTicketSummary($r, $toko);
            $status = $summary['status_ambil'];
            $tgl = ! empty($r->diambil_at) ? Carbon::parse($r->diambil_at)->format('Y-m-d') : '';

            return $status === 'selesai'
                && $tgl === $today
                && $this->isBayarLunas($this->resolveBayarStatus($r));
        });

        $menungguRows = $orders->filter(function ($r) use ($toko) {
            $summary = $this->extractTicketSummary($r, $toko);
            $status = $summary['status_ambil'];
            $bayar = $this->resolveBayarStatus($r);

            return $status === 'menunggu' && $this->isBayarLunas($bayar);
        })->values();

        $pendapatanKotor = $selesaiHariIni->sum(fn ($r) => (int) ($r->total ?? $r->total_amount ?? 0));
        $pendapatanBersih = (int) round($pendapatanKotor * 0.9);

        $stokAktif = 0;
        if (Schema::hasTable('products')) {
            $pQuery = DB::table('products');
            if ($toko && Schema::hasColumn('products', 'store_id')) {
                $pQuery->where('store_id', $toko->id);
            }
            $colStok = Schema::hasColumn('products', 'stock') ? 'stock' : (Schema::hasColumn('products', 'stok') ? 'stok' : null);
            if ($colStok) {
                $stokAktif = (int) $pQuery->sum($colStok);
            }
        }

        $kpi = [
            (object) [
                'key' => 'terjual',
                'label' => 'Porsi Terjual Hari Ini',
                'nilai' => $selesaiHariIni->count(),
                'satuan' => 'porsi',
                'catatan' => $selesaiHariIni->count() . ' pesanan selesai hari ini',
            ],
            (object) [
                'key' => 'menunggu',
                'label' => 'Menunggu Diambil',
                'nilai' => $menungguRows->count(),
                'satuan' => 'pesanan',
                'catatan' => 'Siap diserahkan ke pembeli',
            ],
            (object) [
                'key' => 'pendapatan',
                'label' => 'Pendapatan Bersih Hari Ini',
                'nilai' => 'Rp ' . number_format($pendapatanBersih, 0, ',', '.'),
                'satuan' => '',
                'catatan' => 'Setelah komisi platform 10%',
            ],
            (object) [
                'key' => 'stok',
                'label' => 'Sisa Stok Aktif',
                'nilai' => $stokAktif,
                'satuan' => 'porsi',
                'catatan' => 'Stok tersinkron dengan katalog',
            ],
        ];

        $menunggu = $menungguRows->map(function ($r) use ($toko) {
            $summary = $this->extractTicketSummary($r, $toko);
            $dibuat = ! empty($r->created_at) ? Carbon::parse($r->created_at) : now();
            $batas = $this->resolveBatasAmbilRow($r, $toko, $dibuat)->format('H:i');

            return (object) [
                'kode' => $summary['kode'],
                'pembeli' => (string) ($r->pembeli ?? $r->customer_name ?? 'Pembeli'),
                'item' => $summary['item'],
                'batas_ambil' => $batas,
                'metode' => (string) ($r->metode ?? $r->payment_method ?? 'QRIS'),
            ];
        });

        $menungguSync = $menunggu->map(fn ($r) => (array) $r)->values()->all();

        return [
            'kpi' => $kpi,
            'menunggu' => $menunggu,
            'menunggu_sync' => $menungguSync,
        ];
    }
}