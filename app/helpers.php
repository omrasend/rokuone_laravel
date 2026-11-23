<?php

if (!function_exists('formatRp')) {
    function formatRp($n): string
    {
        return 'Rp ' . number_format((float)$n, 0, ',', '.');
    }
}

if (!function_exists('formatPct')) {
    function formatPct($n): string
    {
        return number_format((float)$n, 2, ',', '.') . '%';
    }
}
