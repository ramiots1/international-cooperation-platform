<?php
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Frame of the gestionnaire module (the ministry: national consultation): own menu and area label.
class GestionnaireLayout extends WorkspaceLayout
{
    protected static $areaLabel = 'Ministry';
}
