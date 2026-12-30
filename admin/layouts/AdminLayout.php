<?php
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Frame of the administration module: same structure as the workspace, own colours (see workspace.css).
class AdminLayout extends WorkspaceLayout
{
    protected static $theme = 'admin';
    protected static $areaLabel = 'Administration';

    protected static function menu($role)
    {
        return array(
            'Dashboard'      => array('admin', 'dashboard'),
            'Projects'       => array('consult', 'index'),
            'Statistics'     => array('stats', 'index'),
            'Users'          => array('admin', 'users'),
            'Reference data' => array('admin', 'reference'),
            'Site contents'  => array('content', 'index'),
            'Audit log'      => array('audit', 'index'),
            'Partners'       => array('partner', 'index'),
            'Map'            => array('map', 'index'),
            'Public site'    => array('home', 'index'),
        );
    }
}
