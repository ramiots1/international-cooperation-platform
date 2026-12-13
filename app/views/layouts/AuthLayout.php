<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/views/components/FlashMessage.php';

// Frame of the login / registration pages: split screen, NO public header or footer.
class AuthLayout
{
    public static function header($title, $extraStyles = array())
    {
        $styles = array_merge(array('global', 'forms', 'auth'), $extraStyles, array('responsive'));
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title . ' - ' . APP_NAME); ?></title>
    <?php foreach ($styles as $style) { ?>
    <link rel="stylesheet" href="public/css/<?php echo $style; ?>.css">
    <?php } ?>
</head>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-brand">
        <a class="brand" href="index.php?page=home" aria-label="ICP home">
            <span class="brand-mark">ICP</span>
            <span class="brand-sub">Research &amp; Cooperation</span>
        </a>
        <div class="auth-brand-body">
            <h2>Connecting Research. Empowering Cooperation. Tracking Impact.</h2>
            <p>The national platform for monitoring international research and cooperation projects across Algerian higher education institutions.</p>
        </div>
        <p class="auth-brand-foot">Record ideas, follow projects and understand outcomes, in one place.</p>
    </aside>
    <main class="auth-panel">
        <div class="auth-card">
            <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        // jQuery and app.js (show/hide password) are always loaded on authentication pages.
        $scripts = array_merge(array('app'), $scripts);
        ?>
        </div>
    </main>
</div>
<script src="public/js/vendor/jquery.min.js"></script>
<?php foreach ($scripts as $script) { ?>
<script src="public/js/<?php echo $script; ?>.js"></script>
<?php } ?>
</body>
</html>
        <?php
    }
}
