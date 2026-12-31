<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/views/components/FlashMessage.php';
require_once ROOT . '/app/views/layouts/Layout.php';

// Frame of the login / registration pages: split screen, NO public header or footer.
// Same <head> and scripts as the other layouts (Layout::head(), Layout::scripts()).
class AuthLayout
{
    public static function header($title, $extraStyles = array())
    {
        Layout::head($title, array_merge(array('theme', 'app', 'auth'), $extraStyles, array('responsive')));
        ?>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-brand">
        <a class="brand" href="index.php?page=home">
            <span class="brand-mark"><?= e(APP_NAME) ?></span>
            <span class="brand-sub"><?= e(APP_FULL_NAME) ?></span>
        </a>
        <div class="auth-brand-body">
            <h2>Connecting Research. Empowering Cooperation. Tracking Impact.</h2>
            <p>The national platform for monitoring international research and cooperation projects across Algerian higher education institutions.</p>
        </div>
        <?php // Inline drawing (not an <img>) so that currentColor follows the theme: one dot per stage, the last one reached. ?>
        <svg class="auth-lifecycle" width="240" height="40" viewBox="0 0 240 40" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M12 20h216"/>
            <circle cx="12" cy="20" r="8" fill="var(--app-page)"/>
            <circle cx="66" cy="20" r="8" fill="var(--app-page)"/>
            <circle cx="120" cy="20" r="8" fill="var(--app-page)"/>
            <circle cx="174" cy="20" r="8" fill="var(--app-page)"/>
            <circle class="reached" cx="228" cy="20" r="10" fill="currentColor" stroke="currentColor"/>
        </svg>
        <p class="auth-brand-foot">Record ideas, follow projects and understand outcomes, in one place.</p>
    </aside>
    <main class="auth-panel">
        <div class="auth-toggle"><?php ThemeToggle::render(); ?></div>
        <div class="auth-card">
            <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        ?>
        </div>
    </main>
</div>
<?php Layout::scripts($scripts); ?>
</body>
</html>
        <?php
    }
}
