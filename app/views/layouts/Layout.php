<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/core/Auth.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/FlashMessage.php';
require_once ROOT . '/app/views/components/ThemeToggle.php';
require_once ROOT . '/app/views/components/ConfirmDialog.php';

// PUBLIC SITE frame: header + footer. Used by the landing page and the error pages of guests.
// Authentication pages use AuthLayout; logged-in areas use WorkspaceLayout (and its Admin / Gestionnaire variants).
// head() and scripts() are shared by the three layouts: same <head>, same scripts, on every page.
class Layout
{
    // Our stylesheets after Bootstrap: tokens, then shared components. responsive.css is always added last.
    protected static $styles = array('theme', 'app');

    // Links of the public navigation: label => anchor on the landing page.
    private static $links = array(
        'About'                     => 'about',
        'The Platform'              => 'platform',
        'Project Lifecycle'         => 'lifecycle',
    );

    // <!DOCTYPE> to </head>. $styles = our CSS files (public/css/<name>.css), in order.
    // Every file is linked through asset() (core/Helpers.php), so a changed file is never read from an old cache.
    public static function head($title, array $styles)
    {
        ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title . ' - ' . APP_NAME) ?></title>
    <script>
        // Theme before the CSS is painted (no flash): the saved choice, otherwise the system setting.
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('theme'); } catch (e) { /* storage blocked: use the system setting */ }
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="<?= e(asset('public/vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <?php foreach ($styles as $style) { ?>
    <link rel="stylesheet" href="<?= e(asset('public/css/' . $style . '.css')) ?>">
    <?php } ?>
</head>
        <?php
    }

    // End of every page: the toast area, then jQuery, Bootstrap (with Popper), app.js and the page's scripts.
    public static function scripts(array $scripts)
    {
        ?>
<div id="toasts" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
<?php ConfirmDialog::render(); ?>
<script src="<?= e(asset('public/js/vendor/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('public/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('public/js/app.js')) ?>"></script>
<?php foreach ($scripts as $script) { ?>
<script src="<?= e(asset('public/js/' . $script . '.js')) ?>"></script>
<?php } ?>
        <?php
    }

    public static function stylesheets(array $extraStyles)
    {
        return array_merge(static::$styles, $extraStyles, array('responsive'));
    }

    public static function header($title, $extraStyles = array())
    {
        self::head($title, self::stylesheets($extraStyles));
        ?>
<body class="site-body">
<nav class="navbar navbar-expand-lg app-header" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand app-brand" href="index.php?page=home"><?= e(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu"
                aria-controls="main-menu" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-menu">
            <ul class="navbar-nav me-auto">
                <?php foreach (self::$links as $label => $anchor) { ?>
                <li class="nav-item"><a class="nav-link" href="index.php?page=home#<?= e($anchor) ?>"><?= e($label) ?></a></li>
                <?php } ?>
            </ul>
            <div class="app-header-end">
                <?php ThemeToggle::render(); ?>
                <?php if (Auth::check()) {
                    $home = Auth::homeFor(Auth::user()['role']); ?>
                    <a href="index.php?page=<?= e($home[0]) ?>&amp;action=<?= e($home[1]) ?>">My workspace</a>
                    <form method="post" action="index.php?page=auth&amp;action=logout">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-small">Log out</button>
                    </form>
                <?php } else { ?>
                    <a href="index.php?page=auth&amp;action=login">Login</a>
                    <a class="btn btn-small" href="index.php?page=auth&amp;action=register">Create an account</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>
<main class="site-main">
        <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        ?>
</main>
<footer class="app-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-3">
        <p><?= e(APP_FULL_NAME) ?> · TDW project 2026–2027, ESI</p>
        <nav aria-label="Footer">
            <a href="index.php?page=home">Home</a>
            <?php if (!Auth::check()) { ?>
                <a href="index.php?page=auth&amp;action=login">Login</a>
                <a href="index.php?page=auth&amp;action=register">Create an account</a>
            <?php } ?>
        </nav>
    </div>
</footer>
<?php self::scripts($scripts); ?>
</body>
</html>
        <?php
    }
}
