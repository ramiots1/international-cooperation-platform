<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Region.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/ProjectFailure.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/app/views/consultation/ConsultationView.php';
require_once ROOT . '/app/views/projects/ProjectShowView.php';

// National consultation of projects (PDF §3).
//   gestionnaire, admin -> every institution (national table), read-only detail page, archive / restore;
//   institution         -> the same table limited to its own institution (id from the session).
// Real deletion is an admin action (AdminController::deleteProject).
class ConsultationController extends Controller
{
    private static $statuses = array('intention', 'draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused', 'abandoned');
    private static $results = array('accepted' => 'Accepted', 'refused' => 'Refused', 'pending' => 'Waiting for the result');

    // The page: filters + first page of results (rendered by PHP, so it also works without JavaScript).
    public function index()
    {
        $this->requireConsultationRole();
        $options = $this->filterOptions();
        $filters = $this->readFilters($options);
        $page = $this->readPage();

        $projects = new Project();
        $result = $projects->searchNational($filters, $page);

        $view = new ConsultationView($this->layoutForRole());
        $view->render(array(
            'title'      => $this->isNational() ? 'National table of projects' : 'Projects of my institution',
            'isNational' => $this->isNational(),
            'filters'    => $filters,
            'options'    => $options,
            'rows'       => $this->displayRows($result['rows']),
            'total'      => $result['total'],
            'page'       => $page,
            'pageSize'   => Project::PAGE_SIZE,
            'query'      => $this->filterQuery($filters),
        ));
    }

    // The checked filters as a URL query (for the page links): page=consult&q=...&status=...
    private function filterQuery(array $filters)
    {
        $params = array('page' => 'consult');
        foreach ($filters as $key => $value) {
            if ($key === 'institution_id' && !$this->isNational()) {
                continue; // comes from the session, not from the URL
            }
            if ($value === true) {
                $params[$key] = '1';
            } elseif ($value !== null && $value !== false && $value !== '') {
                $params[$key] = $value;
            }
        }
        return http_build_query($params);
    }

    // Ajax (GET, read-only): same filters -> JSON {rows, total, page, pageSize}. Used by public/js/consultation.js.
    public function rows()
    {
        if (!$this->hasConsultationRole()) {
            http_response_code(403);
            $this->json(false, 'Access denied.');
        }
        $options = $this->filterOptions();
        $filters = $this->readFilters($options);
        $page = $this->readPage();
        $projects = new Project();
        $result = $projects->searchNational($filters, $page);
        $this->json(true, '', array(
            'rows'     => $this->displayRows($result['rows']),
            'total'    => $result['total'],
            'page'     => $page,
            'pageSize' => Project::PAGE_SIZE,
        ));
    }

    // Read-only detail page for the gestionnaire and the admin. The institution uses its own project page.
    public function show()
    {
        $this->requireConsultationRole();
        $id = $this->request->get('id', '');
        if (Auth::hasRole('institution')) {
            $this->redirect('project', 'show', array('id' => $id));
        }
        $projects = new Project();
        $project = ctype_digit($id) ? $projects->findForConsultation((int) $id) : null;
        if ($project === null) {
            require_once ROOT . '/app/controllers/ErrorController.php';
            $error = new ErrorController();
            $error->notFound();
            return;
        }

        $history = new ProjectStatusHistory();
        $needs = new ProjectSupportNeed();
        $partners = new ProjectPartner();
        $failures = new ProjectFailure();
        $evaluations = new ProjectEvaluation();
        $documents = new ProjectDocument();

        $view = new ProjectShowView($this->layoutForRole());
        $view->render(array(
            'title'       => $project['reference'] . ' - ' . $project['title'],
            'project'     => $project,
            'readOnly'    => true,
            'canDelete'   => Auth::hasRole('admin'),
            'history'     => $history->findByProject($project['id']),
            'needs'       => $needs->findByProject($project['id']),
            'partners'    => $partners->findByProject($project['id']),
            'failures'    => $failures->findByProject($project['id']),
            'evaluations' => $evaluations->findByProject($project['id']),
            'documents'   => $documents->findByProject($project['id']),
            'docTypes'    => array(),
            'backUrl'     => 'index.php?page=consult',
        ));
    }

    // POST: logical deletion. The project leaves every list but stays in the statistics.
    public function archive()
    {
        $projectId = $this->checkedArchivePost();
        $projects = new Project();
        if ($projects->archive($projectId, Auth::id())) {
            $audit = new AuditLog();
            $audit->record(Auth::id(), 'archive_project', 'projects', $projectId, array('is_archived' => 0), array('is_archived' => 1));
            $this->flash('success', 'Project archived. It no longer appears in the lists but still counts in the statistics.');
        } else {
            $this->flash('error', 'This project does not exist or is already archived.');
        }
        $this->redirect('consult', 'show', array('id' => $projectId));
    }

    public function restore()
    {
        $projectId = $this->checkedArchivePost();
        $projects = new Project();
        if ($projects->restore($projectId)) {
            $audit = new AuditLog();
            $audit->record(Auth::id(), 'restore_project', 'projects', $projectId, array('is_archived' => 1), array('is_archived' => 0));
            $this->flash('success', 'Project restored.');
        } else {
            $this->flash('error', 'This project does not exist or is not archived.');
        }
        $this->redirect('consult', 'show', array('id' => $projectId));
    }

    // ------------------------------------------------------------------ guards

    private function hasConsultationRole()
    {
        return Auth::hasRole('gestionnaire') || Auth::hasRole('admin') || Auth::hasRole('institution');
    }

    private function requireConsultationRole()
    {
        $this->requireLogin();
        if (!$this->hasConsultationRole()) {
            $this->deny();
        }
    }

    private function isNational()
    {
        return Auth::hasRole('gestionnaire') || Auth::hasRole('admin');
    }

    // Archive / restore: gestionnaire or admin, POST, valid CSRF token, numeric id.
    private function checkedArchivePost()
    {
        $this->requireLogin();
        if (!$this->isNational()) {
            $this->deny();
        }
        $id = $this->request->get('id', '');
        if (!ctype_digit($id)) {
            $this->redirect('consult', 'index');
        }
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('consult', 'show', array('id' => $id));
        }
        return (int) $id;
    }

    // ------------------------------------------------------------------ filters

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
            'statuses'     => self::$statuses,
            'results'      => self::$results,
        );
    }

    // Every filter comes from the URL and is checked: ids must exist in the option lists, the other
    // values must be in a whitelist; anything else is ignored (= no filter).
    private function readFilters(array $options)
    {
        $filters = array(
            'q'              => mb_substr(trim($this->request->get('q', '')), 0, 100),
            'type_id'        => $this->idIn($options['types'], 'type_id'),
            'status'         => in_array($this->request->get('status', ''), self::$statuses, true) ? $this->request->get('status') : null,
            'region_id'      => null,
            'institution_id' => null,
            'programme_id'   => $this->idIn($options['programmes'], 'programme_id'),
            'year_from'      => $this->year('year_from'),
            'year_to'        => $this->year('year_to'),
            'result'         => isset(self::$results[$this->request->get('result', '')]) ? $this->request->get('result') : null,
            'show_closed'    => $this->request->get('show_closed', '') === '1',
            'archived'       => false,
        );
        if ($this->isNational()) {
            $filters['region_id'] = $this->idIn($options['regions'], 'region_id');
            $filters['institution_id'] = $this->idIn($options['institutions'], 'institution_id');
            $filters['archived'] = $this->request->get('archived', '') === '1';
        } else {
            // SCOPE RULE: an institution only ever sees its own institution, whatever the URL says.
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

    private function readPage()
    {
        $page = $this->request->get('p', '1');
        return ctype_digit($page) && (int) $page >= 1 ? (int) $page : 1;
    }

    // Rows as displayed (labels and links prepared here, so the PHP page and the Ajax answer show the same thing).
    private function displayRows(array $rows)
    {
        $display = array();
        foreach ($rows as $row) {
            $display[] = array(
                'url'         => $this->isNational()
                    ? 'index.php?page=consult&action=show&id=' . $row['id']
                    : 'index.php?page=project&action=show&id=' . $row['id'],
                'reference'   => $row['reference'],
                'title'       => $row['title'],
                'institution' => $row['institution_acronym'],
                'holder'      => $row['holder_label'],
                'type'        => $row['type_name'],
                'programme'   => $row['programme_acronym'] === null ? '-' : $row['programme_acronym'],
                'call'        => $row['call_title'] === null ? '-' : $row['call_title'] . ' (closes ' . formatDate($row['call_close_date']) . ')',
                'year'        => (int) $row['period_year'],
                'status'      => $row['status'],
                'statusLabel' => statusLabel($row['status']),
            );
        }
        return $display;
    }
}
