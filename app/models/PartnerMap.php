<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/Project.php';

// Read-only model of the world map (PDF §7): partner countries with their counts, and the detail
// of one country (its partners, the Algerian institutions involved, the shared projects).
//
// Filters (checked by MapController): programme_id, institution_id, year_from, year_to,
// result = all | submitted (submitted or later) | accepted.
// Counts are national (like the partner directory); the LIST of projects follows the user's read scope.
class PartnerMap extends Model
{
    protected $table = 'partners';

    const FROM = ' FROM project_partners pp
                   JOIN projects p ON p.id = pp.project_id
                   JOIN partners pa ON pa.id = pp.partner_id
                   JOIN countries co ON co.id = pa.country_id
                   JOIN institutions i ON i.id = p.institution_id
                   LEFT JOIN calls c ON c.id = p.call_id ';

    // array(sql, params) for the filters; column names are written here, values are bound.
    private function where(array $filters)
    {
        $sql = '1 = 1';
        $params = array();
        if (!empty($filters['programme_id'])) {
            $sql .= ' AND p.programme_id = ?';
            $params[] = (int) $filters['programme_id'];
        }
        if (!empty($filters['institution_id'])) {
            $sql .= ' AND p.institution_id = ?';
            $params[] = (int) $filters['institution_id'];
        }
        if (!empty($filters['year_from'])) {
            $sql .= ' AND COALESCE(c.year, YEAR(p.created_at)) >= ?';
            $params[] = (int) $filters['year_from'];
        }
        if (!empty($filters['year_to'])) {
            $sql .= ' AND COALESCE(c.year, YEAR(p.created_at)) <= ?';
            $params[] = (int) $filters['year_to'];
        }
        if ($filters['result'] === 'submitted') {
            $sql .= ' AND p.status IN (\'submitted\', \'evaluation\', \'accepted\', \'refused\')';
        } elseif ($filters['result'] === 'accepted') {
            $sql .= ' AND p.status = \'accepted\'';
        }
        return array($sql, $params);
    }

    private function fetchAll($select, array $filters, $extraWhere = '', array $extraParams = array(), $tail = '')
    {
        list($where, $params) = $this->where($filters);
        $stmt = $this->db()->prepare('SELECT ' . $select . self::FROM . ' WHERE ' . $where . ' ' . $extraWhere . ' ' . $tail);
        $stmt->execute(array_merge($params, $extraParams));
        return $stmt->fetchAll();
    }

    // One row per country that has at least one partner in a matching project (the map markers).
    public function countries(array $filters)
    {
        return $this->fetchAll('co.iso2, co.name_en AS name, co.continent, co.lat, co.lng,
                COUNT(DISTINCT pa.id) AS partners, COUNT(DISTINCT p.id) AS projects', $filters,
            'AND co.lat IS NOT NULL AND co.lng IS NOT NULL', array(),
            'GROUP BY co.id, co.iso2, co.name_en, co.continent, co.lat, co.lng ORDER BY co.name_en');
    }

    public function findCountry($iso2)
    {
        $stmt = $this->db()->prepare('SELECT id, iso2, name_en AS name, continent FROM countries WHERE iso2 = ?');
        $stmt->execute(array($iso2));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Partners of the country (side panel), with their number of matching projects.
    public function partnersOf($countryId, array $filters)
    {
        return $this->fetchAll('pa.id, pa.name, pa.city, COUNT(DISTINCT p.id) AS projects,
                COUNT(DISTINCT CASE WHEN p.status = \'accepted\' THEN p.id END) AS accepted', $filters,
            'AND co.id = ?', array($countryId), 'GROUP BY pa.id, pa.name, pa.city ORDER BY projects DESC, pa.name');
    }

    // Algerian institutions that work with partners of this country.
    public function institutionsOf($countryId, array $filters)
    {
        return $this->fetchAll('i.acronym, i.name, COUNT(DISTINCT p.id) AS projects', $filters,
            'AND co.id = ?', array($countryId), 'GROUP BY i.id, i.acronym, i.name ORDER BY projects DESC, i.acronym');
    }

    // The shared projects the user may read (same read scope as everywhere: holder -> own projects,
    // institution -> its projects, gestionnaire / admin -> all).
    public function projectsOf($countryId, array $filters, array $user)
    {
        list($scope, $scopeParams) = Project::readScope($user);
        return $this->fetchAll('p.id, p.reference, p.title, p.status, i.acronym AS institution,
                GROUP_CONCAT(DISTINCT pa.name ORDER BY pa.name SEPARATOR \', \') AS partners', $filters,
            'AND co.id = ?' . $scope, array_merge(array($countryId), $scopeParams),
            'GROUP BY p.id, p.reference, p.title, p.status, i.acronym ORDER BY p.reference DESC');
    }
}
