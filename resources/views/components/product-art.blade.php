@php
    $h = $tone['honey'];
    $hl = $tone['light'];
    $hd = $tone['dark'];
    $ink = '#342A20';
    $paper = '#FFFFFF';
    $lid = '#C8161C';
    $cap = '#F3B420';

    // Deterministic pseudo-random numbers so the same product always draws the same picture.
    $rand = fn (int $i): float => (crc32($uid.$i) % 1000) / 1000;

    $transform = match ($frame) {
        1 => 'translate(-38 -44) scale(1.2)',
        2 => 'rotate(-7 200 230) translate(10 10) scale(.94)',
        default => '',
    };
@endphp

<svg {{ $attributes->merge(['class' => 'h-full w-full']) }} viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="{{ $uid }}-bg" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $frame === 2 ? '#FDE68A' : '#FFFFFF' }}" />
            <stop offset="1" stop-color="{{ $frame === 2 ? '#F3B420' : '#FEF3C7' }}" />
        </linearGradient>
        <pattern id="{{ $uid }}-hex" width="56" height="100" patternUnits="userSpaceOnUse" patternTransform="scale(1.1)">
            <path d="M28 66L0 50V16L28 0l28 16v34L28 66zm0 34L0 84V50l28-16 28 16v34L28 100z" fill="none" stroke="#E8A317" stroke-opacity=".28" stroke-width="2" />
        </pattern>
    </defs>

    <rect width="400" height="400" fill="url(#{{ $uid }}-bg)" />
    @if ($frame === 1)
        <rect width="400" height="400" fill="url(#{{ $uid }}-hex)" />
    @endif
    <circle cx="200" cy="232" r="{{ $frame === 2 ? 170 : 150 }}" fill="#fff" opacity="{{ $frame === 2 ? .25 : .55 }}" />
    @if ($frame === 2)
        @foreach ([[58, 70, 16], [340, 96, 12], [332, 320, 18], [70, 300, 10]] as [$fx, $fy, $fr])
            <g transform="translate({{ $fx }} {{ $fy }})">
                @for ($p = 0; $p < 5; $p++)
                    <circle cx="{{ round(cos($p * 1.2566) * $fr * .8, 1) }}" cy="{{ round(sin($p * 1.2566) * $fr * .8, 1) }}" r="{{ $fr * .55 }}" fill="#fff" opacity=".85" />
                @endfor
                <circle r="{{ $fr * .45 }}" fill="{{ $ink }}" />
            </g>
        @endforeach
    @endif

    <ellipse cx="200" cy="342" rx="96" ry="10" fill="{{ $ink }}" opacity=".14" />

    <g transform="{{ $transform }}">
        @switch($shape)
            @case('jar')
            @case('granules')
                <rect x="138" y="88" width="124" height="34" rx="8" fill="{{ $lid }}" />
                <rect x="138" y="88" width="124" height="8" rx="4" fill="#fff" opacity=".25" />
                <path d="M126 150q0-24 24-24h100q24 0 24 24v150q0 34-34 34h-80q-34 0-34-34z" fill="#fff" fill-opacity=".55" stroke="#D9D9D2" stroke-width="3" />
                <path d="M134 176h132v124q0 26-26 26h-80q-26 0-26-26z" fill="{{ $shape === 'granules' ? '#F7D774' : $h }}" />
                @if ($shape === 'granules')
                    @for ($i = 0; $i < 26; $i++)
                        <circle cx="{{ round(146 + $rand($i) * 108) }}" cy="{{ round(192 + $rand($i + 40) * 118) }}" r="{{ round(5 + $rand($i + 80) * 4, 1) }}" fill="{{ ['#E8A317', '#C7810D', '#F3B420', '#9A5F0E'][$i % 4] }}" />
                    @endfor
                @else
                    <path d="M134 176h132v10q-66 12-132 0z" fill="{{ $hl }}" opacity=".7" />
                @endif
                <rect x="150" y="214" width="100" height="72" rx="10" fill="{{ $paper }}" />
                <path d="M200 222l14 8v16l-14 8-14-8v-16z" fill="{{ $h }}" />
                <rect x="168" y="264" width="64" height="6" rx="3" fill="{{ $lid }}" opacity=".85" />
                <rect x="180" y="274" width="40" height="5" rx="2.5" fill="{{ $ink }}" opacity=".4" />
                <rect x="138" y="160" width="8" height="150" rx="4" fill="#fff" opacity=".5" />
                @break

            @case('comb')
                @php
                    $r = 44;
                    $w = 76.2;
                    $cells = [[162, 140], [238, 140], [124, 206], [200, 206], [276, 206], [162, 272], [238, 272]];
                @endphp
                @foreach ($cells as $i => [$cx, $cy])
                    @php
                        $pts = collect([[0, -$r], [$w / 2, -$r / 2], [$w / 2, $r / 2], [0, $r], [-$w / 2, $r / 2], [-$w / 2, -$r / 2]])
                            ->map(fn ($p) => round($cx + $p[0], 1).','.round($cy + $p[1], 1))->implode(' ');
                    @endphp
                    <polygon points="{{ $pts }}" fill="{{ $i % 3 === 1 ? $hl : $h }}" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round" />
                    <polygon points="{{ $pts }}" fill="#fff" opacity="{{ $i % 2 ? .18 : 0 }}" />
                @endforeach
                <path d="M238 314q0 30 9 30t9-30z" fill="{{ $h }}" stroke="{{ $ink }}" stroke-width="3" stroke-linejoin="round" />
                <circle cx="247" cy="346" r="3" fill="{{ $h }}" />
                @break

            @case('dropper')
                <rect x="172" y="66" width="56" height="72" rx="26" fill="#3D2609" />
                <rect x="162" y="128" width="76" height="24" rx="6" fill="{{ $ink }}" />
                <path d="M150 190q0-38 28-38h44q28 0 28 38v112q0 32-32 32h-36q-32 0-32-32z" fill="{{ $hd }}" />
                <rect x="160" y="212" width="80" height="68" rx="8" fill="{{ $paper }}" />
                <path d="M200 220l13 7.5v15L200 250l-13-7.5v-15z" fill="{{ $h }}" />
                <rect x="172" y="258" width="56" height="6" rx="3" fill="{{ $ink }}" opacity=".7" />
                <rect x="158" y="176" width="7" height="112" rx="3.5" fill="#fff" opacity=".35" />
                @break

            @case('block')
                <polygon points="110,232 250,232 250,312 110,312" fill="#F2C94C" />
                <polygon points="110,232 150,198 290,198 250,232" fill="#F9E08B" />
                <polygon points="250,232 290,198 290,278 250,312" fill="#D9A927" />
                <path d="M180 250l13 7.5v15L180 280l-13-7.5v-15z" fill="{{ $ink }}" opacity=".35" />
                <polygon points="110,232 250,232 250,238 110,238" fill="#fff" opacity=".3" />
                @break

            @case('soap')
                <g transform="rotate(-8 200 230)">
                    <rect x="108" y="168" width="184" height="116" rx="28" fill="#E9C46A" />
                    <rect x="108" y="168" width="184" height="40" rx="28" fill="#fff" opacity=".25" />
                    <rect x="108" y="222" width="184" height="24" fill="{{ $paper }}" opacity=".55" />
                    <path d="M200 196l16 9v18l-16 9-16-9v-18z" fill="{{ $ink }}" opacity=".3" />
                    @for ($i = 0; $i < 16; $i++)
                        <circle cx="{{ round(124 + $rand($i) * 152) }}" cy="{{ round(180 + $rand($i + 30) * 92) }}" r="2.4" fill="{{ $ink }}" opacity=".35" />
                    @endfor
                </g>
                <circle cx="292" cy="158" r="14" fill="#fff" opacity=".7" />
                <circle cx="314" cy="138" r="8" fill="#fff" opacity=".6" />
                <circle cx="276" cy="130" r="6" fill="#fff" opacity=".6" />
                @break

            @case('tube')
                <rect x="176" y="100" width="48" height="60" rx="6" fill="{{ $hl }}" />
                <polygon points="176,100 224,84 224,100" fill="{{ $h }}" />
                <rect x="166" y="150" width="68" height="184" rx="12" fill="{{ $ink }}" />
                <rect x="166" y="206" width="68" height="76" fill="{{ $paper }}" />
                <path d="M200 216l13 7.5v15L200 246l-13-7.5v-15z" fill="{{ $h }}" />
                <rect x="180" y="258" width="40" height="6" rx="3" fill="{{ $ink }}" opacity=".6" />
                <rect x="174" y="160" width="6" height="164" rx="3" fill="#fff" opacity=".22" />
                @break

            @case('tub')
                <rect x="104" y="196" width="192" height="40" rx="12" fill="{{ $lid }}" />
                <rect x="104" y="196" width="192" height="8" rx="4" fill="#fff" opacity=".25" />
                <rect x="112" y="232" width="176" height="104" rx="18" fill="{{ $paper }}" stroke="#D9D9D2" stroke-width="3" />
                <rect x="112" y="290" width="176" height="46" rx="16" fill="{{ $h }}" />
                <path d="M200 244l14 8v16l-14 8-14-8v-16z" fill="{{ $h }}" />
                <rect x="166" y="278" width="68" height="6" rx="3" fill="{{ $ink }}" opacity=".6" />
                @break

            @case('candle')
                <circle cx="200" cy="126" r="58" fill="#FDE08A" opacity=".4" />
                <rect x="150" y="172" width="100" height="162" rx="10" fill="{{ $hl }}" />
                <ellipse cx="200" cy="172" rx="50" ry="10" fill="{{ $h }}" />
                <rect x="160" y="182" width="9" height="140" rx="4.5" fill="#fff" opacity=".35" />
                <path d="M200 156v18" stroke="#3D2609" stroke-width="4" stroke-linecap="round" />
                <path d="M200 90c24 26 28 46 0 62-28-16-24-36 0-62z" fill="#FF9F1C" />
                <path d="M200 116c11 13 12 24 0 32-12-8-11-19 0-32z" fill="#FFE08A" />
                @break

            @case('bottle')
                <rect x="178" y="68" width="44" height="28" rx="6" fill="{{ $cap }}" />
                <path d="M182 96h36v50q0 30 30 50v110q0 28-28 28h-40q-28 0-28-28V196q30-20 30-50z" fill="{{ $hl }}" stroke="#D9D9D2" stroke-width="3" />
                <path d="M152 206q30-14 48-14t48 14v100q0 28-28 28h-40q-28 0-28-28z" fill="{{ $h }}" opacity=".85" />
                <rect x="160" y="236" width="80" height="66" rx="8" fill="{{ $paper }}" />
                <path d="M200 244l13 7.5v15L200 274l-13-7.5v-15z" fill="{{ $h }}" />
                <rect x="170" y="284" width="60" height="6" rx="3" fill="{{ $lid }}" opacity=".85" />
                <rect x="164" y="150" width="7" height="160" rx="3.5" fill="#fff" opacity=".45" />
                @break

            @case('tea')
            @case('gift')
                @php $isGift = $shape === 'gift'; @endphp
                <rect x="110" y="196" width="180" height="140" rx="10" fill="{{ $isGift ? $ink : '#4A7A2C' }}" />
                <rect x="100" y="164" width="200" height="42" rx="8" fill="{{ $isGift ? '#44443F' : '#3B6326' }}" />
                @if ($isGift)
                    <rect x="188" y="164" width="24" height="172" fill="{{ $h }}" />
                    <ellipse cx="172" cy="150" rx="30" ry="18" fill="{{ $h }}" transform="rotate(-18 172 150)" />
                    <ellipse cx="228" cy="150" rx="30" ry="18" fill="{{ $h }}" transform="rotate(18 228 150)" />
                    <circle cx="200" cy="158" r="12" fill="{{ $hd }}" />
                @else
                    <rect x="136" y="226" width="128" height="86" rx="8" fill="{{ $paper }}" />
                    <path d="M200 236l15 8.5v17L200 270l-15-8.5v-17z" fill="{{ $h }}" />
                    <rect x="158" y="284" width="84" height="6" rx="3" fill="{{ $ink }}" opacity=".6" />
                    <rect x="170" y="296" width="60" height="5" rx="2.5" fill="{{ $ink }}" opacity=".35" />
                @endif
                @break

            @case('bucket')
                <path d="M118 158q82-84 164 0" fill="none" stroke="{{ $ink }}" stroke-width="7" stroke-linecap="round" />
                <path d="M108 150h184l-16 178q-2 12-14 12H138q-12 0-14-12z" fill="#F4F4F1" stroke="#D9D9D2" stroke-width="3" />
                <rect x="100" y="140" width="200" height="22" rx="8" fill="{{ $h }}" />
                <rect x="142" y="206" width="116" height="84" rx="10" fill="{{ $h }}" />
                <path d="M200 216l16 9v18l-16 9-16-9v-18z" fill="{{ $paper }}" />
                <rect x="168" y="268" width="64" height="6" rx="3" fill="{{ $ink }}" opacity=".6" />
                @break

            @case('drum')
                <path d="M128 112v212a72 16 0 0 0 144 0V112z" fill="{{ $ink }}" />
                <path d="M128 176a72 16 0 0 0 144 0M128 262a72 16 0 0 0 144 0" fill="none" stroke="#3D2609" stroke-width="6" />
                <ellipse cx="200" cy="112" rx="72" ry="16" fill="#6B6B64" />
                <ellipse cx="200" cy="112" rx="52" ry="10" fill="#44443F" />
                <rect x="160" y="196" width="80" height="54" rx="6" fill="{{ $paper }}" />
                <path d="M200 203l12 7v14l-12 7-12-7v-14z" fill="{{ $h }}" />
                <rect x="138" y="130" width="7" height="180" rx="3.5" fill="#fff" opacity=".18" />
                @break

            @case('hive')
                <polygon points="104,162 296,162 268,118 132,118" fill="{{ $ink }}" />
                <rect x="120" y="158" width="160" height="56" fill="#C58B3F" />
                <rect x="120" y="214" width="160" height="56" fill="#D7A35A" />
                <rect x="120" y="270" width="160" height="56" fill="#C58B3F" />
                <path d="M120 214h160M120 270h160" stroke="#8F6636" stroke-width="4" />
                <rect x="176" y="302" width="48" height="9" rx="4.5" fill="#3D2609" />
                <rect x="108" y="326" width="184" height="12" rx="4" fill="#74502A" />
                @foreach ([[318, 150], [92, 210], [330, 250]] as [$bx, $by])
                    <g transform="translate({{ $bx }} {{ $by }})">
                        <ellipse rx="10" ry="7" fill="{{ $h }}" />
                        <path d="M-3-7v14M3-7v14" stroke="{{ $ink }}" stroke-width="3" />
                        <ellipse cx="-3" cy="-9" rx="6" ry="4" fill="#fff" opacity=".8" />
                    </g>
                @endforeach
                @break
        @endswitch
    </g>
</svg>
