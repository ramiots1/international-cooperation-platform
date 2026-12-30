<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/PartnerMap.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/views/map/MapView.php';

// World map of the international partners (PDF §7), for every logged-in user, like the partner directory.
//   index   -> the page (Leaflet map + filters + side panel), drawn by public/js/map.js
//   countries -> JSON: one marker per partner country, with its counts
//   country   -> JSON: partners, Algerian institutions and shared projects of one country (?iso2=SE)
// Both JSON actions are GET and read-only, so they need no CSRF token. The browser inserts every value with .text().
class MapController extends Controller
{
    private static $results = array('all' => 'All projects', 'submitted' => 'Submitted or later', 'accepted' => 'Accepted');

    public function index()
    {
        $this->requireLogin();
        $options = $this->filterOptions();
        $view = new MapView($this->layoutForRole());
        $view->render(array(
            'title'   => 'Map of international partners',
            'filters' => $this->readFilters($options),
            'options' => $options,
        ));
    }

    public function countries()
    {
        $this->requireLoginJson();
        $map = new PartnerMap();
        $this->json(true, '', array('countries' => $map->countries($this->readFilters($this->filterOptions()))));
    }

    public function country()
    {
        $this->requireLoginJson();
        $iso2 = $this->request->get('iso2', '');
        $map = new PartnerMap();
        $country = preg_match('/^[A-Z]{2}$/', $iso2) ? $map->findCountry($iso2) : null;
        if ($country === null) {
            http_response_code(404);
            $this->json(false, 'Unknown country.');
        }
        $filters = $this->readFilters($this->filterOptions());

        $projects = array();
        foreach ($map->projectsOf($country['id'], $filters, Auth::user()) as $row) {
            $projects[] = array(
                'url'         => $this->projectUrl($row['id']),
                'reference'   => $row['reference'],
                'title'       => $row['title'],
                'status'      => $row['status'],
                'statusLabel' => statusLabel($row['status']),
                'institution' => $row['institution'],
                'partners'    => $row['partners'],
            );
        }
        $partners = array();
        foreach ($map->partnersOf($country['id'], $filters) as $row) {
            $partners[] = array(
                'url'      => 'index.php?page=partner&action=show&id=' . (int) $row['id'],
                'name'     => $row['name'],
                'city'     => $row['city'],
                'projects' => (int) $row['projects'],
                'accepted' => (int) $row['accepted'],
            );
        }
        $this->json(true, '', array(
            'country'      => array('iso2' => $country['iso2'], 'name' => $country['name'], 'continent' => $country['continent']),
            'partners'     => $partners,
            'institutions' => $map->institutionsOf($country['id'], $filters),
            'projects'     => $projects,
        ));
    }

    // The gestionnaire and the admin open the read-only consultation page; the others their project page.
    private function projectUrl($projectId)
    {
        if (Auth::hasRole('gestionnaire') || Auth::hasRole('admin')) {
            return 'index.php?page=consult&action=show&id=' . (int) $projectId;
        }
        return 'index.php?page=project&action=show&id=' . (int) $projectId;
    }

    private function requireLoginJson()
    {
        if (!Auth::check()) {
            http_response_code(403);
            $this->json(false, 'Please log in.');
        }
    }

    private function filterOptions()
    {
        $programmes = new Programme();
        $institutions = new Institution();
        return array(
            'programmes'   => $programmes->all(),
            'institutions' => $institutions->all(),
            'results'      => self::$results,
        );
    }

    // Same checks as the other filter forms: ids must exist, years in a range, result in the whitelist.
    private function readFilters(array $options)
    {
        $result = $this->request->get('result', 'all');
        return array(
            'programme_id'   => $this->idIn($options['programmes'], 'programme_id'),
            'institution_id' => $this->idIn($options['institutions'], 'institution_id'),
            'year_from'      => $this->year('year_from'),
            'year_to'        => $this->year('year_to'),
            'result'         => isset(self::$results[$result]) ? $result : 'all',
        );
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
}
