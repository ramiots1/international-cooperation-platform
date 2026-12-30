<?php
require_once ROOT . '/app/views/layouts/Layout.php';

// Frame of the logged-in areas (porteur, institution). AdminLayout and GestionnaireLayout extend it
// with their own colours and label, so each area looks different from the public site.
class WorkspaceLayout extends Layout
{
    protected static $styles = array('global', 'workspace');
    protected static $theme = 'workspace';
    protected static $areaLabel = 'Workspace';

    // Menu entries: label => array(page, action). The menu is only for comfort:
    // every controller action also checks the role on the server.
    protected static function menu($role)
    {
        $menu = array();
        if ($role === 'porteur') {
            $menu['My projects'] = array('project', 'index');
        } elseif ($role === 'institution') {
            $menu['My institution'] = array('institution', 'index');
            $menu['Search projects'] = array('consult', 'index');
            $menu['Statistics'] = array('stats', 'index');
        } elseif ($role === 'admin') {
            $menu['Dashboard'] = array('admin', 'dashboard');
        } elseif ($role === 'gestionnaire') {
            $menu['Dashboard'] = array('gestionnaire', 'dashboard');
            $menu['National table'] = array('consult', 'index');
            $menu['Statistics'] = array('stats', 'index');
            $menu['Pending institutions'] = array('gestionnaire', 'institutions');
        }
        if ($role !== 'guest') {
            $menu['Partners'] = array('partner', 'index');
            $menu['Map'] = array('map', 'index');
        }
        $menu['Public site'] = array('home', 'index');
        return $menu;
    }

    public static function header($title, $extraStyles = array())
    {
        $user = Auth::user();
        $role = $user === null ? 'guest' : $user['role'];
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
<body class="theme-<?php echo e(static::$theme); ?>">
<header class="ws-header">
    <div class="container ws-header-inner">
        <a class="brand" href="index.php?page=home" aria-label="ICP home">
            <span class="brand-mark">ICP</span>
            <span class="area-label"><?php echo e(static::$areaLabel); ?></span>
        </a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-burger" aria-label="Open the menu"><span></span><span></span><span></span></label>
        <nav class="ws-nav" aria-label="Main navigation">
            <ul>
                <?php foreach (static::menu($role) as $label => $target) { ?>
                <li><a href="index.php?page=<?php echo e($target[0]); ?>&amp;action=<?php echo e($target[1]); ?>"><?php echo e($label); ?></a></li>
                <?php } ?>
            </ul>
            <?php if ($user !== null) { ?>
            <div class="ws-user">
                <span><?php echo e($user['name']); ?></span>
                <form method="post" action="index.php?page=auth&amp;action=logout">
                    <?php echo Csrf::field(); ?>
                    <button type="submit" class="btn btn-small btn-gold">Log out</button>
                </form>
            </div>
            <?php } ?>
        </nav>
    </div>
</header>
<main class="container ws-main">
        <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        ?>
</main>
<footer class="ws-footer">
    <div class="container"><p>&copy; <?php echo date('Y'); ?> ICP</p></div>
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
