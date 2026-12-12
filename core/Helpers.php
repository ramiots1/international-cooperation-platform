<?php
// Small shared functions.

// Escape a value before printing it in HTML (protects against XSS).
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// '2027-02-14' -> '14/02/2027'. Empty value -> '-'.
function formatDate($date)
{
    if ($date === null || $date === '') {
        return '-';
    }
    $timestamp = strtotime($date);
    return $timestamp === false ? '-' : date('d/m/Y', $timestamp);
}

// French label of each project status (the code stays English in the database).
function statusLabel($status)
{
    $labels = array(
        'intention'   => 'Intention',
        'draft'       => 'Brouillon',
        'preparation' => 'Préparation',
        'submitted'   => 'Soumis',
        'evaluation'  => 'En évaluation',
        'accepted'    => 'Accepté',
        'refused'     => 'Refusé',
        'abandoned'   => 'Abandonné',
    );
    return isset($labels[$status]) ? $labels[$status] : (string) $status;
}

// Lower case, no accents, single spaces. Used to compare names (e.g. partners).
function normalizeText($text)
{
    $text = mb_strtolower(trim((string) $text));
    $text = strtr($text, array(
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ));
    return preg_replace('/\s+/', ' ', $text);
}
