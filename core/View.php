<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/views/layout/Layout.php';

// Base class of all views. A page view extends it and implements render($data).
abstract class View
{
    abstract public function render(array $data);

    // Every dynamic value printed in HTML must go through this.
    protected function e($value)
    {
        return e($value);
    }

    protected function header($title)
    {
        Layout::header($title);
    }

    protected function footer()
    {
        Layout::footer();
    }
}
