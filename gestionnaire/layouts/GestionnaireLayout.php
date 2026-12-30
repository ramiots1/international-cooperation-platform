<?php
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Frame of the gestionnaire module (the ministry: national consultation): own colours (see workspace.css).
class GestionnaireLayout extends WorkspaceLayout
{
    protected static $theme = 'gestionnaire';
    protected static $areaLabel = 'Ministry';
}
