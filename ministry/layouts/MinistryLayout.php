<?php
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Frame of the ministry module (national, read-only consultation): own colours (see workspace.css).
class MinistryLayout extends WorkspaceLayout
{
    protected static $theme = 'ministry';
    protected static $areaLabel = 'Ministry';
}
