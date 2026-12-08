<?php

if (!function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (!function_exists('tgl_indo')) {
    function tgl_indo(?string $dateStr, bool $withTime = false): string
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return $dateStr;
        }
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $formatted = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($withTime) {
            $formatted .= ' ' . date('H:i', $ts) . ' WIB';
        }
        return $formatted;
    }
}

if (!function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            'Paid'      => 'bg-success-subtle text-success border border-success-subtle',
            'Valid'     => 'bg-success-subtle text-success border border-success-subtle',
            'Success'   => 'bg-success-subtle text-success border border-success-subtle',
            'active'    => 'bg-success-subtle text-success border border-success-subtle',
            'published' => 'bg-success-subtle text-success border border-success-subtle',
            'Pending'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'draft'     => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'Used'      => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Expired'   => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'archived'  => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'inactive'  => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'Cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Failed'    => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Refunded'  => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        ];
        $cls = $map[$status] ?? 'bg-secondary-subtle text-secondary';
        return '<span class="badge rounded-pill ' . $cls . '">' . esc($status) . '</span>';
    }
}

if (!function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        if (empty($poster)) {
            return base_url('uploads/posters/poster-seminar.svg');
        }
        if (str_starts_with($poster, 'http://') || str_starts_with($poster, 'https://')) {
            return $poster;
        }
        return base_url($poster);
    }
}
