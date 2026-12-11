@php
    $body = ['verde' => '#16a34a', 'amarillo' => '#eab308', 'rojo' => '#dc2626'][$color] ?? '#6b7280';
    $glass = '#dbeafe';
    $tire = '#1f2937';
    $hub = '#d1d5db';
    $line = '#111827';
    $wheels = match ($type) {
        'camioneta' => [26, 94],
        'camion' => [22, 46, 98],
        'minicargador' => [42, 68],
        default => [24, 94],
    };
@endphp
<svg class="fleet-icon" viewBox="0 0 120 56" role="img" aria-label="{{ \App\Models\VehicleCategory::BOARD_TYPES[$type] ?? 'Vehículo' }}">
    @switch($type)
        @case('camioneta')
            <path d="M6 44 V30 H40 V18 Q40 13 45 13 H71 Q77 13 81 19 L91 30 H106 Q113 30 113 37 V44 Z" fill="{{ $body }}" stroke="{{ $line }}" stroke-opacity=".35" stroke-width="1.5"/>
            <path d="M47 18 H70 Q74 18 77 22 L83 30 H47 Z" fill="{{ $glass }}"/>
            <rect x="9" y="27" width="31" height="3" rx="1" fill="{{ $line }}" fill-opacity=".25"/>
            @break
        @case('camion')
            <rect x="4" y="33" width="80" height="9" rx="1.5" fill="{{ $body }}" stroke="{{ $line }}" stroke-opacity=".35" stroke-width="1.5"/>
            <rect x="12" y="22" width="11" height="11" rx="4" fill="#9ca3af" stroke="{{ $line }}" stroke-opacity=".4"/>
            <rect x="26" y="22" width="11" height="11" rx="4" fill="#9ca3af" stroke="{{ $line }}" stroke-opacity=".4"/>
            <rect x="40" y="22" width="11" height="11" rx="4" fill="#9ca3af" stroke="{{ $line }}" stroke-opacity=".4"/>
            <rect x="72" y="14" width="6" height="19" fill="#374151"/>
            <path d="M75 16 L26 5" stroke="#374151" stroke-width="4" stroke-linecap="round"/>
            <path d="M27 6 V15 q0 3 3 3" stroke="#374151" stroke-width="1.5" fill="none"/>
            <path d="M84 44 V19 Q84 13 90 13 H101 Q107 13 109 20 L114 31 V44 Z" fill="{{ $body }}" stroke="{{ $line }}" stroke-opacity=".35" stroke-width="1.5"/>
            <path d="M89 18 H100 Q104 18 106 23 L109 30 H89 Z" fill="{{ $glass }}"/>
            @break
        @case('minicargador')
            <path d="M30 44 V20 Q30 14 36 14 H66 Q72 14 72 20 V44 Z" fill="{{ $body }}" stroke="{{ $line }}" stroke-opacity=".35" stroke-width="1.5"/>
            <rect x="38" y="18" width="26" height="15" rx="2" fill="{{ $glass }}"/>
            <path d="M66 24 L96 33" stroke="#374151" stroke-width="5" stroke-linecap="round"/>
            <path d="M92 28 H113 L110 44 H95 Z" fill="#4b5563" stroke="{{ $line }}" stroke-opacity=".4"/>
            @break
        @default
            <path d="M5 12 Q5 7 11 7 H71 Q76 7 79 10 L92 23 Q94 25 97 25.5 L108 27.5 Q114 29 114 35 V40 H5 Z" fill="{{ $body }}" stroke="{{ $line }}" stroke-opacity=".35" stroke-width="1.2"/>
            <path d="M62 11.5 H71 Q74 11.5 76 13.5 L86 24 H62 Z" fill="{{ $glass }}"/>
            <path d="M77 12.5 L89 24.5" stroke="{{ $line }}" stroke-opacity=".5" stroke-width="1.6"/>
            <path d="M59 10 V39 M33 10 V39" stroke="{{ $line }}" stroke-opacity=".3" stroke-width="1"/>
            <rect x="7" y="19" width="24" height="1.8" rx=".9" fill="{{ $line }}" fill-opacity=".55"/>
            <rect x="52" y="26.5" width="4" height="1.4" rx=".7" fill="{{ $line }}" fill-opacity=".5"/>
            <rect x="61" y="26.5" width="4" height="1.4" rx=".7" fill="{{ $line }}" fill-opacity=".5"/>
            <rect x="86" y="22" width="4" height="4" fill="{{ $line }}" fill-opacity=".8"/>
            <path d="M38 32 H84 Q86 32 86 34 Q86 36 84 36 H38 Q36 36 36 34 Q36 32 38 32 Z" fill="{{ $line }}" fill-opacity=".75"/>
            <path d="M102 29 L112 31 Q113 32 112 33 L104 32.5 Q102 32 102 29 Z" fill="#f8fafc"/>
            <path d="M100 37 H114 V43 Q114 45 112 45 H103 Z" fill="{{ $line }}" fill-opacity=".85"/>
            <path d="M3 36 H11 V45 H5 Q3 45 3 43 Z" fill="{{ $line }}" fill-opacity=".85"/>
            <path d="M13 45 A11 11 0 0 1 35 45 Z M83 45 A11 11 0 0 1 105 45 Z" fill="{{ $line }}" fill-opacity=".85"/>
    @endswitch
    @foreach($wheels as $x)
        <circle cx="{{ $x }}" cy="45" r="8" fill="{{ $tire }}"/>
        <circle cx="{{ $x }}" cy="45" r="3.2" fill="{{ $hub }}"/>
    @endforeach
</svg>
