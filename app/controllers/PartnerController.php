<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/Country.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/views/partners/PartnerDirectoryView.php';
require_once ROOT . '/app/views/partners/PartnerShowView.php';

// Partner directory, partner page and the autocomplete used by the project forms.
// Open to every logged-in role. The counts are national figures; the list of projects on a
// partner page only shows the projects the user may read (Project::readScope()).
class PartnerController extends Controller
{
    private static $continents = array('Africa', 'Europe', 'Asia', 'North America', 'South America', 'Oceania');

    public function index()
    {
        $this->requireLogin();
        // Filters come from the URL; each one is checked against a whitelist or the database.
        $filters = array(
            'q'            => mb_substr(trim($this->request->get('q', '')), 0, 100),
            'country_id'   => null,
            'continent'    => '',
            'partner_type' => '',
            'programme_id'   => null,
            'institution_id' => null,
            'year_from'      => $this->year('year_from'),
            'year_to'        => $this->year('year_to'),
        );
        $programmes = new Programme();
        $institutions = new Institution();
        $programmeRows = $programmes->all();
        $institutionRows = $institutions->all();
        $filters['programme_id'] = $this->idIn($programmeRows, 'programme_id');
        $filters['institution_id'] = $this->idIn($institutionRows, 'institution_id');
        $countries = $this->countries();
        $countryId = $this->request->get('country_id', '');
        foreach ($countries as $country) {
            if ((string) $country['id'] === $countryId) {
                $filters['country_id'] = (int) $country['id'];
            }
        }
        $continent = $this->request->get('continent', '');
        if (in_array($continent, self::$continents, true)) {
            $filters['continent'] = $continent;
        }
        $type = $this->request->get('partner_type', '');
        if (isset(Partner::$types[$type])) {
            $filters['partner_type'] = $type;
        }

        $partners = new Partner();
        $view = new PartnerDirectoryView($this->layoutForRole());
        $view->render(array(
            'title'      => 'Partners',
            'filters'    => $filters,
            'partners'   => $partners->directory($filters),
            'countries'  => $countries,
            'continents' => self::$continents,
            'types'      => Partner::$types,
            'programmes'   => $programmeRows,
            'institutions' => $institutionRows,
        ));
    }

    private function idIn(array $rows, $key)
    {
        $value = $this->request->get($key, '');
        foreach ($rows as $row) {
            if ((string) $row['id'] === $value) {
                return (int) $row['id'];
            }
        }
        return null;
    }

    private function year($key)
    {
        $value = $this->request->get($key, '');
        return (ctype_digit($value) && (int) $value >= 2000 && (int) $value <= 2100) ? (int) $value : null;
    }

    public function show()
    {
        $this->requireLogin();
        $id = $this->request->get('id', '');
        $partners = new Partner();
        $partner = ctype_digit($id) ? $partners->findWithCounts((int) $id) : null;
        if ($partner === null) {
            require_once ROOT . '/app/controllers/ErrorController.php';
            $error = new ErrorController();
            $error->notFound();
            return;
        }

        $view = new PartnerShowView($this->layoutForRole());
        $view->render(array(
            'title'        => $partner['name'],
            'partner'      => $partner,
            'types'        => Partner::$types,
            'projects'     => $partners->projectsOf($partner['id'], Auth::user()),
            'institutions' => $partners->institutionsOf($partner['id']),
            // holder / institution open their project page; gestionnaire / admin the read-only consultation page
            'projectPage'  => (Auth::hasRole('gestionnaire') || Auth::hasRole('admin')) ? 'consult' : 'project',
        ));
    }

    // Ajax (GET): index.php?page=partner&action=search&q=lund[&country_id=2] -> JSON list for the autocomplete.
    // Read-only, so no CSRF token is needed; the answer is built with .text() on the browser side.
    public function search()
    {
        if (!Auth::check()) {
            http_response_code(403);
            $this->json(false, 'Please log in.');
        }
        $term = mb_substr(trim($this->request->get('q', '')), 0, 100);
        $countryId = $this->request->get('country_id', '');
        $partners = new Partner();
        $rows = mb_strlen($term) < 2 ? array() : $partners->search($term, ctype_digit($countryId) ? (int) $countryId : null);
        $this->json(true, '', $rows);
    }

    private function countries()
    {
        $countries = new Country();
        return $countries->activeOrCurrent();
    }
}
