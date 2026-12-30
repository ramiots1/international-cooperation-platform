<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// Foreign (or Algerian) organisations that take part in projects.
// One partner = one row, whatever the spelling used: UNIQUE (name_normalized, country_id).
class Partner extends Model
{
    protected $table = 'partners';
    protected $fillable = array('name', 'name_normalized', 'country_id', 'city', 'parent_organisation',
                                'partner_type', 'website', 'created_by');

    // partner_type => label
    public static $types = array(
        'university'      => 'University',
        'research_centre' => 'Research centre',
        'company'         => 'Company',
        'ngo'             => 'NGO',
        'public_body'     => 'Public body',
    );

    // "  Lund  University. " -> "lund university": lower case, no accents, no punctuation, single spaces.
    // Two spellings of the same name give the same value, so the UNIQUE key finds the duplicate.
    public static function normalize($name)
    {
        $text = normalizeText($name);                       // lower case, accents removed, single spaces
        $text = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $text); // punctuation -> space (letters of any alphabet kept)
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    // Checks one partner row of a form. $row keys: partner_id, name, country_id, city, partner_type,
    // parent_organisation, website, role. $countryIds = ids of the countries that may be chosen.
    // Returns the error messages (empty array = valid).
    public function checkInput(array $row, array $countryIds)
    {
        $errors = array();
        if (!isset(ProjectPartner::$roles[$row['role']])) {
            $errors[] = 'Invalid role.';
        }
        if ($row['partner_id'] !== '') {
            // An existing partner picked in the suggestions: only its id matters.
            if (!ctype_digit($row['partner_id']) || $this->find((int) $row['partner_id']) === null) {
                $errors[] = 'Unknown partner.';
            }
            return $errors;
        }
        if ($row['name'] === '' || mb_strlen($row['name']) > 190 || self::normalize($row['name']) === '') {
            $errors[] = 'The partner name is required (190 characters maximum).';
        }
        if (!in_array((int) $row['country_id'], $countryIds, true) || !ctype_digit($row['country_id'])) {
            $errors[] = 'Choose the partner\'s country.';
        }
        if (mb_strlen($row['city']) > 100 || mb_strlen($row['parent_organisation']) > 190) {
            $errors[] = 'City (100) or parent organisation (190) too long.';
        }
        if (!isset(self::$types[$row['partner_type']])) {
            $errors[] = 'Invalid partner type.';
        }
        if ($row['website'] !== '' && (mb_strlen($row['website']) > 255 || !filter_var($row['website'], FILTER_VALIDATE_URL)
                || !preg_match('#^https?://#i', $row['website']))) {
            $errors[] = 'The website must be a full address starting with http:// or https://.';
        }
        return $errors;
    }

    // Id of the partner of a checked row: the picked one, or found / created from the typed data.
    public function idForRow(array $row, $userId)
    {
        if ($row['partner_id'] !== '') {
            return (int) $row['partner_id'];
        }
        return $this->findOrCreate(array(
            'name'                => $row['name'],
            'country_id'          => (int) $row['country_id'],
            'city'                => $row['city'] === '' ? null : $row['city'],
            'partner_type'        => $row['partner_type'],
            'parent_organisation' => $row['parent_organisation'] === '' ? null : $row['parent_organisation'],
            'website'             => $row['website'] === '' ? null : $row['website'],
        ), $userId);
    }

    // Autocomplete: at most 10 partners whose normalized name contains the typed text.
    public function search($term, $countryId = null)
    {
        $normalized = self::normalize($term);
        if ($normalized === '') {
            return array();
        }
        // % and _ typed by the user are searched literally.
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $normalized) . '%';
        $sql = 'SELECT pa.id, pa.name, pa.city, pa.country_id, pa.partner_type, c.name_en AS country
                FROM partners pa
                JOIN countries c ON c.id = pa.country_id
                WHERE pa.name_normalized LIKE ?';
        $params = array($like);
        if ($countryId !== null) {
            $sql .= ' AND pa.country_id = ?';
            $params[] = $countryId;
        }
        $stmt = $this->db()->prepare($sql . ' ORDER BY pa.name LIMIT 10');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Find-or-create: returns the id of the existing partner with the same normalized name in the
    // same country, or inserts a new one. $data is already validated (name, country_id, city...).
    public function findOrCreate(array $data, $userId)
    {
        $data['name'] = preg_replace('/\s+/u', ' ', trim($data['name']));
        $normalized = self::normalize($data['name']);
        $existing = $this->findByNormalized($normalized, $data['country_id']);
        if ($existing !== null) {
            return (int) $existing['id'];
        }
        $data['name_normalized'] = $normalized;
        $data['created_by'] = $userId;
        try {
            return $this->insert($data);
        } catch (PDOException $e) {
            // Someone created the same partner a moment ago: the UNIQUE key refused ours, use theirs.
            $existing = $this->findByNormalized($normalized, $data['country_id']);
            if ($e->getCode() === '23000' && $existing !== null) {
                return (int) $existing['id'];
            }
            throw $e;
        }
    }

    private function findByNormalized($normalized, $countryId)
    {
        $stmt = $this->db()->prepare('SELECT * FROM partners WHERE name_normalized = ? AND country_id = ?');
        $stmt->execute(array($normalized, $countryId));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Partners with their counts (all projects, declared submitted or later, accepted, institutions).
    // These are national counts: they reveal no project content.
    private function selectWithCounts()
    {
        return 'SELECT pa.*, c.name_en AS country, c.iso2, c.continent,
                       COUNT(DISTINCT pr.id) AS projects_total,
                       COUNT(DISTINCT CASE WHEN pr.status IN (\'submitted\', \'evaluation\', \'accepted\', \'refused\') THEN pr.id END) AS projects_submitted,
                       COUNT(DISTINCT CASE WHEN pr.status = \'accepted\' THEN pr.id END) AS projects_accepted,
                       COUNT(DISTINCT pr.institution_id) AS institutions_total
                FROM partners pa
                JOIN countries c ON c.id = pa.country_id
                LEFT JOIN project_partners pp ON pp.partner_id = pa.id
                LEFT JOIN projects pr ON pr.id = pp.project_id
                LEFT JOIN calls cl ON cl.id = pr.call_id';
    }

    // Directory. $filters: q (name), country_id, continent, partner_type, and the project filters
    // programme_id, institution_id, year_from, year_to (all already checked by the controller).
    // A project filter keeps only the partners that have a matching project, and the counts then cover
    // only those projects (the condition is in WHERE, on the joined projects).
    public function directory(array $filters)
    {
        $where = array();
        $params = array();
        if ($filters['q'] !== '') {
            $where[] = 'pa.name_normalized LIKE ?';
            $params[] = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), self::normalize($filters['q'])) . '%';
        }
        if ($filters['country_id'] !== null) {
            $where[] = 'pa.country_id = ?';
            $params[] = $filters['country_id'];
        }
        if ($filters['continent'] !== '') {
            $where[] = 'c.continent = ?';
            $params[] = $filters['continent'];
        }
        if ($filters['partner_type'] !== '') {
            $where[] = 'pa.partner_type = ?';
            $params[] = $filters['partner_type'];
        }
        if ($filters['programme_id'] !== null) {
            $where[] = 'pr.programme_id = ?';
            $params[] = $filters['programme_id'];
        }
        if ($filters['institution_id'] !== null) {
            $where[] = 'pr.institution_id = ?';
            $params[] = $filters['institution_id'];
        }
        if ($filters['year_from'] !== null) {
            $where[] = 'COALESCE(cl.year, YEAR(pr.created_at)) >= ?';
            $params[] = $filters['year_from'];
        }
        if ($filters['year_to'] !== null) {
            $where[] = 'COALESCE(cl.year, YEAR(pr.created_at)) <= ?';
            $params[] = $filters['year_to'];
        }
        $sql = $this->selectWithCounts() . (empty($where) ? '' : ' WHERE ' . implode(' AND ', $where))
             . ' GROUP BY pa.id ORDER BY pa.name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findWithCounts($partnerId)
    {
        $stmt = $this->db()->prepare($this->selectWithCounts() . ' WHERE pa.id = ? GROUP BY pa.id');
        $stmt->execute(array($partnerId));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Projects of a partner that this user may see (see Project::readScope()).
    public function projectsOf($partnerId, array $user)
    {
        list($scope, $scopeParams) = Project::readScope($user);
        $sql = 'SELECT p.id, p.reference, p.title, p.status, pp.role, i.acronym AS institution_acronym
                FROM project_partners pp
                JOIN projects p ON p.id = pp.project_id
                JOIN institutions i ON i.id = p.institution_id
                WHERE pp.partner_id = ?' . $scope . '
                ORDER BY p.updated_at DESC, p.id DESC';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array_merge(array($partnerId), $scopeParams));
        return $stmt->fetchAll();
    }

    // Algerian institutions that work with this partner, with their number of shared projects.
    public function institutionsOf($partnerId)
    {
        $sql = 'SELECT i.id, i.name, i.acronym, COUNT(DISTINCT p.id) AS shared_projects
                FROM project_partners pp
                JOIN projects p ON p.id = pp.project_id
                JOIN institutions i ON i.id = p.institution_id
                WHERE pp.partner_id = ?
                GROUP BY i.id
                ORDER BY shared_projects DESC, i.name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($partnerId));
        return $stmt->fetchAll();
    }
}
