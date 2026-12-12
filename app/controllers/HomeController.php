<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/views/home/HomeView.php';

class HomeController extends Controller
{
    // Temporary page: proves that routing + layout work (replaced in Phase 2).
    public function index()
    {
        $view = new HomeView();
        $view->render(array('title' => 'Accueil'));
    }
}
