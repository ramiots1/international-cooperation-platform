<?php
require_once ROOT . '/core/Helpers.php';

// Hand-made SVG charts (no chart library: Chart.js is not approved).
// Every method prints one <svg> drawn from an array of numbers. Colours come from CSS classes
// (public/css/dashboard.css), so the status colours are the same as the badges.
// Labels are escaped with e(): they come from the database.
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

        echo '<svg class="chart" viewBox="0 0 600 ' . $height . '" role="img" aria-label="' . e($title) . '">';
        echo '<title>' . e($title) . '</title>';
        $y = 5;
        foreach ($values as $label => $value) {
            $width = $value > 0 ? max(3, round($barArea * $value / $max)) : 0;
            $class = isset($classes[$label]) ? $classes[$label] : 'chart-bar';
            echo '<text class="chart-label" x="' . ($labelWidth - 8) . '" y="' . ($y + 19) . '" text-anchor="end">'
                . e(self::shorten($label, 24)) . '</text>';
            echo '<rect class="' . e($class) . '" x="' . $labelWidth . '" y="' . ($y + 4) . '" width="' . $width
                . '" height="' . ($rowHeight - 10) . '" rx="3"><title>' . e($label . ': ' . $value) . '</title></rect>';
            echo '<text class="chart-value" x="' . ($labelWidth + $width + 6) . '" y="' . ($y + 19) . '">' . (int) $value . '</text>';
            $y += $rowHeight;
        }
        echo '</svg>';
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
        echo '<div class="chart-pie">';
        echo '<svg class="chart" viewBox="0 0 200 200" role="img" aria-label="' . e($title) . '">';
        echo '<title>' . e($title) . '</title>';
        $angle = -M_PI / 2; // start at the top
        foreach ($values as $status => $value) {
            if ($value === 0) {
                continue;
            }
            $tip = e(statusLabel($status) . ': ' . $value);
            if ($value === $total) { // a single slice is a full circle (an arc cannot draw 360 degrees)
                echo '<circle class="chart-status-' . e($status) . '" cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '"><title>' . $tip . '</title></circle>';
                break;
            }
            $end = $angle + 2 * M_PI * $value / $total;
            $x1 = round($cx + $r * cos($angle), 2);
            $y1 = round($cy + $r * sin($angle), 2);
            $x2 = round($cx + $r * cos($end), 2);
            $y2 = round($cy + $r * sin($end), 2);
            $largeArc = ($end - $angle) > M_PI ? 1 : 0;
            echo '<path class="chart-status-' . e($status) . '" d="M' . $cx . ',' . $cy . ' L' . $x1 . ',' . $y1
                . ' A' . $r . ',' . $r . ' 0 ' . $largeArc . ' 1 ' . $x2 . ',' . $y2 . ' Z"><title>' . $tip . '</title></path>';
            $angle = $end;
        }
        echo '</svg>';

        echo '<ul class="chart-legend">';
        foreach ($values as $status => $value) {
            echo '<li><span class="chart-swatch chart-status-' . e($status) . '"></span>'
                . e(statusLabel($status)) . ' <strong>' . (int) $value . '</strong></li>';
        }
        echo '</ul></div>';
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

        echo '<svg class="chart" viewBox="0 0 600 210" role="img" aria-label="' . e($title) . '">';
        echo '<title>' . e($title) . '</title>';
        echo '<line class="chart-axis" x1="' . $left . '" y1="' . $bottom . '" x2="' . $right . '" y2="' . $bottom . '"/>';

        $points = array();
        $i = 0;
        foreach ($values as $label => $value) {
            $x = $count > 1 ? round($left + $i * $step) : round(($left + $right) / 2);
            $y = round($bottom - ($bottom - $top) * $value / $max);
            $points[] = array($x, $y, $label, $value);
            $i++;
        }
        if ($count > 1) {
            $coords = array();
            foreach ($points as $point) {
                $coords[] = $point[0] . ',' . $point[1];
            }
            echo '<polyline class="chart-line" points="' . implode(' ', $coords) . '"/>';
        }
        foreach ($points as $point) {
            list($x, $y, $label, $value) = $point;
            echo '<circle class="chart-dot" cx="' . $x . '" cy="' . $y . '" r="5"><title>' . e($label . ': ' . $value) . '</title></circle>';
            echo '<text class="chart-value" x="' . $x . '" y="' . ($y - 10) . '" text-anchor="middle">' . (int) $value . '</text>';
            echo '<text class="chart-label" x="' . $x . '" y="' . ($bottom + 20) . '" text-anchor="middle">' . e($label) . '</text>';
        }
        echo '</svg>';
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

        echo '<svg class="chart" viewBox="0 0 600 ' . $height . '" role="img" aria-label="' . e($title) . '">';
        echo '<title>' . e($title) . '</title>';
        $y = 5;
        foreach ($values as $status => $value) {
            $width = max(4, round($maxWidth * $value / $first));
            $share = round(100 * $value / $first);
            echo '<text class="chart-label" x="150" y="' . ($y + 23) . '" text-anchor="end">' . e(statusLabel($status)) . '</text>';
            echo '<rect class="chart-status-' . e($status) . '" x="' . round($centre - $width / 2) . '" y="' . ($y + 4)
                . '" width="' . $width . '" height="' . ($rowHeight - 10) . '" rx="3"><title>'
                . e(statusLabel($status) . ': ' . $value) . '</title></rect>';
            echo '<text class="chart-value" x="595" y="' . ($y + 23) . '" text-anchor="end">' . (int) $value . ' (' . $share . '%)</text>';
            $y += $rowHeight;
        }
        echo '</svg>';
    }

    private static function emptyChart()
    {
        echo '<p class="muted">No data for these filters.</p>';
    }

    private static function shorten($text, $length)
    {
        $text = (string) $text;
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length - 1) . '…' : $text;
    }
}
