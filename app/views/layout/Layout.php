<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/views/components/FlashMessage.php';

// Shared page frame: <head>, header with navigation, footer.
class Layout
{
    // CSS files loaded on every page (they all live in public/css/).
    private static $styles = array('global', 'layout', 'responsive');

    // Menu entries per role: label => array(page, action). Other roles are added with their pages.
    private static function menuFor($role)
    {
        return array(
            'Accueil' => array('home', 'index'),
        );
    }

    public static function header($title)
    {
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : 'guest';
        ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title . ' - ' . APP_NAME); ?></title>
    <?php foreach (self::$styles as $style) { ?>
    <link rel="stylesheet" href="public/css/<?php echo $style; ?>.css">
    <?php } ?>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php?page=home"><?php echo e(APP_NAME); ?></a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-burger" aria-label="Menu">&#9776;</label>
        <nav class="main-nav">
            <ul>
                <?php foreach (self::menuFor($role) as $label => $target) { ?>
                <li><a href="index.php?page=<?php echo e($target[0]); ?>&amp;action=<?php echo e($target[1]); ?>"><?php echo e($label); ?></a></li>
                <?php } ?>
            </ul>
        </nav>
    </div>
</header>
<main class="container site-main">
        <?php
        FlashMessage::render();
    }

    public static function footer()
    {
        ?>
</main>
<footer class="site-footer">
    <div class="container">
        <p><?php echo e(APP_NAME); ?> &mdash; ESI, projet TDW 2026-2027</p>
    </div>
</footer>
</body>
</html>
        <?php
    }
}
