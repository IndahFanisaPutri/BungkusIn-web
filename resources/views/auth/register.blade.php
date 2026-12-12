<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar — BungkusIn</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        #merchant-map {
            height: 260px;
            width: 100%;
            min-height: 260px;
            border-radius: 16px;
            z-index: 1;
        }
        .leaflet-container {
            font-family: inherit;
            background: #f5f5f4;
        }
    </style>
</head>
<body class="relative min-h-screen bg-[#FAF8F3] flex items-center justify-center px-4 py-12 text-stone-800 antialiased overflow-x-hidden">

    <!-- ILUSTRASI BACKGROUND KIRI -->
    <svg class="absolute bottom-0 left-0 w-80 sm:w-96 text-orange-200/50 pointer-events-none -z-0" viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M 20 280 C 20 180, 120 180, 120 280 Z" />
        <path d="M 35 230 C 50 210, 90 210, 105 230" />
        <path d="M 40 250 C 55 235, 85 235, 100 250" />
        <path d="M 120 280 L 120 200 L 130 180 L 130 150 L 170 150 L 170 180 L 180 200 L 180 280 Z" />
        <path d="M 125 150 C 125 140, 175 140, 175 150" />
    </svg>

    <!-- ILUSTRASI BACKGROUND KANAN -->
    <svg class="absolute bottom-0 right-0 w-80 sm:w-96 text-orange-200/50 pointer-events-none -z-0" viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="2.5">
        <circle cx="200" cy="220" r="45" />
        <path d="M 170 220 Q 200 190 230 220" />
        <circle cx="260" cy="230" r="35" />
        <circle cx="260" cy="230" r="10" />
        <circle cx="150" cy="260" r="25" />
        <path d="M 135 260 Q 150 250 165 260" />
    </svg>

    @php
        $input = 'w-full rounded-xl border border-stone-200 bg-[#FAF8F5] px-4 py-2.5 text-sm placeholder-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 transition';
        $selectedRole = old('role', 'customer');
    @endphp

    <!-- MAIN CONTAINER -->
    <div class="relative z-10 w-full max-w-lg my-auto">

        <!-- CARD FORM -->
        <div class="bg-white rounded-3xl shadow-xl shadow-stone-200/50 border border-stone-100 p-8 sm:p-9">

            <!-- BRAND LOGO -->
            <div class="text-center mb-1">
                <a href="{{ url('/') }}" class="inline-block">
                    <span class="text-3xl font-black tracking-tight text-stone-900">Bungkus<span class="text-[#FF4F00]">In</span></span>
                </a>
            </div>

            <p class="text-center text-xs text-stone-500 mb-6 font-medium">Kurangi sampah makanan &amp; hemat hingga 70%.</p>

            @if ($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-600">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.process') }}" class="space-y-4">
                @csrf

                <!-- ROLE SELECTION -->
                <div>
                    <label class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1.5">Daftar Sebagai</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="customer" class="peer sr-only" {{ $selectedRole === 'customer' ? 'checked' : '' }}>
                            <div class="rounded-xl border border-stone-200 p-3 text-center transition peer-checked:border-orange-500 peer-checked:bg-orange-50/50 peer-checked:ring-1 peer-checked:ring-orange-500 hover:border-orange-300">
                                <div class="text-xl">🛍️</div>
                                <div class="mt-0.5 text-xs font-bold text-stone-800">Pembeli</div>
                                <div class="text-[10px] text-stone-400">Berburu makanan</div>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="merchant" class="peer sr-only" {{ $selectedRole === 'merchant' ? 'checked' : '' }}>
                            <div class="rounded-xl border border-stone-200 p-3 text-center transition peer-checked:border-orange-500 peer-checked:bg-orange-50/50 peer-checked:ring-1 peer-checked:ring-orange-500 hover:border-orange-300">
                                <div class="text-xl">🏪</div>
                                <div class="mt-0.5 text-xs font-bold text-stone-800">Penjual</div>
                                <div class="text-[10px] text-stone-400">Jual makanan sisa</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- NAMA LENGKAP -->
                <div>
                    <label for="name" class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Nama Anda" class="{{ $input }}">
                </div>

                <!-- EMAIL & NO HP -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="email" class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="phone" class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1">No. HP <span class="text-stone-300 font-normal text-[9px]">(opsional)</span></label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="08xxxxxxxxxx" class="{{ $input }}">
                    </div>
                </div>

                <!-- FIELD PENJUAL (MERCHANT) -->
                <div id="merchant-fields" class="{{ $selectedRole === 'merchant' ? '' : 'hidden' }} space-y-3 rounded-xl bg-orange-50/50 border border-orange-200/60 p-3.5">
                    <div>
                        <label for="store_name" class="block text-[11px] font-bold tracking-wider text-orange-900 uppercase mb-1">Nama Toko <span class="text-red-500">*</span></label>
                        <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}" placeholder="Contoh: Roti Bahagia Bakery" class="{{ $input }}">
                    </div>

                    <div>
                        <label for="address" class="block text-[11px] font-bold tracking-wider text-orange-900 uppercase mb-1">Alamat Toko <span class="text-red-500">*</span></label>
                        <textarea id="address" name="address" rows="2" placeholder="Alamat lengkap toko" class="{{ $input }}">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label for="google_maps_url" class="block text-[11px] font-bold tracking-wider text-orange-900 uppercase mb-1">
                            Tautan Google Maps <span class="text-stone-400 font-normal normal-case">(opsional — format URL https://...)</span>
                        </label>
                        <input id="google_maps_url" type="url" name="google_maps_url" value="{{ old('google_maps_url') }}" placeholder="https://maps.google.com/?q=-0.9471,100.4172" class="{{ $input }}">
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label class="block text-[11px] font-bold tracking-wider text-orange-900 uppercase">
                                Titik Lokasi Toko di Peta <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <a id="link-google-maps"
                                   href="https://www.google.com/maps?q=-0.9471,100.4172"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 rounded-full border border-orange-300 bg-white px-2.5 py-1 text-[11px] font-bold text-orange-700 transition hover:bg-orange-50">
                                    <span>🗺️</span>
                                    <span>Google Maps</span>
                                </a>
                                <button type="button"
                                        id="btn-lokasi-toko"
                                        class="inline-flex items-center gap-1 rounded-full bg-orange-600 px-3 py-1 text-[11px] font-bold text-white shadow-2xs transition hover:bg-orange-700">
                                    <span>📍</span>
                                    <span>Lokasi Saya</span>
                                </button>
                            </div>
                        </div>

                        <!-- PENCARIAN NAMA TOKO / LOKASI DI PETA -->
                        <div class="mb-2">
                            <label for="map-search-input" class="block text-[10px] font-bold uppercase tracking-wider text-stone-500 mb-1">
                                Cari Nama Toko / Tempat / Jalan di Peta
                            </label>
                            <div class="flex gap-2">
                                <input id="map-search-input"
                                       type="text"
                                       placeholder="Ketik nama toko atau lokasi, lalu klik Cari..."
                                       class="{{ $input }} py-2 text-xs">
                                <button type="button"
                                        id="btn-cari-lokasi"
                                        class="shrink-0 rounded-xl bg-stone-800 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-stone-900">
                                    Cari
                                </button>
                            </div>
                            <div id="map-search-results" class="mt-1.5 hidden max-h-36 overflow-y-auto rounded-xl border border-stone-200 bg-white divide-y divide-stone-100 text-xs shadow-xs"></div>
                        </div>

                        <p class="text-[11px] text-stone-600 mb-2">
                            Cari nama toko di atas, klik langsung pada peta, atau <strong>geser pin</strong> ke titik lokasi toko Anda.
                        </p>

                        <!-- PETA LANGSUNG TAMPIL DENGAN PIN BISA DIGESER -->
                        <div id="merchant-map" class="border border-stone-200 shadow-2xs"></div>

                        <div class="grid grid-cols-2 gap-2.5 mt-2.5">
                            <div>
                                <label for="latitude" class="block text-[10px] font-bold uppercase text-stone-500 mb-0.5">Latitude *</label>
                                <input id="latitude" type="text" name="latitude" value="{{ old('latitude') }}" readonly placeholder="-0.9471000" class="{{ $input }} bg-stone-100/80 text-xs font-mono">
                            </div>
                            <div>
                                <label for="longitude" class="block text-[10px] font-bold uppercase text-stone-500 mb-0.5">Longitude *</label>
                                <input id="longitude" type="text" name="longitude" value="{{ old('longitude') }}" readonly placeholder="100.4172000" class="{{ $input }} bg-stone-100/80 text-xs font-mono">
                            </div>
                        </div>

                        <p id="map-status" class="mt-1.5 text-[11px] font-medium text-stone-600">
                            @if (old('latitude') && old('longitude'))
                                Titik lokasi toko terpilih: {{ old('latitude') }}, {{ old('longitude') }} (bisa digeser di peta)
                            @else
                                Belum ada titik lokasi dipilih — cari nama toko, klik peta, geser pin, atau tekan "Lokasi Saya".
                            @endif
                        </p>
                    </div>
                </div>

                <!-- PASSWORD & KONFIRMASI -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1">Kata Sandi</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold tracking-wider text-stone-500 uppercase mb-1">Konfirmasi Sandi</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" class="{{ $input }}">
                    </div>
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit"
                        class="w-full mt-2 rounded-2xl bg-[#FF4F00] hover:bg-orange-600 active:scale-[.98] text-white font-bold py-3 text-sm shadow-md shadow-orange-500/30 transition duration-150">
                    Daftar Sekarang
                </button>
            </form>

            <!-- FOOTER LINK -->
            <p class="mt-5 text-center text-xs text-stone-500 font-medium">
                Sudah punya akun BungkusIn?
                <a href="{{ route('login') }}" class="font-bold text-[#FF4F00] hover:underline">Masuk</a>
            </p>

            <!-- GREEN BANNER AKHIR -->
            <div class="mt-5 flex items-center gap-2.5 rounded-xl bg-[#E8F8EE] border border-[#C5F0D3] p-3 text-[11px] text-[#1E7E45]">
                <span class="text-base leading-none">🌱</span>
                <p class="leading-tight font-medium">Setiap kali kamu login &amp; transaksi, kamu membantu mengurangi sampah makanan harian!</p>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const box = document.getElementById('merchant-fields');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const gmapsInput = document.getElementById('google_maps_url');
            const gmapsLink = document.getElementById('link-google-maps');
            const statusEl = document.getElementById('map-status');
            const btnLokasi = document.getElementById('btn-lokasi-toko');
            const searchInput = document.getElementById('map-search-input');
            const btnCari = document.getElementById('btn-cari-lokasi');
            const resultsBox = document.getElementById('map-search-results');

            const initialLat = parseFloat(latInput.value);
            const initialLng = parseFloat(lngInput.value);
            const hasValidInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);

            const startLat = hasValidInitial ? initialLat : -0.9471;
            const startLng = hasValidInitial ? initialLng : 100.4172;

            let map = null;
            let marker = null;
            let tileErrorCount = 0;
            let activeTileLayer = null;

            function refreshMapSize() {
                if (!map) return;
                requestAnimationFrame(() => {
                    map.invalidateSize(true);
                    setTimeout(() => map && map.invalidateSize(true), 150);
                    setTimeout(() => map && map.invalidateSize(true), 450);
                });
            }

            function updateGoogleMapsLink(lat, lng) {
                if (gmapsLink) {
                    gmapsLink.href = `https://www.google.com/maps?q=${lat},${lng}`;
                }
            }

            function setCoordinate(lat, lng, panTo = false, shouldFillInput = true, labelExtra = '') {
                const latNum = Number(lat);
                const lngNum = Number(lng);
                if (!Number.isFinite(latNum) || !Number.isFinite(lngNum)) return;

                const latFixed = latNum.toFixed(7);
                const lngFixed = lngNum.toFixed(7);

                if (shouldFillInput) {
                    latInput.value = latFixed;
                    lngInput.value = lngFixed;
                }

                updateGoogleMapsLink(latFixed, lngFixed);

                if (statusEl) {
                    const infoTempat = labelExtra ? ` (${labelExtra})` : '';
                    statusEl.textContent = `Titik lokasi toko terpilih: ${latFixed}, ${lngFixed}${infoTempat}`;
                }

                if (map) {
                    if (!marker) {
                        marker = L.marker([latNum, lngNum], {
                            draggable: true,
                            autoPan: true,
                            title: 'Geser pin ke lokasi toko'
                        }).addTo(map);

                        marker.bindPopup('Geser pin ini ke titik lokasi toko Anda').openPopup();

                        marker.on('drag', function (e) {
                            const p = e.target.getLatLng();
                            latInput.value = Number(p.lat).toFixed(7);
                            lngInput.value = Number(p.lng).toFixed(7);
                        });

                        marker.on('dragend', function (e) {
                            const p = e.target.getLatLng();
                            setCoordinate(p.lat, p.lng, false, true);
                        });
                    } else {
                        marker.setLatLng([latNum, lngNum]);
                    }

                    if (panTo) {
                        map.setView([latNum, lngNum], Math.max(map.getZoom(), 16));
                    }
                }
            }

            function attachTileLayer(url, attribution) {
                if (!map) return;
                if (activeTileLayer) {
                    map.removeLayer(activeTileLayer);
                }
                activeTileLayer = L.tileLayer(url, {
                    maxZoom: 19,
                    attribution: attribution
                });
                activeTileLayer.on('tileerror', function () {
                    tileErrorCount++;
                    if (tileErrorCount === 4 && url.includes('openstreetmap.org')) {
                        attachTileLayer(
                            'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
                            '&copy; OpenStreetMap &copy; CARTO'
                        );
                    }
                });
                activeTileLayer.addTo(map);
            }

            function initMap() {
                if (typeof L === 'undefined') {
                    if (statusEl) {
                        statusEl.textContent = 'Library peta gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';
                    }
                    return;
                }

                if (!map) {
                    map = L.map('merchant-map', {
                        center: [startLat, startLng],
                        zoom: hasValidInitial ? 15 : 13,
                        zoomControl: true
                    });

                    attachTileLayer(
                        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                        '&copy; OpenStreetMap contributors'
                    );

                    map.on('click', function (e) {
                        setCoordinate(e.latlng.lat, e.latlng.lng, false, true);
                    });

                    setCoordinate(startLat, startLng, false, hasValidInitial);
                }

                refreshMapSize();
            }

            async function cariLokasiDiPeta() {
                const query = (searchInput?.value || '').trim();
                if (!query) {
                    if (statusEl) statusEl.textContent = 'Ketik nama toko, jalan, atau tempat terlebih dahulu.';
                    return;
                }

                initMap();
                if (btnCari) {
                    btnCari.disabled = true;
                    btnCari.textContent = '...';
                }
                if (statusEl) statusEl.textContent = `Mencari "${query}" di peta...`;
                if (resultsBox) {
                    resultsBox.classList.add('hidden');
                    resultsBox.innerHTML = '';
                }

                try {
                    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q=${encodeURIComponent(query)}`;
                    const resp = await fetch(url, {
                        headers: { 'Accept-Language': 'id' }
                    });
                    const data = await resp.json();

                    if (!Array.isArray(data) || data.length === 0) {
                        if (statusEl) {
                            statusEl.textContent = `Lokasi "${query}" tidak ditemukan. Coba kata kunci lain atau geser pin langsung di peta.`;
                        }
                        return;
                    }

                    if (data.length === 1) {
                        const item = data[0];
                        setCoordinate(parseFloat(item.lat), parseFloat(item.lon), true, true, item.display_name);
                        refreshMapSize();
                        return;
                    }

                    if (resultsBox) {
                        resultsBox.innerHTML = '';
                        data.forEach((item) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'w-full px-3 py-2 text-left text-stone-700 hover:bg-orange-50 hover:text-orange-800 transition block';
                            btn.textContent = item.display_name;
                            btn.addEventListener('click', function () {
                                setCoordinate(parseFloat(item.lat), parseFloat(item.lon), true, true, item.display_name);
                                resultsBox.classList.add('hidden');
                                refreshMapSize();
                            });
                            resultsBox.appendChild(btn);
                        });
                        resultsBox.classList.remove('hidden');
                    }

                    if (statusEl) {
                        statusEl.textContent = `Ditemukan ${data.length} hasil — klik salah satu pilihan di atas untuk menggeser pin.`;
                    }
                } catch (e) {
                    if (statusEl) {
                        statusEl.textContent = 'Gagal mencari lokasi. Periksa koneksi internet atau geser pin manual di peta.';
                    }
                } finally {
                    if (btnCari) {
                        btnCari.disabled = false;
                        btnCari.textContent = 'Cari';
                    }
                }
            }

            if (btnCari) {
                btnCari.addEventListener('click', cariLokasiDiPeta);
            }

            if (searchInput) {
                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        cariLokasiDiPeta();
                    }
                });
            }

            function parseGoogleMapsUrl(urlStr) {
                if (!urlStr) return null;
                const patterns = [
                    /@(-?\d+\.\d+),\s*(-?\d+\.\d+)/,
                    /[?&](?:q|ll|query|center)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/,
                    /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/,
                    /\/(-?\d+\.\d+),\s*(-?\d+\.\d+)/
                ];
                for (const re of patterns) {
                    const match = urlStr.match(re);
                    if (match) {
                        const lat = parseFloat(match[1]);
                        const lng = parseFloat(match[2]);
                        if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                            return { lat, lng };
                        }
                    }
                }
                return null;
            }

            if (gmapsInput) {
                gmapsInput.addEventListener('input', function () {
                    const parsed = parseGoogleMapsUrl(gmapsInput.value.trim());
                    if (parsed) {
                        initMap();
                        setCoordinate(parsed.lat, parsed.lng, true, true);
                    }
                });
            }

            if (btnLokasi) {
                btnLokasi.addEventListener('click', function () {
                    initMap();
                    if (!navigator.geolocation) {
                        if (statusEl) statusEl.textContent = 'Browser tidak mendukung geolokasi. Klik peta atau geser pin manual.';
                        return;
                    }
                    if (statusEl) statusEl.textContent = 'Mengambil koordinat lokasi Anda...';
                    navigator.geolocation.getCurrentPosition(
                        function (pos) {
                            setCoordinate(pos.coords.latitude, pos.coords.longitude, true, true);
                            refreshMapSize();
                        },
                        function () {
                            if (statusEl) statusEl.textContent = 'Gagal mengambil GPS. Klik langsung di peta atau geser pin ke lokasi toko.';
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                });
            }

            function toggleMerchantBox() {
                const checked = document.querySelector('input[name="role"]:checked');
                const isMerchant = checked && checked.value === 'merchant';
                box.classList.toggle('hidden', !isMerchant);
                if (isMerchant) {
                    initMap();
                }
            }

            document.querySelectorAll('input[name="role"]').forEach(r =>
                r.addEventListener('change', toggleMerchantBox)
            );

            toggleMerchantBox();
            window.addEventListener('load', refreshMapSize);
        })();
    </script>
</body>
</html>