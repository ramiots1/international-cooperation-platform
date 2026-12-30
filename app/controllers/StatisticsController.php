<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Statistics.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Region.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/views/statistics/StatisticsView.php';

// Dashboard and analysis (PDF §4, §5).
//   gestionnaire, admin -> national figures, every filter;
//   institution         -> the same page limited to its own institution (id from the session).
// Read-only: GET only, nothing is written.
class StatisticsController extends Controller
{
    public function index()
    {
        $this->requireLogin();
        if (!$this->isNational() && !Auth::hasRole('institution')) {
            $this->deny();
        }
        $options = $this->filterOptions();
        $filters = $this->readFilters($options);

        $stats = new Statistics();
        $data = array(
            'title'           => $this->isNational() ? 'National dashboard and analysis' : 'Dashboard of my institution',
            'isNational'      => $this->isNational(),
            'filters'         => $filters,
            'options'         => $options,
            'kpis'            => $stats->kpis($filters),
            'pipeline'        => $stats->pipeline($filters),
            'byStatus'        => $stats->byStatus($filters),
            'submissions'     => $stats->submissionsPerYear($filters),
            'byProgramme'     => $stats->distribution($filters, 'programme'),
            'byType'          => $stats->distribution($filters, 'type'),
            'byYear'          => $stats->distribution($filters, 'year'),
            'byOrigin'        => $stats->byOrigin($filters),
            'partnersCountry' => $stats->partnersByCountry($filters),
            'topPartners'     => $stats->topPartners($filters),
            'failureCauses'   => $stats->failureCauses($filters),
            'failuresProgramme' => $stats->failuresBy($filters, 'programme'),
            'needsByType'     => $stats->supportNeedsByType($filters),
            'recommendations' => $stats->latestRecommendations($filters),
        );
        // Comparisons between institutions and regions only make sense at the national level.
        if ($this->isNational()) {
            $data['byInstitution'] = $stats->distribution($filters, 'institution');
            $data['byRegion'] = $stats->distribution($filters, 'region');
            $data['partnersRegion'] = $stats->partnersByRegion($filters);
            $data['topInstitutions'] = $stats->topInstitutions($filters);
            $data['failuresInstitution'] = $stats->failuresBy($filters, 'institution');
            $data['needsByInstitution'] = $stats->supportNeedsByInstitution($filters);
        }

        $view = new StatisticsView($this->layoutForRole());
        $view->render($data);
    }

    private function isNational()
    {
        return Auth::hasRole('gestionnaire') || Auth::hasRole('admin');
    }

    private function filterOptions()
    {
        $types = new ProjectType();
        $programmes = new Programme();
        $regions = new Region();
        $institutions = new Institution();
        return array(
            'types'        => $types->all(),
            'programmes'   => $programmes->all(),
            'regions'      => $regions->all(),
            'institutions' => $institutions->all(),
        );
    }

    // Every filter is checked: an id must exist in its option list, a year must be 4 digits;
    // anything else is ignored (= no filter).
    private function readFilters(array $options)
    {
        $filters = array(
            'year_from'      => $this->year('year_from'),
            'year_to'        => $this->year('year_to'),
            'institution_id' => null,
            'region_id'      => null,
            'programme_id'   => $this->idIn($options['programmes'], 'programme_id'),
            'type_id'        => $this->idIn($options['types'], 'type_id'),
        );
        if ($this->isNational()) {
            $filters['institution_id'] = $this->idIn($options['institutions'], 'institution_id');
            $filters['region_id'] = $this->idIn($options['regions'], 'region_id');
        } else {
            // SCOPE RULE: an institution only ever sees its own figures, whatever the URL says.
            $filters['institution_id'] = Auth::user()['institution_id'];
        }
        return $filters;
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
