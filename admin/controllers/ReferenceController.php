<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/admin/forms/ReferenceForm.php';
require_once ROOT . '/admin/views/ReferenceView.php';

// Reference-data screens of the administrator. The page is a shell; admin.js fills the table and the form
// through the JSON endpoints list / save / toggleActive / deleteRow.
// URLs: index.php?page=admin&action=reference | list | save | toggleActive | deleteRow (see Router).
// Rows are normally deactivated; deleteRow() really deletes a row only when nothing uses it (the foreign keys refuse otherwise).
class ReferenceController extends Controller
{
    private $form; // ReferenceForm: the whitelist of tables and the checking of a posted row

    public function __construct(?Request $request = null)
    {
        parent::__construct($request);
        $this->form = new ReferenceForm($this->request);
    }

    // Shell of a reference-data screen: the table and the form are built by admin.js through Ajax.
    public function reference()
    {
        $this->requireRole('admin');
        $entity = $this->request->get('entity', 'regions');
        if (!$this->form->has($entity)) {
            $this->redirect('admin', 'reference', array('entity' => 'regions'));
        }

        $view = new ReferenceView();
        $view->render(array(
            'title'    => $this->form->definition($entity)['label'],
            'entity'   => $entity,
            'entities' => $this->form->entityLabels(),
            'csrf'     => Csrf::token(),
        ));
    }

    // GET: the form description and all rows of one entity.
    public function list()
    {
        $this->requireAdminAjax();
        $entity = $this->entityFromRequest($this->request->get('entity', ''));
        $definition = $this->form->definition($entity);
        $model = $this->form->modelFor($entity);

        $fields = array();
        foreach ($definition['fields'] as $name => $field) {
            $fields[] = array(
                'name'     => $name,
                'label'    => $field['label'],
                'type'     => $field['type'],
                'required' => !empty($field['required']),
                'max'      => isset($field['max']) ? $field['max'] : null,
                'options'  => $this->form->optionsFor($field),
            );
        }

        $rows = array();
        foreach ($model->all() as $row) {
            $values = array();
            $display = array();
            foreach ($definition['fields'] as $name => $field) {
                $values[$name] = $row[$name];
                $display[$name] = $this->form->displayValue($field, $row[$name]);
            }
            $rows[] = array('id' => (int) $row['id'], 'is_active' => (int) $row['is_active'], 'values' => $values, 'display' => $display);
        }

        $this->json(true, '', array('entity' => $entity, 'label' => $definition['label'], 'fields' => $fields, 'rows' => $rows));
    }

    // POST: create (no id) or update (id) one row. Server-side validation; errors come back per field.
    public function save()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $definition = $this->form->definition($entity);
        $model = $this->form->modelFor($entity);

        $id = $this->request->post('id', '');
        $existing = null;
        if ($id !== '') {
            $existing = ctype_digit($id) ? $model->find((int) $id) : null;
            if ($existing === null) {
                $this->json(false, 'This record does not exist.');
            }
        }

        $result = $this->form->validateRow($definition, $model, $existing === null ? 0 : (int) $existing['id']);
        if (!empty($result['errors'])) {
            $this->json(false, 'Please correct the highlighted fields.', null, $result['errors']);
        }

        $audit = new AuditLog();
        try {
            if ($existing === null) {
                if ($entity === 'institutions') {
                    // An institution created by the administrator is trusted: verified at once.
                    // (Self-registered institutions are verified by the gestionnaire instead.)
                    $result['data']['verification_status'] = 'verified';
                    $result['data']['verified_by'] = Auth::id();
                    $result['data']['verified_at'] = date('Y-m-d H:i:s');
                }
                $newId = $model->insert($result['data']);
                $audit->record(Auth::id(), 'create_reference', $entity, $newId, null, $result['data']);
                $message = 'Record created.';
            } else {
                $model->update($existing['id'], $result['data']);
                $audit->record(Auth::id(), 'update_reference', $entity, $existing['id'], $this->pick($existing, $result['data']), $result['data']);
                $message = 'Record updated.';
            }
        } catch (PDOException $e) {
            // 23000 = a unique constraint we could not pre-check (e.g. same call title in the same programme)
            if ($e->getCode() === '23000') {
                $this->json(false, 'This record already exists (duplicate value).');
            }
            throw $e;
        }
        $this->json(true, $message);
    }

    // POST: deactivate or reactivate a row. Rows are never deleted because projects may use them.
    public function toggleActive()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $model = $this->form->modelFor($entity);

        $id = $this->request->post('id', '');
        $row = ctype_digit($id) ? $model->find((int) $id) : null;
        if ($row === null) {
            $this->json(false, 'This record does not exist.');
        }

        $newValue = (int) $row['is_active'] === 1 ? 0 : 1;
        $model->update($row['id'], array('is_active' => $newValue));

        $audit = new AuditLog();
        $audit->record(Auth::id(), 'toggle_reference', $entity, $row['id'], array('is_active' => (int) $row['is_active']), array('is_active' => $newValue));
        $this->json(true, $newValue === 1 ? 'Record reactivated.' : 'Record deactivated.');
    }

    // POST (Ajax): real deletion of a reference row, only when nothing uses it.
    public function deleteRow()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $model = $this->form->modelFor($entity);

        $id = $this->request->post('id', '');
        $row = ctype_digit($id) ? $model->find((int) $id) : null;
        if ($row === null) {
            $this->json(false, 'This record does not exist.');
        }
        if (!$model->deleteIfUnused($row['id'])) {
            $this->json(false, 'This record is used by other data, so it cannot be deleted. Deactivate it instead.');
        }
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'delete_reference', $entity, $row['id'], $row, null);
        $this->json(true, 'Record deleted.');
    }

    // ------------------------------------------------------------------ helpers

    // JSON endpoints answer in JSON (not with an HTML page) when the caller is not an administrator.
    private function requireAdminAjax($postOnly = false)
    {
        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            $this->json(false, 'Access denied.');
        }
        if ($postOnly) {
            if (!$this->request->isPost()) {
                http_response_code(405);
                $this->json(false, 'This action requires a POST request.');
            }
            if (!$this->csrfIsValid()) {
                http_response_code(403);
                $this->json(false, 'Your session has expired. Please reload the page.');
            }
        }
    }

    private function entityFromRequest($name)
    {
        if (!$this->form->has($name)) {
            $this->json(false, 'Unknown data set.');
        }
        return $name;
    }

    // Old values of the changed fields, for the audit log.
    private function pick(array $row, array $newData)
    {
        return array_intersect_key($row, $newData);
    }
}
