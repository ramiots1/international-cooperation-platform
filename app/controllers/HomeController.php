<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/SiteContent.php';
require_once ROOT . '/app/views/home/HomeView.php';

class HomeController extends Controller
{
    public function index()
    {
        // The introduction text and the carousel slides come from the site_contents table.
        $content = new SiteContent();

        $view = new HomeView();
        $view->render(array(
            'title'  => 'Home',
            'slides' => $content->slides(),
            'intro'  => $content->findByKey('home_intro'),
        ));
    }
}
