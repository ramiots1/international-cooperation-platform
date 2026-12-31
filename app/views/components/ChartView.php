<?php
require_once ROOT . '/core/Helpers.php';

// Hand-made SVG charts (no chart library: Chart.js is not approved).
// Every method prints one <svg> drawn from an array of numbers. Colours come from CSS classes
// (public/css/dashboard.css), so the status colours are the same as the status chips, in both themes.
// Labels are escaped with e(): they come from the database.
// Style: the numbers (positions, widths) are computed in PHP first, then the markup is an HTML
// template that prints them with short echo tags.
class ChartView
{
    // Horizontal bars. $values = array(label => number). $classes = optional array(label => CSS class).
    public static function bars($title, array $values, array $classes = array())
    {
        if (empty($values)) {
            self::emptyChart();
            return;
        }
        $rowHeight = 30;
        $labelWidth = 170;
        $barArea = 360;
        $height = count($values) * $rowHeight + 10;
        $max = max(1, max($values));
        $y = 5;
        ?>
        <svg class="chart" viewBox="0 0 600 <?= $height ?>" role="img" aria-label="<?= e($title) ?>">
            <title><?= e($title) ?></title>
            <?php foreach ($values as $label => $value) { ?>
                <?php
                $width = $value > 0 ? max(3, round($barArea * $value / $max)) : 0;
                $class = isset($classes[$label]) ? $classes[$label] : 'chart-bar';
                ?>
                <text class="chart-label" x="<?= $labelWidth - 8 ?>" y="<?= $y + 19 ?>" text-anchor="end"><?= e(self::shorten($label, 24)) ?></text>
                <rect class="<?= e($class) ?>" x="<?= $labelWidth ?>" y="<?= $y + 4 ?>" width="<?= $width ?>" height="<?= $rowHeight - 10 ?>" rx="3"><title><?= e($label . ': ' . $value) ?></title></rect>
                <text class="chart-value" x="<?= $labelWidth + $width + 6 ?>" y="<?= $y + 19 ?>"><?= (int) $value ?></text>
                <?php $y += $rowHeight; ?>
            <?php } ?>
        </svg>
        <?php
    }

    // Pie of the current statuses. $values = array(status => number); slices of 0 are skipped.
    public static function statusPie($title, array $values)
    {
        $total = array_sum($values);
        if ($total === 0) {
            self::emptyChart();
            return;
        }
        $cx = 100;
        $cy = 100;
        $r = 90;
        $slices = self::pieSlices($values, $total, $cx, $cy, $r);
        ?>
        <div class="chart-pie">
            <svg class="chart" viewBox="0 0 200 200" role="img" aria-label="<?= e($title) ?>">
                <title><?= e($title) ?></title>
                <?php foreach ($slices as $slice) { ?>
                    <?php if ($slice['path'] === null) { // a single slice is a full circle (an arc cannot draw 360 degrees) ?>
                        <circle class="chart-status-<?= e($slice['status']) ?>" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>"><title><?= e($slice['tip']) ?></title></circle>
                    <?php } else { ?>
                        <path class="chart-status-<?= e($slice['status']) ?>" d="<?= $slice['path'] ?>"><title><?= e($slice['tip']) ?></title></path>
                    <?php } ?>
                <?php } ?>
            </svg>
            <ul class="chart-legend">
                <?php foreach ($values as $status => $value) { ?>
                    <li><span class="chart-swatch chart-status-<?= e($status) ?>"></span><?= e(statusLabel($status)) ?> <strong><?= (int) $value ?></strong></li>
                <?php } ?>
            </ul>
        </div>
        <?php
    }

    // Computes the pie slices: array of array(status, tip, path). path is null for a full circle.
    private static function pieSlices(array $values, $total, $cx, $cy, $r)
    {
        $slices = array();
        $angle = -M_PI / 2; // start at the top
        foreach ($values as $status => $value) {
            if ($value === 0) {
                continue;
            }
            $tip = statusLabel($status) . ': ' . $value;
            if ($value === $total) {
                $slices[] = array('status' => $status, 'tip' => $tip, 'path' => null);
                break;
            }
            $end = $angle + 2 * M_PI * $value / $total;
            $x1 = round($cx + $r * cos($angle), 2);
            $y1 = round($cy + $r * sin($angle), 2);
            $x2 = round($cx + $r * cos($end), 2);
            $y2 = round($cy + $r * sin($end), 2);
            $largeArc = ($end - $angle) > M_PI ? 1 : 0;
            $path = 'M' . $cx . ',' . $cy . ' L' . $x1 . ',' . $y1
                . ' A' . $r . ',' . $r . ' 0 ' . $largeArc . ' 1 ' . $x2 . ',' . $y2 . ' Z';
            $slices[] = array('status' => $status, 'tip' => $tip, 'path' => $path);
            $angle = $end;
        }
        return $slices;
    }

    // Line chart. $values = array(label => number), in the order to draw (e.g. years).
    public static function line($title, array $values)
    {
        if (empty($values)) {
            self::emptyChart();
            return;
        }
        $left = 40;
        $right = 580;
        $top = 20;
        $bottom = 180;
        $max = max(1, max($values));
        $count = count($values);
        $step = $count > 1 ? ($right - $left) / ($count - 1) : 0;

        $points = array();
        $coords = array();
        $i = 0;
        foreach ($values as $label => $value) {
            $x = $count > 1 ? round($left + $i * $step) : round(($left + $right) / 2);
            $y = round($bottom - ($bottom - $top) * $value / $max);
            $points[] = array('x' => $x, 'y' => $y, 'label' => $label, 'value' => $value);
            $coords[] = $x . ',' . $y;
            $i++;
        }
        ?>
        <svg class="chart" viewBox="0 0 600 210" role="img" aria-label="<?= e($title) ?>">
            <title><?= e($title) ?></title>
            <line class="chart-axis" x1="<?= $left ?>" y1="<?= $bottom ?>" x2="<?= $right ?>" y2="<?= $bottom ?>"/>
            <?php if ($count > 1) { ?>
                <polyline class="chart-line" points="<?= implode(' ', $coords) ?>"/>
            <?php } ?>
            <?php foreach ($points as $p) { ?>
                <circle class="chart-dot" cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="5"><title><?= e($p['label'] . ': ' . $p['value']) ?></title></circle>
                <text class="chart-value" x="<?= $p['x'] ?>" y="<?= $p['y'] - 10 ?>" text-anchor="middle"><?= (int) $p['value'] ?></text>
                <text class="chart-label" x="<?= $p['x'] ?>" y="<?= $bottom + 20 ?>" text-anchor="middle"><?= e($p['label']) ?></text>
            <?php } ?>
        </svg>
        <?php
    }

    // Funnel: one centred bar per stage, width proportional to the first stage, with the share of the first.
    // $values = array(status => number) in the order of the pipeline.
    public static function funnel($title, array $values)
    {
        $first = reset($values);
        if (empty($values) || $first === 0) {
            self::emptyChart();
            return;
        }
        $rowHeight = 38;
        $centre = 330;
        $maxWidth = 300;
        $height = count($values) * $rowHeight + 10;
        $y = 5;
        ?>
        <svg class="chart" viewBox="0 0 600 <?= $height ?>" role="img" aria-label="<?= e($title) ?>">
            <title><?= e($title) ?></title>
            <?php foreach ($values as $status => $value) { ?>
                <?php
                $width = max(4, round($maxWidth * $value / $first));
                $share = round(100 * $value / $first);
                ?>
                <text class="chart-label" x="150" y="<?= $y + 23 ?>" text-anchor="end"><?= e(statusLabel($status)) ?></text>
                <rect class="chart-status-<?= e($status) ?>" x="<?= round($centre - $width / 2) ?>" y="<?= $y + 4 ?>" width="<?= $width ?>" height="<?= $rowHeight - 10 ?>" rx="3"><title><?= e(statusLabel($status) . ': ' . $value) ?></title></rect>
                <text class="chart-value" x="595" y="<?= $y + 23 ?>" text-anchor="end"><?= (int) $value ?> (<?= $share ?>%)</text>
                <?php $y += $rowHeight; ?>
            <?php } ?>
        </svg>
        <?php
    }

    private static function emptyChart()
    {
        ?><p class="muted">No data for these filters.</p><?php
    }

    private static function shorten($text, $length)
    {
        $text = (string) $text;
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length - 1) . '…' : $text;
    }
}
