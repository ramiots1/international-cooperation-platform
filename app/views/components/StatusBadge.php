<?php
require_once ROOT . '/core/Helpers.php';

// One status chip per status: a pill whose colours come from the CSS class status-<status> (app.css, tokens in theme.css).
class StatusBadge
{
    public static function render($status)
    {
        ?><span class="status-chip status-<?= e($status) ?>"><?= e(statusLabel($status)) ?></span><?php
    }
}
