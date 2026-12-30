<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/core/Auth.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/FlashMessage.php';

// PUBLIC SITE frame: sticky header + dark footer. Used by the landing page and the error pages of guests.
// Authentication pages use AuthLayout; logged-in areas use WorkspaceLayout (and its Admin / Gestionnaire variants).
class Layout
{
    // Stylesheets of the frame. responsive.css is always added last so that it can override the others.
    protected static $styles = array('global', 'layout');

    // Links of the public navigation: label => anchor on the landing page.
    private static $links = array(
        'About'                   => 'about',
        'The Platform'            => 'platform',
        'Project Lifecycle'       => 'lifecycle',
        'International Cooperation' => 'cooperation',
    );

    public static function stylesheets(array $extraStyles)
    {
        return array_merge(static::$styles, $extraStyles, array('responsive'));
    }

    public static function header($title, $extraStyles = array())
    {
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title . ' - ' . APP_NAME); ?></title>
    <?php foreach (self::stylesheets($extraStyles) as $style) { ?>
    <link rel="stylesheet" href="public/css/<?php echo $style; ?>.css">
    <?php } ?>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php?page=home" aria-label="International Cooperation home">
            <span class="brand-mark">ICP</span>
            <span class="brand-sub">Research &amp; Cooperation</span>
        </a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-burger" aria-label="Open the menu"><span></span><span></span><span></span></label>
        <nav class="main-nav" aria-label="Main navigation">
            <ul class="nav-links">
                <?php foreach (self::$links as $label => $anchor) { ?>
                <li><a href="index.php?page=home#<?php echo e($anchor); ?>"><?php echo e($label); ?></a></li>
                <?php } ?>
            </ul>
            <div class="nav-actions">
                <?php if (Auth::check()) {
                    $home = Auth::homeFor(Auth::user()['role']); ?>
                    <a class="btn btn-small btn-outline" href="index.php?page=<?php echo e($home[0]); ?>&amp;action=<?php echo e($home[1]); ?>">My workspace</a>
                    <form method="post" action="index.php?page=auth&amp;action=logout">
                        <?php echo Csrf::field(); ?>
                        <button type="submit" class="btn btn-small btn-gold">Log out</button>
                    </form>
                <?php } else { ?>
                    <a class="btn btn-small btn-outline" href="index.php?page=auth&amp;action=login">Login</a>
                    <a class="btn btn-small btn-gold" href="index.php?page=auth&amp;action=register">Register</a>
                <?php } ?>
            </div>
        </nav>
    </div>
</header>
<main class="site-main">
        <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <span class="brand-mark">International Cooperation</span>
            <p>A national platform for monitoring international cooperation and research projects across Algerian higher education institutions.</p>
        </div>
        <div>
            <h3>Quick navigation</h3>
            <ul>
                <?php foreach (self::$links as $label => $anchor) { ?>
                <li><a href="index.php?page=home#<?php echo e($anchor); ?>"><?php echo e($label); ?></a></li>
                <?php } ?>
            </ul>
        </div>
        <div>
            <h3>Platform</h3>
            <ul>
                <li><a href="index.php?page=auth&amp;action=login">Login</a></li>
                <li><a href="index.php?page=auth&amp;action=register">Create an account</a></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> ICP. All rights reserved.</p>
    </div>
</footer>
<?php if (!empty($scripts)) { ?>
<script src="public/js/vendor/jquery.min.js"></script>
<?php foreach ($scripts as $script) { ?>
<script src="public/js/<?php echo $script; ?>.js"></script>
<?php } } ?>
</body>
</html>
        <?php
    }
}
