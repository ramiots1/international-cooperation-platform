<?php
require_once ROOT . '/core/Request.php';
require_once ROOT . '/app/models/ProjectWorkflow.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Call.php';
require_once ROOT . '/app/models/SupportNeedType.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/Country.php';

// The project forms (intention, project, direct declaration, partners): reads what was posted,
// cleans it and validates it. Used by the project controllers; it never writes to the database.
// validate() returns array('data' => values to store, 'errors' => field => message).
class ProjectForm
{
    // Fields read from the forms.
    public static $intentionFields = array('title', 'project_type_id', 'summary', 'programme_id');
    public static $projectFields   = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency');
    public static $directFields    = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency', 'submission_date',
                                            'external_reference');
    public static $holderFields    = array('holder_id', 'holder_name', 'holder_email');
    public static $resultFields    = array('final_status', 'decision_date', 'evaluator_comment');

    // Partner rows: form field => key of the row. Rows of the direct declaration form.
    private static $partnerFields = array(
        'partner_id' => 'partner_id', 'partner_name' => 'name', 'partner_country' => 'country_id',
        'partner_city' => 'city', 'partner_type' => 'partner_type', 'partner_parent' => 'parent_organisation',
        'partner_website' => 'website', 'partner_role' => 'role',
        'partner_contact_name' => 'contact_name', 'partner_contact_email' => 'contact_email',
    );
    const DECLARATION_PARTNER_ROWS = 3;

    private $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function readFields(array $fields)
    {
        $raw = array();
        foreach ($fields as $field) {
            $raw[$field] = trim($this->request->post($field, ''));
        }
        return $raw;
    }

    public function emptyInput(array $fields)
    {
        return array_fill_keys($fields, '');
    }

    public function inputFromProject(array $project, array $fields)
    {
        $raw = array();
        foreach ($fields as $field) {
            $raw[$field] = $project[$field] === null ? '' : (string) $project[$field];
        }
        if (isset($raw['currency']) && $raw['currency'] === '') {
            $raw['currency'] = 'DZD';
        }
        return $raw;
    }

    // Ticked support needs: array(typeId => comment).
    public function readNeeds(array $needTypes)
    {
        $ticked = $this->request->postArray('need');
        $comments = $this->request->postArray('need_comment');
        $needs = array();
        foreach ($needTypes as $type) {
            $id = (string) $type['id'];
            if (isset($ticked[$id])) {
                $comment = isset($comments[$id]) ? mb_substr(trim($comments[$id]), 0, 255) : '';
                $needs[(int) $id] = $comment;
            }
        }
        return $needs;
    }

    // The needs already saved, in the same shape as readNeeds().
    public function storedNeeds($projectId)
    {
        $needs = new ProjectSupportNeed();
        $selected = array();
        foreach ($needs->findByProject($projectId) as $need) {
            $selected[$need['support_need_type_id']] = (string) $need['comment'];
        }
        return $selected;
    }

    // Ids of the ticked failure reasons (checked against the database by the model).
    public function readReasonIds()
    {
        $ids = array();
        foreach ($this->request->postArray('failure_reasons') as $value) {
            if (ctype_digit($value)) {
                $ids[] = (int) $value;
            }
        }
        return $ids;
    }

    // Reads up to $count partner rows. Empty rows are skipped.
    // Returns array('rows' => checked rows, 'input' => what was typed (to show the form again), 'errors' => array).
    public function readPartnerRows($count)
    {
        $columns = array();
        foreach (self::$partnerFields as $field => $key) {
            $columns[$key] = $this->request->postArray($field);
        }
        $countryIds = array_map('intval', array_column($this->countries(), 'id'));
        $partnerModel = new Partner();

        $result = array('rows' => array(), 'input' => array(), 'errors' => array());
        for ($i = 0; $i < $count; $i++) {
            $row = array();
            foreach ($columns as $key => $values) {
                $row[$key] = isset($values[$i]) ? trim($values[$i]) : '';
            }
            $result['input'][$i] = $row;
            if ($row['partner_id'] === '' && $row['name'] === '') {
                continue; // empty row
            }
            $rowErrors = array_merge($partnerModel->checkInput($row, $countryIds), ProjectPartner::checkContact($row));
            if (empty($rowErrors)) {
                $result['rows'][] = $row;
            } else {
                $result['errors']['partners'] = 'Partner ' . ($i + 1) . ': ' . implode(' ', $rowErrors);
            }
        }
        return $result;
    }

    // Dropdown content. Inactive rows are hidden, except the ones the edited project already uses.
    public function options($project)
    {
        $types = new ProjectType();
        $programmes = new Programme();
        $calls = new Call();
        $needTypes = new SupportNeedType();
        return array(
            'types'      => $types->activeOrCurrent($project ? $project['project_type_id'] : null),
            'programmes' => $programmes->activeOrCurrent($project ? $project['programme_id'] : null),
            'calls'      => $calls->activeOrCurrent($project ? $project['call_id'] : null),
            'needTypes'  => $needTypes->allActive(),
        );
    }

    public function countries()
    {
        $countries = new Country();
        return $countries->activeOrCurrent();
    }

    // Cleans the raw input and validates it. Returns array('data' => values to store, 'errors' => field => message).
    // $context = institution_id / holder (new record) or the stored project (edit).
    public function validate(array $raw, $status, array $context, array $options)
    {
        $errors = array();
        $data = array();
        foreach ($raw as $field => $value) {
            $data[$field] = ($value === '') ? null : $value;
        }

        if (isset($data['title']) && mb_strlen($data['title']) > 255) {
            $errors['title'] = 'The title must not exceed 255 characters.';
        }

        // The budget rule always comes from the database type, never from the browser.
        $rule = 'optional';
        if (array_key_exists('project_type_id', $data) && $data['project_type_id'] !== null) {
            $type = $this->findRow($options['types'], $data['project_type_id']);
            if ($type === null) {
                $errors['project_type_id'] = 'Invalid project type.';
            } else {
                $data['project_type_id'] = (int) $type['id'];
                $rule = $type['budget_rule'];
            }
        } elseif (isset($context['project_type_id'])) {
            $rule = $this->ruleOfType($options['types'], $context['project_type_id']);
        }

        if (isset($data['scope']) && !in_array($data['scope'], array('national', 'international'), true)) {
            $errors['scope'] = 'Invalid scope.';
        }

        if (isset($data['programme_id'])) {
            $programme = $this->findRow($options['programmes'], $data['programme_id']);
            if ($programme === null) {
                $errors['programme_id'] = 'Invalid programme.';
            } else {
                $data['programme_id'] = (int) $programme['id'];
            }
        }

        if (isset($data['call_id'])) {
            $call = $this->findRow($options['calls'], $data['call_id']);
            if ($call === null) {
                $errors['call_id'] = 'Invalid call.';
            } else {
                $data['call_id'] = (int) $call['id'];
                if (!isset($data['programme_id'])) {
                    $data['programme_id'] = (int) $call['programme_id']; // the call decides the programme
                } elseif ($data['programme_id'] !== (int) $call['programme_id']) {
                    $errors['call_id'] = 'This call does not belong to the selected programme.';
                }
            }
        }

        $this->prepareBudget($data, $rule, $errors);

        if (isset($data['submission_date'])) {
            if (!$this->isValidDate($data['submission_date'])) {
                $errors['submission_date'] = 'Invalid date (use YYYY-MM-DD).';
            } elseif ($data['submission_date'] > date('Y-m-d')) {
                $errors['submission_date'] = 'The submission date cannot be in the future.';
            }
        }
        if (isset($data['external_reference']) && mb_strlen($data['external_reference']) > 120) {
            $errors['external_reference'] = '120 characters maximum.';
        }

        // Gate: the fields this status requires (one rule, in ProjectWorkflow::missingFieldsFor()).
        $workflow = new ProjectWorkflow();
        $candidate = array_merge($context, $data, array('budget_rule' => $rule));
        foreach ($workflow->missingFieldsFor($candidate, $status) as $field => $label) {
            if (!isset($errors[$field])) {
                $errors[$field] = $label . ' is required.';
            }
        }

        return array('data' => $data, 'errors' => $errors);
    }

    // Budget rule: none -> always NULL; otherwise a positive estimate with a currency.
    private function prepareBudget(array &$data, $rule, array &$errors)
    {
        if (!array_key_exists('estimated_budget', $data)) {
            return;
        }
        if ($rule === 'none') {
            $data['estimated_budget'] = null;
            $data['currency'] = null;
            return;
        }
        if ($data['estimated_budget'] === null) {
            $data['currency'] = null;
            return;
        }

        $number = str_replace(array(' ', ','), array('', '.'), $data['estimated_budget']);
        if (!is_numeric($number) || (float) $number < 0 || (float) $number >= 10000000000) {
            $errors['estimated_budget'] = 'Invalid amount (enter a positive number).';
            return;
        }
        $data['estimated_budget'] = number_format((float) $number, 2, '.', '');
        if (!in_array($data['currency'], array('DZD', 'EUR'), true)) {
            $errors['currency'] = 'Invalid currency.';
        }
    }

    public function isValidDate($text)
    {
        $date = DateTime::createFromFormat('Y-m-d', $text);
        return $date !== false && $date->format('Y-m-d') === $text;
    }

    // Finds a row of an option list by id (the list is already limited to allowed rows).
    private function findRow(array $rows, $id)
    {
        foreach ($rows as $row) {
            if ((string) $row['id'] === (string) $id) {
                return $row;
            }
        }
        return null;
    }

    private function ruleOfType(array $types, $typeId)
    {
        $type = $this->findRow($types, $typeId);
        return $type === null ? 'optional' : $type['budget_rule'];
    }
}
