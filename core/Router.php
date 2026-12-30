<?php
// Turns index.php?page=<page>&action=<action> into Controller::action().
class Router
{
    // The whitelist: only these pages exist. page => array(module folder, controller class).
    // Modules: 'app' (public site, authentication, porteurs), 'institution', 'gestionnaire', 'admin'.
    private static $pages = array(
        'home'     => array('app', 'HomeController'),
        'auth'     => array('app', 'AuthController'),
        'project'  => array('app', 'ProjectController'),
        'document' => array('app', 'DocumentController'),
        'partner'  => array('app', 'PartnerController'),
        'consult'  => array('app', 'ConsultationController'),
        'stats'    => array('app', 'StatisticsController'),
        'map'      => array('app', 'MapController'),
        'institution'  => array('institution', 'InstitutionController'),
        'admin'    => array('admin', 'AdminController'),
        'content'  => array('admin', 'ContentController'),
        'audit'    => array('admin', 'AuditController'),
        'gestionnaire' => array('gestionnaire', 'GestionnaireController'),
        'error'    => array('app', 'ErrorController'),
    );

    public static function dispatch(Request $request)
    {
        $page   = $request->get('page', 'home');
        $action = $request->get('action', 'index');

        // Unknown page, or an action name with strange characters: 404.
        if (!isset(self::$pages[$page]) || !preg_match('/^[a-z][A-Za-z]*$/', $action)) {
            self::notFound();
            return;
        }

        list($module, $controllerName) = self::$pages[$page];
        require_once ROOT . '/' . $module . '/controllers/' . $controllerName . '.php';
        $controller = new $controllerName($request);

        // is_callable() is false for protected/private methods, so helper methods of the
        // base Controller can never be reached from the URL.
        if (!method_exists($controller, $action) || !is_callable(array($controller, $action))) {
            self::notFound();
            return;
        }

        $controller->$action();
    }

    private static function notFound()
    {
        require_once ROOT . '/app/controllers/ErrorController.php';
        $controller = new ErrorController();
        $controller->notFound();
    }
}
