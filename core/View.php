<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/views/layouts/Layout.php';

// Base class of all views. A page view extends it and implements render($data).
// $layout names the layout class that draws the page frame (public site by default).
abstract class View
{
    protected $layout = 'Layout';

    // A page shared by several areas (e.g. the partner directory) can be drawn in the frame of the
    // current user's area: the controller passes the layout class name.
    public function __construct($layout = null)
    {
        if ($layout !== null) {
            $this->layout = $layout;
        }
    }

    abstract public function render(array $data);

    // Every dynamic value printed in HTML must go through this.
    protected function e($value)
    {
        return e($value);
    }

    // Error message under a form field (nothing when the field has no error).
    protected function fieldError($name, array $errors)
    {
        if (isset($errors[$name])) {
            echo '<span class="field-error">' . $this->e($errors[$name]) . '</span>';
        }
    }

    protected function header($title, $extraStyles = array())
    {
        call_user_func(array($this->layout, 'header'), $title, $extraStyles);
    }

    protected function footer($scripts = array())
    {
        call_user_func(array($this->layout, 'footer'), $scripts);
    }
}
