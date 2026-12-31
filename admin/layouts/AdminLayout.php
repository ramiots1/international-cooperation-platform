<?php
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Frame of the administration module: same structure as the workspace, own menu and area label.
class AdminLayout extends WorkspaceLayout
{
    protected static $areaLabel = 'Administration';

    protected static function menu($role)
    {
        return array(
            'Dashboard'      => array('admin', 'dashboard'),
            'Projects'       => array('consult', 'index'),
            'Statistics'     => array('stats', 'index'),
            // A group: shown as one "Manage" dropdown, so the whole menu fits on one line.
            'Manage'         => array(
                'Users'          => array('admin', 'users'),
                'Reference data' => array('admin', 'reference'),
                'Site contents'  => array('content', 'index'),
                'Audit log'      => array('audit', 'index'),
            ),
            'Partners'       => array('partner', 'index'),
            'Map'            => array('map', 'index'),
            'Public site'    => array('home', 'index'),
        );
    }
}
