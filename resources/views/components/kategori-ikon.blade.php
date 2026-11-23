{{-- Ilustrasi SVG kategori. Pemakaian: <x-kategori-ikon slug="roti-pastry" class="h-16 w-16" /> --}}
@props(['slug'])
<svg {{ $attributes->merge(['class' => 'h-16 w-16']) }} viewBox="0 0 64 64" fill="none" aria-hidden="true">
    @switch($slug)
        @case('roti-pastry')
            {{-- Croissant --}}
            <ellipse cx="32" cy="36" rx="23" ry="13" fill="#F4B860"/>
            <path d="M18 28q3 8 0 16M26 24q3 12 0 21M38 24q-3 12 0 21M46 28q-3 8 0 16" stroke="#C77D2E" stroke-width="2.5" stroke-linecap="round"/>
            <ellipse cx="32" cy="30" rx="10" ry="4" fill="#F9D08B" opacity=".7"/>
            @break
        @case('kafe-minuman')
            {{-- Cangkir kopi --}}
            <path d="M14 24h30v12a14 14 0 0 1-14 14h-2a14 14 0 0 1-14-14z" fill="#F3ECE1" stroke="#9A5B2B" stroke-width="3"/>
            <path d="M44 28h3a6 6 0 0 1 0 12h-3" stroke="#9A5B2B" stroke-width="3"/>
            <path d="M22 16q3-4 0-8M31 16q3-4 0-8" stroke="#C77D2E" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="19" y="27" width="20" height="5" rx="2.5" fill="#C77D2E" opacity=".35"/>
            @break
        @case('kue-cake')
            {{-- Potongan cake --}}
            <path d="M8 34h48v14a4 4 0 0 1-4 4H12a4 4 0 0 1-4-4z" fill="#F7C6D0"/>
            <path d="M8 34l8-12h32l8 12z" fill="#FDE8D0"/>
            <path d="M8 34h48" stroke="#E9A0B0" stroke-width="3"/>
            <circle cx="32" cy="16" r="5" fill="#DC2626"/>
            <path d="M32 11q2-4 5-5" stroke="#1B5E3A" stroke-width="2.5" stroke-linecap="round"/>
            @break
        @case('makanan-berat')
            {{-- Mangkuk nasi --}}
            <path d="M12 34a18 14 0 0 1 40 0z" fill="#FFF7ED" stroke="#E7D8C3" stroke-width="2"/>
            <path d="M6 34h52a26 20 0 0 1-52 0z" fill="#EA580C"/>
            <path d="M40 8l12 22M47 6l10 20" stroke="#9A5B2B" stroke-width="3" stroke-linecap="round"/>
            @break
        @default
            {{-- Kotak kejutan --}}
            <rect x="10" y="28" width="44" height="26" rx="4" fill="#1B5E3A"/>
            <rect x="7" y="20" width="50" height="11" rx="3" fill="#2E8B57"/>
            <text x="32" y="48" text-anchor="middle" font-size="18" font-weight="700" fill="#F8E5D1" font-family="sans-serif">?</text>
            <path d="M32 20q-9-12-14-6t14 6q9-12 14-6t-14 6z" fill="#EA580C"/>
    @endswitch
</svg>
