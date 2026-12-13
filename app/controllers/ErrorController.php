<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/views/errors/ErrorView.php';

class ErrorController extends Controller
{
    public function notFound()
    {
        http_response_code(404);
        $view = new ErrorView();
        $view->render(array(
            'code'    => 404,
            'title'   => 'Page not found',
            'message' => 'The page you requested does not exist.',
        ));
    }

    public function forbidden()
    {
        http_response_code(403);
        $view = new ErrorView();
        $view->render(array(
            'code'    => 403,
            'title'   => 'Access denied',
            'message' => 'You do not have permission to access this page.',
        ));
    }
}
