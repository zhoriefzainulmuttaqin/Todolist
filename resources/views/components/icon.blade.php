@props(['name'])

@php
    $paths = [
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/>',
        'arrow-left' => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
        'board' => '<rect x="3" y="4" width="5" height="16" rx="1.5"/><rect x="9.5" y="4" width="5" height="11" rx="1.5"/><rect x="16" y="4" width="5" height="14" rx="1.5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M15 5.500V5a1.500 1.500 0 0 0-1.500-1.500H5.500A1.500 1.500 0 0 0 4 5v8.500A1.500 1.500 0 0 0 5.500 15H6"/>',
        'edit' => '<path d="M4 20h4L19 9a2.100 2.100 0 0 0-3-3L5 17v3ZM13.500 8.500l3 3"/>',
        'eye' => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12Z"/><circle cx="12" cy="12" r="3"/>',
        'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5ZM14 3v5h5M9 13h6M9 17h4"/>',
        'flag' => '<path d="M5 21V4M5 4.500h12l-2.500 4 2.500 4H5"/>',
        'inbox' => '<path d="M3 13h5l1.500 3h5L16 13h5M5.500 5h13L21 13v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5l2.500-8Z"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        'folder' => '<path d="M3.5 7a2 2 0 0 1 2-2H10l2 2h6.5a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2z"/>',
        'list-checks' => '<path d="m3 6.500 1.500 1.500L7.500 5M3 16.500 4.500 18l3-3M11 6.500h10M11 12h10M11 17.500h10"/>',
        'logout' => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 16l-4-4 4-4M6 12h10"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>',
        'shield' => '<path d="M12 3 5 6v5.500c0 4.500 3 7.800 7 9.500 4-1.700 7-5 7-9.500V6l-7-3ZM9 12l2 2 4-4"/>',
        'sparkles' => '<path d="m11 4 1.800 5.200L18 11l-5.200 1.800L11 18l-1.800-5.200L4 11l5.200-1.800L11 4ZM18.500 15.500l.7 2.100 2.100.7-2.100.7-.7 2.100-.7-2.100-2.100-.7 2.100-.7.7-2.100Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.500v2M12 19.500v2M2.500 12h2M19.500 12h2M5.300 5.300l1.400 1.400M17.300 17.300l1.400 1.400M18.700 5.300l-1.400 1.400M6.700 17.300l-1.400 1.400"/>',
        'table' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M10 10v10"/>',
        'tag' => '<path d="M3.500 11.500V5a1.500 1.500 0 0 1 1.500-1.500h6.500L21 13l-8 8-9.500-9.500ZM8 8h.01"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4.500h6V7"/>',
        'upcoming' => '<rect x="3" y="5" width="18" height="16" rx="2.500"/><path d="M8 3v4M16 3v4M3 10h18M9 15.500h6M13 13.500l2 2-2 2"/>',
        'user' => '<circle cx="12" cy="8" r="3.500"/><path d="M5 20c.800-3.500 3.500-5.500 7-5.500s6.200 2 7 5.500"/>',
        'users' => '<circle cx="9" cy="8" r="3.500"/><path d="M2.500 20c.700-3.500 3.200-5.500 6.500-5.500s5.800 2 6.500 5.500M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.800c1.900.8 3.100 2.600 3.500 5.200"/>',
        'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
    ];
@endphp

<svg {{ $attributes->class(['icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] !!}</svg>
