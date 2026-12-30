<?php
require_once ROOT . '/core/Model.php';

// Read-only model: every aggregate query of the dashboard and analysis page (PDF §4, §5).
//
// Two kinds of figures, labelled as such on the page:
//   snapshot = what the projects are NOW (projects.status);
//   flow     = what happened to them (project_status_history).
// Archived projects are INCLUDED on purpose: archiving hides a project from the working lists,
// it does not erase what happened.
//
// Every method takes the same $filters array (checked by the controller):
//   year_from, year_to, institution_id, region_id, programme_id, type_id  (null = no filter)
// The period is the year of the call, or the creation year when the project has no call.
class Statistics extends Model
{
    protected $table = 'projects';

    // Base of every query. Other tables are joined after it, then "WHERE <filters>".
    const FROM = ' FROM projects p
                   JOIN institutions i ON i.id = p.institution_id
                   LEFT JOIN calls c ON c.id = p.call_id ';

    // ------------------------------------------------------------------ filters

    // array(sql, params): the WHERE condition for the filters. Column names are written here,
    // never taken from the request; only the values are bound with "?".
    private function where(array $filters)
    {
        $sql = '1 = 1';
        $params = array();
        $columns = array(
            'institution_id' => 'p.institution_id',
            'region_id'      => 'i.region_id',
            'programme_id'   => 'p.programme_id',
            'type_id'        => 'p.project_type_id',
        );
        foreach ($columns as $key => $column) {
            if (!empty($filters[$key])) {
                $sql .= ' AND ' . $column . ' = ?';
                $params[] = (int) $filters[$key];
            }
        }
        if (!empty($filters['year_from'])) {
            $sql .= ' AND COALESCE(c.year, YEAR(p.created_at)) >= ?';
            $params[] = (int) $filters['year_from'];
        }
        if (!empty($filters['year_to'])) {
            $sql .= ' AND COALESCE(c.year, YEAR(p.created_at)) <= ?';
            $params[] = (int) $filters['year_to'];
        }
        return array($sql, $params);
    }

    // Runs "SELECT <select> FROM projects ... <joins> WHERE <filters> <extraWhere> <tail>".
    private function fetchAll($select, array $filters, $joins = '', $extraWhere = '', $tail = '')
    {
        list($where, $params) = $this->where($filters);
        $sql = 'SELECT ' . $select . self::FROM . $joins . ' WHERE ' . $where . ' ' . $extraWhere . ' ' . $tail;
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------ KPI tiles

    // All the tiles in one row of numbers. Definitions (brief §2.8):
    //   stalled = not submitted yet although the call has closed;
    //   the stage of an abandonment = from_status of its history row (to_status = 'abandoned').
    public function kpis(array $filters)
    {
        $select = 'COUNT(DISTINCT p.id) AS total,
            COALESCE(SUM(p.status = \'intention\'), 0) AS intentions_now,
            COALESCE(SUM(p.id IN (SELECT project_id FROM project_status_history WHERE to_status = \'intention\')), 0) AS intentions_ever,
            COALESCE(SUM(p.status IN (\'draft\', \'preparation\')), 0) AS drafts,
            COALESCE(SUM(p.status = \'abandoned\' AND p.id IN (SELECT project_id FROM project_status_history
                         WHERE to_status = \'abandoned\' AND from_status IN (\'draft\', \'preparation\'))), 0) AS abandoned_before_submission,
            COALESCE(SUM(p.status IN (\'draft\', \'preparation\') AND c.close_date < CURDATE()), 0) AS stalled_drafts,
            COALESCE(SUM(p.status = \'abandoned\' AND p.id IN (SELECT project_id FROM project_status_history
                         WHERE to_status = \'abandoned\' AND from_status = \'intention\')), 0) AS abandoned_intentions,
            COALESCE(SUM(p.status = \'intention\' AND c.close_date < CURDATE()), 0) AS stalled_intentions,
            COALESCE(SUM(p.status IN (\'submitted\', \'evaluation\', \'accepted\', \'refused\')), 0) AS submitted,
            COALESCE(SUM(p.status IN (\'submitted\', \'evaluation\')), 0) AS awaiting,
            COALESCE(SUM(p.status = \'accepted\'), 0) AS accepted,
            COALESCE(SUM(p.status = \'refused\'), 0) AS refused,
            COALESCE(SUM(p.is_archived = 1), 0) AS archived';
        $rows = $this->fetchAll($select, $filters);
        $k = array_map('intval', $rows[0]);

        $k['not_submitted'] = $k['abandoned_before_submission'] + $k['stalled_drafts'];
        $k['not_realised'] = $k['abandoned_intentions'] + $k['stalled_intentions'];
        $k['acceptance_rate'] = $this->rate($k['accepted'], $k['accepted'] + $k['refused']);

        $conversion = $this->intentionConversion($filters);
        $k['started_as_intention'] = $conversion['started'];
        $k['intentions_submitted'] = $conversion['submitted'];
        $k['conversion_rate'] = $this->rate($conversion['submitted'], $conversion['started']);
        return $k;
    }

    // Intention -> submission rate: among the projects whose FIRST history row is an intention
    // (direct declarations start at "submitted", so they are left out of both sides),
    // how many are now submitted, under evaluation, accepted or refused.
    private function intentionConversion(array $filters)
    {
        $joins = ' JOIN project_status_history h ON h.project_id = p.id
                   AND h.id = (SELECT MIN(h2.id) FROM project_status_history h2 WHERE h2.project_id = p.id) ';
        $rows = $this->fetchAll('COUNT(DISTINCT p.id) AS started,
            COUNT(DISTINCT CASE WHEN p.status IN (\'submitted\', \'evaluation\', \'accepted\', \'refused\') THEN p.id END) AS submitted',
            $filters, $joins, 'AND h.to_status = \'intention\'');
        return array('started' => (int) $rows[0]['started'], 'submitted' => (int) $rows[0]['submitted']);
    }

    // A percentage rounded to one decimal, or null when there is nothing to divide by.
    private function rate($part, $whole)
    {
        return $whole > 0 ? round(100 * $part / $whole, 1) : null;
    }

    // ------------------------------------------------------------------ pipeline and statuses

    // Flow. Pipeline (funnel): number of projects that REACHED AT LEAST each stage, read in the history.
    // Rank of a history row: intention 1, draft 2, preparation 3, submitted / evaluation / refused 4,
    // accepted 5 (abandoned does not move a project forward). A direct declaration counts as having
    // passed the earlier stages, so the funnel only goes down.
    public function pipeline(array $filters)
    {
        $joins = ' JOIN project_status_history h ON h.project_id = p.id ';
        $rank = 'MAX(CASE h.to_status WHEN \'intention\' THEN 1 WHEN \'draft\' THEN 2 WHEN \'preparation\' THEN 3
                 WHEN \'submitted\' THEN 4 WHEN \'evaluation\' THEN 4 WHEN \'refused\' THEN 4
                 WHEN \'accepted\' THEN 5 ELSE 0 END) AS reached';
        $perProject = $this->fetchAll('p.id, ' . $rank, $filters, $joins, '', 'GROUP BY p.id');

        $stages = array('intention' => 1, 'draft' => 2, 'preparation' => 3, 'submitted' => 4, 'accepted' => 5);
        $counts = array_fill_keys(array_keys($stages), 0);
        foreach ($perProject as $row) {
            foreach ($stages as $stage => $rankOfStage) {
                if ((int) $row['reached'] >= $rankOfStage) {
                    $counts[$stage]++;
                }
            }
        }
        return $counts;
    }

    // Snapshot: array(status => number of projects), the 8 statuses always present (0 if none).
    public function byStatus(array $filters)
    {
        $counts = array_fill_keys(array('intention', 'draft', 'preparation', 'submitted', 'evaluation',
                                        'accepted', 'refused', 'abandoned'), 0);
        foreach ($this->fetchAll('p.status, COUNT(*) AS total', $filters, '', '', 'GROUP BY p.status') as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // Flow: declared submissions per year (year of projects.submission_date, filled when a submission
    // is declared, also for direct declarations entered after the fact).
    public function submissionsPerYear(array $filters)
    {
        $rows = $this->fetchAll('YEAR(p.submission_date) AS label, COUNT(*) AS total', $filters, '',
                                'AND p.submission_date IS NOT NULL', 'GROUP BY YEAR(p.submission_date) ORDER BY label');
        return $this->pairs($rows);
    }

    // ------------------------------------------------------------------ distributions (snapshot)

    // Number of projects per programme / institution / region / type / year.
    // $dimension is one of the keys below (chosen by our code, not by the request).
    public function distribution(array $filters, $dimension)
    {
        $dimensions = array(
            'programme'   => array('LEFT JOIN programmes pr ON pr.id = p.programme_id', 'COALESCE(pr.acronym, \'No programme\')'),
            'institution' => array('', 'i.acronym'),
            'region'      => array('JOIN regions r ON r.id = i.region_id', 'r.name'),
            'type'        => array('JOIN project_types t ON t.id = p.project_type_id', 't.name'),
            'year'        => array('', 'COALESCE(c.year, YEAR(p.created_at))'),
        );
        if (!isset($dimensions[$dimension])) {
            return array();
        }
        list($join, $label) = $dimensions[$dimension];
        $order = $dimension === 'year' ? 'ORDER BY label' : 'ORDER BY total DESC, label';
        $rows = $this->fetchAll($label . ' AS label, COUNT(DISTINCT p.id) AS total', $filters, $join, '',
                                'GROUP BY label ' . $order);
        return $this->pairs($rows);
    }

    // Origin: who declared the project, the researcher (porteur) or the institution.
    public function byOrigin(array $filters)
    {
        $counts = array('porteur' => 0, 'institution' => 0);
        foreach ($this->fetchAll('p.origin, COUNT(*) AS total', $filters, '', '', 'GROUP BY p.origin') as $row) {
            $counts[$row['origin']] = (int) $row['total'];
        }
        return $counts;
    }

    // ------------------------------------------------------------------ partners

    // Foreign partners per Algerian region (distinct partners of the projects of that region's institutions).
    public function partnersByRegion(array $filters)
    {
        $rows = $this->fetchAll('r.name AS label, COUNT(DISTINCT pp.partner_id) AS total', $filters,
            'JOIN regions r ON r.id = i.region_id JOIN project_partners pp ON pp.project_id = p.id', '',
            'GROUP BY r.name ORDER BY total DESC, label');
        return $this->pairs($rows);
    }

    // Per partner country: distinct partners and distinct projects.
    public function partnersByCountry(array $filters)
    {
        return $this->fetchAll('co.name_en AS country, co.continent, COUNT(DISTINCT pp.partner_id) AS partners,
                COUNT(DISTINCT p.id) AS projects', $filters,
            'JOIN project_partners pp ON pp.project_id = p.id JOIN partners pa ON pa.id = pp.partner_id
             JOIN countries co ON co.id = pa.country_id', '',
            'GROUP BY co.id, co.name_en, co.continent ORDER BY projects DESC, country');
    }

    // Most active partners: number of projects, how many were accepted.
    public function topPartners(array $filters, $limit = 5)
    {
        return $this->fetchAll('pa.id, pa.name, co.name_en AS country, COUNT(DISTINCT p.id) AS projects,
                COUNT(DISTINCT CASE WHEN p.status = \'accepted\' THEN p.id END) AS accepted', $filters,
            'JOIN project_partners pp ON pp.project_id = p.id JOIN partners pa ON pa.id = pp.partner_id
             JOIN countries co ON co.id = pa.country_id', '',
            'GROUP BY pa.id, pa.name, co.name_en ORDER BY projects DESC, accepted DESC, pa.name LIMIT ' . (int) $limit);
    }

    // Most active Algerian institutions: projects, submitted (submitted or later), accepted.
    public function topInstitutions(array $filters, $limit = 5)
    {
        return $this->fetchAll('i.id, i.acronym, i.name, COUNT(DISTINCT p.id) AS projects,
                COUNT(DISTINCT CASE WHEN p.status IN (\'submitted\', \'evaluation\', \'accepted\', \'refused\') THEN p.id END) AS submitted,
                COUNT(DISTINCT CASE WHEN p.status = \'accepted\' THEN p.id END) AS accepted', $filters, '', '',
            'GROUP BY i.id, i.acronym, i.name ORDER BY projects DESC, accepted DESC, i.acronym LIMIT ' . (int) $limit);
    }

    // ------------------------------------------------------------------ failure analysis

    // Causes ranked by number of projects, split by the stage of the failure:
    //   intention = idea never realised, draft / preparation = never submitted,
    //   submitted / evaluation = refused by the funder.
    public function failureCauses(array $filters)
    {
        return $this->fetchAll('fr.label,
                COUNT(DISTINCT p.id) AS projects,
                COUNT(DISTINCT CASE WHEN f.stage_at_failure = \'intention\' THEN p.id END) AS not_realised,
                COUNT(DISTINCT CASE WHEN f.stage_at_failure IN (\'draft\', \'preparation\') THEN p.id END) AS not_submitted,
                COUNT(DISTINCT CASE WHEN f.stage_at_failure IN (\'submitted\', \'evaluation\') THEN p.id END) AS refused',
            $filters,
            'JOIN project_failures f ON f.project_id = p.id JOIN failure_reasons fr ON fr.id = f.failure_reason_id', '',
            'GROUP BY fr.id, fr.label ORDER BY projects DESC, fr.label');
    }

    // Cross table: programme (or institution) x cause -> number of projects.
    // Returns array('columns' => causes, 'rows' => array(label => array(cause => count))).
    public function failuresBy(array $filters, $dimension)
    {
        $dimensions = array(
            'programme'   => array('LEFT JOIN programmes pr ON pr.id = p.programme_id', 'COALESCE(pr.acronym, \'No programme\')'),
            'institution' => array('', 'i.acronym'),
        );
        if (!isset($dimensions[$dimension])) {
            return array('columns' => array(), 'rows' => array());
        }
        list($join, $label) = $dimensions[$dimension];
        // The alias is "dim", not "label": failure_reasons has a column called label, and GROUP BY
        // would use that column instead of the alias.
        $rows = $this->fetchAll($label . ' AS dim, fr.label AS cause, COUNT(DISTINCT p.id) AS total', $filters,
            'JOIN project_failures f ON f.project_id = p.id JOIN failure_reasons fr ON fr.id = f.failure_reason_id ' . $join,
            '', 'GROUP BY dim, fr.label ORDER BY dim, fr.label');

        $table = array('columns' => array(), 'rows' => array());
        foreach ($rows as $row) {
            $table['columns'][$row['cause']] = $row['cause'];
            $table['rows'][$row['dim']][$row['cause']] = (int) $row['total'];
        }
        ksort($table['columns']);
        return $table;
    }

    // Support requested from the institutions, by type: active requests and how many are still open.
    public function supportNeedsByType(array $filters)
    {
        return $this->fetchAll('st.label, COUNT(*) AS requests, COALESCE(SUM(sn.handled_at IS NULL), 0) AS open', $filters,
            'JOIN project_support_needs sn ON sn.project_id = p.id AND sn.is_active = 1
             JOIN support_need_types st ON st.id = sn.support_need_type_id', '',
            'GROUP BY st.id, st.label ORDER BY requests DESC, st.label');
    }

    public function supportNeedsByInstitution(array $filters)
    {
        return $this->fetchAll('i.acronym AS label, COUNT(*) AS requests, COALESCE(SUM(sn.handled_at IS NULL), 0) AS open', $filters,
            'JOIN project_support_needs sn ON sn.project_id = p.id AND sn.is_active = 1', '',
            'GROUP BY i.id, i.acronym ORDER BY requests DESC, i.acronym');
    }

    // The latest recommendations written by the funders' evaluators.
    public function latestRecommendations(array $filters, $limit = 5)
    {
        return $this->fetchAll('e.content, e.source, e.received_date, p.id AS project_id, p.reference, p.title, p.is_archived',
            $filters, 'JOIN project_evaluations e ON e.project_id = p.id', 'AND e.kind = \'recommendation\'',
            'ORDER BY e.received_date DESC, e.id DESC LIMIT ' . (int) $limit);
    }

    // ------------------------------------------------------------------ helper

    // rows of (label, total) -> array(label => total)
    private function pairs(array $rows)
    {
        $pairs = array();
        foreach ($rows as $row) {
            $pairs[(string) $row['label']] = (int) $row['total'];
        }
        return $pairs;
    }
}
