<?php
require_once ROOT . '/app/views/layouts/Layout.php';

// Frame of the logged-in areas (porteur, institution). AdminLayout and GestionnaireLayout extend it
// with their own menu and area label (shown next to the platform name).
class WorkspaceLayout extends Layout
{
    protected static $areaLabel = 'Workspace';

    // Menu entries: label => array(page, action), or label => array(label => array(page, action), ...)
    // for a group shown as a dropdown (admin). The menu is only for comfort:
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

    // True when a menu entry is the page being shown: it is then written in semibold (aria-current).
    // An entry whose action is "index" stays current on the other actions of its page (e.g. a project page).
    protected static function isCurrent(array $target)
    {
        $page = isset($_GET['page']) ? $_GET['page'] : 'home';
        $action = isset($_GET['action']) ? $_GET['action'] : 'index';
        return $page === $target[0] && ($action === $target[1] || $target[1] === 'index');
    }

    // A group is current when one of its entries is.
    protected static function isGroupCurrent(array $group)
    {
        foreach ($group as $target) {
            if (static::isCurrent($target)) {
                return true;
            }
        }
        return false;
    }

    public static function header($title, $extraStyles = array())
    {
        $user = Auth::user();
        $role = $user === null ? 'guest' : $user['role'];
        self::head($title, self::stylesheets($extraStyles));
        ?>
<body class="workspace-body">
<nav class="navbar navbar-expand-lg app-header" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand app-brand" href="index.php?page=home"><?= e(APP_NAME) ?><span class="app-area"><?= e(static::$areaLabel) ?></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu"
                aria-controls="main-menu" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-menu">
            <ul class="navbar-nav me-auto">
                <?php foreach (static::menu($role) as $label => $target) { ?>
                    <?php if (!isset($target[0])) { /* a group: Bootstrap dropdown */ ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?= static::isGroupCurrent($target) ? ' active' : '' ?>" href="#" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false"><?= e($label) ?></a>
                    <ul class="dropdown-menu">
                        <?php foreach ($target as $subLabel => $subTarget) { ?>
                            <?php $current = static::isCurrent($subTarget); ?>
                        <li><a class="dropdown-item<?= $current ? ' active' : '' ?>"<?= $current ? ' aria-current="page"' : '' ?>
                               href="index.php?page=<?= e($subTarget[0]) ?>&amp;action=<?= e($subTarget[1]) ?>"><?= e($subLabel) ?></a></li>
                        <?php } ?>
                    </ul>
                </li>
                    <?php continue; } ?>
                    <?php $current = static::isCurrent($target); ?>
                <li class="nav-item">
                    <a class="nav-link<?= $current ? ' active' : '' ?>"<?= $current ? ' aria-current="page"' : '' ?>
                       href="index.php?page=<?= e($target[0]) ?>&amp;action=<?= e($target[1]) ?>"><?= e($label) ?></a>
                </li>
                <?php } ?>
            </ul>
            <div class="app-header-end">
                <?php if ($user !== null) { ?>
                    <span><?= e($user['name']) ?></span>
                <?php } ?>
                <?php ThemeToggle::render(); ?>
                <?php if ($user !== null) { ?>
                    <form method="post" action="index.php?page=auth&amp;action=logout">
                        <?= Csrf::field() ?>
                        <button type="submit" class="link-button">Log out</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>
<main class="container app-main">
        <?php
        FlashMessage::render();
    }

    public static function footer($scripts = array())
    {
        ?>
</main>
<footer class="app-footer">
    <div class="container"><p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · <?= e(APP_FULL_NAME) ?></p></div>
</footer>
<?php self::scripts($scripts); ?>
</body>
</html>
        <?php
    }
}
