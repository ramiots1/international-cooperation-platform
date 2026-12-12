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
            'title'   => 'Page introuvable',
            'message' => "La page demandée n'existe pas.",
        ));
    }

    public function forbidden()
    {
        http_response_code(403);
        $view = new ErrorView();
        $view->render(array(
            'code'    => 403,
            'title'   => 'Accès refusé',
            'message' => "Vous n'avez pas le droit d'accéder à cette page.",
        ));
    }
}
