<?php
// Small shared functions.

// Escape a value before printing it in HTML (protects against XSS).
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// URL of a file of the site with its last-modified time added: 'public/css/app.css?v=1798675200'.
// When the file changes, the URL changes, so the browser downloads the new version instead of
// reusing an old copy from its cache. A path that is not a local file is returned unchanged.
function asset($path)
{
    $file = ROOT . '/' . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

// '2027-02-14' -> '14 Feb 2027'. Empty value -> '-'.
function formatDate($date)
{
    if ($date === null || $date === '') {
        return '-';
    }
    $timestamp = strtotime($date);
    return $timestamp === false ? '-' : date('j M Y', $timestamp);
}

// Display label of each project status (the code stored in the database is the lower-case key).
function statusLabel($status)
{
    $labels = array(
        'intention'   => 'Intention',
        'draft'       => 'Draft',
        'preparation' => 'Preparation',
        'submitted'   => 'Submitted',
        'evaluation'  => 'Under evaluation',
        'accepted'    => 'Accepted',
        'refused'     => 'Refused',
        'abandoned'   => 'Abandoned',
    );
    return isset($labels[$status]) ? $labels[$status] : (string) $status;
}

// Lower case, no accents, single spaces. Used to compare names (e.g. partners).
function normalizeText($text)
{
    $text = mb_strtolower(trim((string) $text));
    $text = strtr($text, array(
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'ß' => 'ss',
    ));
    return preg_replace('/\s+/', ' ', $text);
}

// 450000 + 'EUR' -> '450,000.00 EUR'. Empty value -> '-'.
function formatMoney($amount, $currency)
{
    if ($amount === null || $amount === '') {
        return '-';
    }
    return number_format((float) $amount, 2, '.', ',') . ' ' . $currency;
}

// '2026-12-02 14:10:00' -> '2 Dec 2026 14:10'
function formatDateTime($datetime)
{
    $timestamp = strtotime((string) $datetime);
    return $timestamp === false ? '-' : date('j M Y H:i', $timestamp);
}
