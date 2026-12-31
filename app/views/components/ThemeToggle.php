<?php
// Light / dark theme button, shown in the header of every layout.
// The page does not know the theme on the server (it is stored in the browser), so the button is
// printed with both icons; CSS shows the moon in light mode and the sun in dark mode (app.css),
// and public/js/app.js sets aria-label / aria-pressed and switches the theme on click.
class ThemeToggle
{
    public static function render()
    {
        ?>
        <button type="button" class="theme-toggle" aria-label="Switch to dark theme" aria-pressed="false">
            <svg class="icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
            <svg class="icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
        <?php
    }
}
