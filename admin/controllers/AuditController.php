<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/admin/views/AuditLogView.php';

// Administrator only, read-only: the audit log (account validations, institution verifications,
// on-behalf actions, reference changes, archiving and real deletions). Filters by action, data set and author.
class AuditController extends Controller
{
    public function index()
    {
        $this->requireRole('admin');
        $audit = new AuditLog();
        $options = array(
            'actions'  => $audit->distinctActions(),
            'entities' => $audit->distinctEntities(),
            'authors'  => $audit->authors(),
        );

        // Each filter must be one of the values that exist in the log; anything else = no filter.
        $action = $this->request->get('filter_action', '');
        $entity = $this->request->get('entity', '');
        $userId = $this->request->get('user_id', '');
        $authorIds = array();
        foreach ($options['authors'] as $author) {
            $authorIds[] = (string) $author['id'];
        }
        $filters = array(
            'action'  => in_array($action, $options['actions'], true) ? $action : null,
            'entity'  => in_array($entity, $options['entities'], true) ? $entity : null,
            'user_id' => in_array($userId, $authorIds, true) ? (int) $userId : null,
        );
        $pageNumber = $this->request->get('p', '1');
        $pageNumber = ctype_digit($pageNumber) && (int) $pageNumber > 0 ? (int) $pageNumber : 1;

        $result = $audit->search($filters, $pageNumber);
        $view = new AuditLogView();
        $view->render(array(
            'title'    => 'Audit log',
            'filters'  => $filters,
            'options'  => $options,
            'rows'     => $result['rows'],
            'total'    => $result['total'],
            'page'     => $pageNumber,
            'pageSize' => AuditLog::PAGE_SIZE,
        ));
    }
}
