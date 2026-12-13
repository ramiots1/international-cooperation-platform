<?php
require_once ROOT . '/core/Helpers.php';

// One coloured badge per status (the colour is the CSS class badge-<status>).
class StatusBadge
{
    public static function render($status)
    {
        echo '<span class="badge badge-' . e($status) . '">' . e(statusLabel($status)) . '</span>';
    }
}
