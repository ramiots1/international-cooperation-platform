<?php
require_once ROOT . '/core/Request.php';
require_once ROOT . '/app/models/Region.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Call.php';
require_once ROOT . '/app/models/Country.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/SupportNeedType.php';
require_once ROOT . '/app/models/BlockedEmailDomain.php';

// The reference data the administrator manages (regions, institutions, types, programmes, calls, countries,
// failure reasons, support needs, blocked email domains): the whitelist that describes each table and its fields,
// and the checking of a posted row. Used by ReferenceController (the screens) and AdminController (dashboard links).
class ReferenceForm
{
    // THE whitelist of manageable reference data: one entry per screen.
    // Field types: text, number, date, select. 'ref' = options read from another entity.
    private static $entities = array(
        'regions' => array(
            'label' => 'Regions', 'model' => 'Region',
            'fields' => array(
                'name' => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 60, 'unique' => true),
            ),
        ),
        'institutions' => array(
            'label' => 'Institutions', 'model' => 'Institution',
            'fields' => array(
                'name'      => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 190),
                'acronym'   => array('label' => 'Acronym', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'upper'),
                'type'      => array('label' => 'Type', 'type' => 'select', 'required' => true,
                                     'options' => array('university' => 'University', 'school' => 'School', 'research_centre' => 'Research centre')),
                'wilaya'    => array('label' => 'Wilaya', 'type' => 'text', 'max' => 60),
                'region_id' => array('label' => 'Region', 'type' => 'select', 'required' => true, 'ref' => array('regions', 'name')),
                'requires_account_validation' => array('label' => 'New researcher accounts', 'type' => 'select', 'required' => true,
                                     'options' => array('1' => 'Approved by the institution', '0' => 'Active at once')),
            ),
        ),
        'project_types' => array(
            'label' => 'Project types', 'model' => 'ProjectType',
            'fields' => array(
                'code'        => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'lower'),
                'name'        => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 80),
                'budget_rule' => array('label' => 'Budget rule', 'type' => 'select', 'required' => true,
                                       'options' => array('none' => 'None (hidden)', 'optional' => 'Optional', 'required' => 'Required to declare a submission')),
            ),
        ),
        'programmes' => array(
            'label' => 'Programmes', 'model' => 'Programme',
            'fields' => array(
                'acronym' => array('label' => 'Acronym', 'type' => 'text', 'required' => true, 'max' => 40, 'unique' => true),
                'name'    => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 190),
                'funder'  => array('label' => 'Funder', 'type' => 'text', 'max' => 150),
                'scope'   => array('label' => 'Scope', 'type' => 'select', 'required' => true,
                                   'options' => array('national' => 'National', 'international' => 'International')),
                'website' => array('label' => 'Website', 'type' => 'text', 'max' => 255, 'url' => true),
            ),
        ),
        'calls' => array(
            'label' => 'Calls', 'model' => 'Call',
            'fields' => array(
                'programme_id' => array('label' => 'Programme', 'type' => 'select', 'required' => true, 'ref' => array('programmes', 'acronym')),
                'title'        => array('label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 190),
                'year'         => array('label' => 'Year', 'type' => 'number', 'required' => true, 'int' => true, 'min' => 2000, 'max' => 2100),
                'open_date'    => array('label' => 'Opens', 'type' => 'date'),
                'close_date'   => array('label' => 'Closes', 'type' => 'date'),
                'result_date'  => array('label' => 'Results', 'type' => 'date'),
            ),
        ),
        'countries' => array(
            'label' => 'Countries', 'model' => 'Country',
            'fields' => array(
                'iso2'      => array('label' => 'ISO code', 'type' => 'text', 'required' => true, 'max' => 2, 'unique' => true, 'case' => 'upper',
                                     'pattern' => '/^[A-Z]{2}$/', 'patternMessage' => 'Use exactly two letters (for example DZ).'),
                'name_en'   => array('label' => 'Name (English)', 'type' => 'text', 'required' => true, 'max' => 100),
                'name_fr'   => array('label' => 'Name (French)', 'type' => 'text', 'required' => true, 'max' => 100),
                'continent' => array('label' => 'Continent', 'type' => 'select', 'required' => true,
                                     'options' => array('Africa' => 'Africa', 'Europe' => 'Europe', 'Asia' => 'Asia',
                                                        'North America' => 'North America', 'South America' => 'South America', 'Oceania' => 'Oceania')),
                'lat'       => array('label' => 'Latitude', 'type' => 'number', 'min' => -90, 'max' => 90),
                'lng'       => array('label' => 'Longitude', 'type' => 'number', 'min' => -180, 'max' => 180),
            ),
        ),
        'failure_reasons' => array(
            'label' => 'Failure reasons', 'model' => 'FailureReason',
            'fields' => array(
                'code'     => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'upper'),
                'label'    => array('label' => 'Label', 'type' => 'text', 'required' => true, 'max' => 150),
                'category' => array('label' => 'Category', 'type' => 'select', 'required' => true,
                                    'options' => array('eligibility' => 'Eligibility', 'partners' => 'Partners', 'deadline' => 'Deadline',
                                                       'budget' => 'Budget', 'scientific_quality' => 'Scientific quality',
                                                       'evaluation_criteria' => 'Evaluation criteria', 'other' => 'Other')),
            ),
        ),
        'support_need_types' => array(
            'label' => 'Support needs', 'model' => 'SupportNeedType',
            'fields' => array(
                'code'  => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 30, 'unique' => true, 'case' => 'upper'),
                'label' => array('label' => 'Label', 'type' => 'text', 'required' => true, 'max' => 120),
            ),
        ),
        // Public email providers refused at registration (only institutional emails are accepted).
        'blocked_email_domains' => array(
            'label' => 'Blocked email domains', 'model' => 'BlockedEmailDomain',
            'fields' => array(
                'domain' => array('label' => 'Domain', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'case' => 'lower',
                                  'pattern' => '/^[a-z0-9-]+(\\.[a-z0-9-]+)+$/', 'patternMessage' => 'Write a domain such as gmail.com (without @).'),
            ),
        ),
    );


    private $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    // True when $entity is one of the tables of the whitelist.
    public function has($entity)
    {
        return isset(self::$entities[$entity]);
    }

    // The description of one table (label, model, fields). Call has() first.
    public function definition($entity)
    {
        return self::$entities[$entity];
    }

    public function modelFor($entity)
    {
        $class = self::$entities[$entity]['model'];
        return new $class();
    }

    public function entityLabels()
    {
        $labels = array();
        foreach (self::$entities as $key => $definition) {
            $labels[$key] = $definition['label'];
        }
        return $labels;
    }

    // Options of a select field: array(array(value, label, active)).
    public function optionsFor(array $field)
    {
        $options = array();
        if (isset($field['options'])) {
            foreach ($field['options'] as $value => $label) {
                $options[] = array('value' => (string) $value, 'label' => $label, 'active' => true);
            }
        } elseif (isset($field['ref'])) {
            $model = $this->modelFor($field['ref'][0]);
            foreach ($model->all() as $row) {
                $options[] = array('value' => (string) $row['id'], 'label' => $row[$field['ref'][1]], 'active' => (int) $row['is_active'] === 1);
            }
        }
        return $options;
    }

    public function displayValue(array $field, $value)
    {
        if ($value === null) {
            return '';
        }
        if ($field['type'] === 'select') {
            foreach ($this->optionsFor($field) as $option) {
                if ($option['value'] === (string) $value) {
                    return $option['label'];
                }
            }
        }
        return (string) $value;
    }

    // Validates the POST against the whitelist definition. Returns array('data' => ..., 'errors' => field => message).
    public function validateRow(array $definition, Model $model, $currentId)
    {
        $errors = array();
        $data = array();

        foreach ($definition['fields'] as $name => $field) {
            $value = trim($this->request->post($name, ''));

            if ($value === '') {
                if (!empty($field['required'])) {
                    $errors[$name] = $field['label'] . ' is required.';
                }
                $data[$name] = null;
                continue;
            }

            if (isset($field['case'])) {
                $value = $field['case'] === 'upper' ? mb_strtoupper($value) : mb_strtolower($value);
            }
            $message = $this->checkValue($field, $value);
            if ($message !== null) {
                $errors[$name] = $message;
                continue;
            }
            if (!empty($field['unique']) && $model->existsWhere($name, $value, $currentId)) {
                $errors[$name] = $field['label'] . ' "' . $value . '" already exists.';
                continue;
            }
            $data[$name] = $value;
        }

        // Cross-field rule for calls
        if (isset($data['open_date'], $data['close_date']) && $data['close_date'] < $data['open_date']) {
            $errors['close_date'] = 'The closing date cannot be before the opening date.';
        }
        return array('data' => $data, 'errors' => $errors);
    }

    // Returns an error message, or null when the value is valid for this field type.
    private function checkValue(array $field, $value)
    {
        if (isset($field['max']) && $field['type'] === 'text' && mb_strlen($value) > $field['max']) {
            return $field['label'] . ' must not exceed ' . $field['max'] . ' characters.';
        }
        if (isset($field['pattern']) && !preg_match($field['pattern'], $value)) {
            return $field['patternMessage'];
        }
        if (!empty($field['url']) && !preg_match('#^https?://#i', $value)) {
            return $field['label'] . ' must start with http:// or https://.';
        }

        if ($field['type'] === 'number') {
            if (!is_numeric($value)) {
                return $field['label'] . ' must be a number.';
            }
            if (!empty($field['int']) && (string) (int) $value !== $value) {
                return $field['label'] . ' must be a whole number.';
            }
            if ((isset($field['min']) && $value < $field['min']) || (isset($field['max']) && $value > $field['max'])) {
                return $field['label'] . ' must be between ' . $field['min'] . ' and ' . $field['max'] . '.';
            }
        }
        if ($field['type'] === 'date') {
            $date = DateTime::createFromFormat('Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                return $field['label'] . ' is not a valid date.';
            }
        }
        if ($field['type'] === 'select') {
            $allowed = array();
            foreach ($this->optionsFor($field) as $option) {
                $allowed[] = $option['value'];
            }
            if (!in_array($value, $allowed, true)) {
                return 'Please choose a valid ' . strtolower($field['label']) . '.';
            }
        }
        return null;
    }
}
