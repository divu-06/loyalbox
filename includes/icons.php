<?php
declare(strict_types=1);

// Inline SVG icons (Feather-style outlines). Static markup only, never built from user input.
function ui_icon(string $name, int $size = 20): string {
    static $shapes = [
        'arrow-up' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'gift'     => '<path d="M20 12v9H4v-9M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7z"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/><circle cx="9" cy="7" r="4"/>',
        'star'     => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'package'  => '<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3.3 7.5 12 12.5l8.7-5M12 22V12.5"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    ];
    $inner = $shapes[$name] ?? '';
    return '<svg class="ui-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . $inner . '</svg>';
}