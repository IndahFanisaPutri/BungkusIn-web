public function pesanan(Request $request)
    {
        $user = $request->user();
        $toko = null;

        if ($user) {
            if (method_exists($user, 'store') && $user->store) {
                $toko = $user->store;
            } elseif (method_exists($user, 'toko') && $user->toko) {
                $toko = $user->toko;
            } elseif (class_exists(\App\Models\Store::class) && Schema::hasTable('stores') && Schema::hasColumn('stores', 'user_id')) {
                $toko = \App\Models\Store::where('user_id', $user->id)->first();
            }
        }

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
                $query->where('store_id', $toko->id);
            }
            $rows = $query->orderByDesc('id')->get();
        }

        $normalized = $rows->map(function ($row) {
            $statusAmbil = (string) ($row->status_ambil ?? $row->pickup_status ?? 'menunggu');
            if (! in_array($statusAmbil, ['menunggu', 'selesai', 'kedaluwarsa'], true)) {
                $statusAmbil = 'menunggu';
            }

            $bayar = strtolower((string) ($row->bayar ?? $row->payment_status ?? 'settlement'));
            if (! in_array($bayar, ['settlement', 'pending', 'expire'], true)) {
                $bayar = $bayar === 'paid' ? 'settlement' : 'pending';
            }

            $dibuat = ! empty($row->created_at) ? Carbon::parse($row->created_at) : now();
            $batasAmbil = ! empty($row->batas_ambil) ? Carbon::parse($row->batas_ambil) : $dibuat->copy()->addHours(2);
            $diambilAt = ! empty($row->diambil_at) ? Carbon::parse($row->diambil_at) : null;

            return (object) [
                'kode' => (string) ($row->kode ?? $row->order_code ?? ('BKS-' . $row->id)),
                'pembeli' => (string) ($row->pembeli ?? $row->customer_name ?? 'Pembeli'),
                'item' => (string) ($row->item ?? $row->items_summary ?? 'Paket Surplus'),
                'total' => (int) ($row->total ?? $row->total_amount ?? 0),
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

        $hitung = [
            'menunggu' => $normalized->where('status_ambil', 'menunggu')->count(),
            'selesai' => $normalized->where('status_ambil', 'selesai')->count(),
            'kedaluwarsa' => $normalized->where('status_ambil', 'kedaluwarsa')->count(),
        ];

        $daftar = $normalized->where('status_ambil', $tab);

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
