<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/ChartView.php';

// Dashboard and analysis. Every figure says whether it is a snapshot (status now) or a flow
// (read in the status history). The filters are a plain GET form: the page reloads with them in the URL.
class StatisticsView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $k = $data['kpis'];
        $this->header($data['title'], array('dashboard'));
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Statistics</p>
                <h1><?= $this->e($data['title']) ?></h1>
                <p class="page-lead">
                    <span class="kind kind-snapshot">snapshot</span> = the status of the projects now.
                    <span class="kind kind-flow">flow</span> = what happened to them, read in the status history.
                    Archived projects are included.
                </p>
            </div>
        </div>

        <?php $this->filterForm($data); ?>

        <h2 class="section-title">Overview (<?= (int) $k['total'] ?> projects<?= $k['archived'] > 0 ? ', ' . (int) $k['archived'] . ' archived' : '' ?>)</h2>
        <div class="tiles kpi-tiles">
            <?php
            $this->tile($k['intentions_now'] . ' / ' . $k['intentions_ever'], 'Intentions (now / ever)', 'flow', 'intention',
                'Now in intention / projects that were ever an intention');
            $this->tile($k['drafts'], 'Drafts and in preparation', 'snapshot', 'preparation');
            $this->tile($k['not_submitted'], 'Not submitted', 'snapshot', 'abandoned',
                $k['abandoned_before_submission'] . ' abandoned as draft or in preparation + ' . $k['stalled_drafts'] . ' stalled (call closed)');
            $this->tile($k['not_realised'], 'Intentions not realised', 'snapshot', 'intention',
                $k['abandoned_intentions'] . ' abandoned as intention + ' . $k['stalled_intentions'] . ' stalled');
            $this->tile($k['submitted'], 'Submitted', 'snapshot', 'submitted', 'Submitted, under evaluation, accepted or refused');
            $this->tile($k['awaiting'], 'Awaiting the result', 'snapshot', 'evaluation');
            $this->tile($k['accepted'], 'Accepted', 'snapshot', 'accepted');
            $this->tile($k['refused'], 'Refused', 'snapshot', 'refused');
            $this->tile($this->percent($k['conversion_rate']), 'Intention → submission', 'flow', 'submitted',
                $k['intentions_submitted'] . ' submitted out of ' . $k['started_as_intention'] . ' projects that started as an intention');
            $this->tile($this->percent($k['acceptance_rate']), 'Acceptance rate', 'snapshot', 'accepted',
                'Accepted / (accepted + refused)');
            ?>
        </div>

        <div class="chart-grid">
            <section class="panel">
                <h2>Pipeline <span class="kind kind-flow">flow</span></h2>
                <p class="muted">Projects that reached at least each stage.</p>
                <?php ChartView::funnel('Pipeline', $data['pipeline']); ?>
            </section>
            <section class="panel">
                <h2>Current statuses <span class="kind kind-snapshot">snapshot</span></h2>
                <?php ChartView::statusPie('Current statuses', $data['byStatus']); ?>
            </section>
            <section class="panel">
                <h2>Submissions per year <span class="kind kind-flow">flow</span></h2>
                <p class="muted">Year of the declared submission date.</p>
                <?php ChartView::line('Submissions per year', $data['submissions']); ?>
            </section>
            <section class="panel">
                <h2>Who declared the project <span class="kind kind-snapshot">snapshot</span></h2>
                <p class="muted">Researchers sometimes declare a project without telling their institution.</p>
                <?php ChartView::bars('Origin', array(
                    'Researcher (porteur)' => $data['byOrigin']['porteur'],
                    'Institution'          => $data['byOrigin']['institution'],
                )); ?>
            </section>
        </div>

        <h2 class="section-title">Distributions <span class="kind kind-snapshot">snapshot</span></h2>
        <div class="chart-grid">
            <?php
            $this->barPanel('By programme', $data['byProgramme']);
            if ($data['isNational']) {
                $this->barPanel('By institution', $data['byInstitution']);
                $this->barPanel('By region', $data['byRegion']);
            }
            $this->barPanel('By type', $data['byType']);
            $this->barPanel('By year (call year, else creation year)', $data['byYear']);
            ?>
        </div>

        <h2 class="section-title">Partners</h2>
        <div class="chart-grid">
            <?php if ($data['isNational']) { $this->barPanel('Foreign partners per Algerian region', $data['partnersRegion']); } ?>
            <section class="panel">
                <h2>Partners per country</h2>
                <?php $this->table(array('Country', 'Continent', 'Partners', 'Projects'), $data['partnersCountry'],
                    array('country', 'continent', 'partners', 'projects')); ?>
            </section>
            <section class="panel">
                <h2>Most active partners</h2>
                <?php $this->table(array('Partner', 'Country', 'Projects', 'Accepted'), $data['topPartners'],
                    array('name', 'country', 'projects', 'accepted')); ?>
            </section>
            <?php if ($data['isNational']) { ?>
                <section class="panel">
                    <h2>Most active institutions</h2>
                    <?php $this->table(array('Institution', 'Projects', 'Submitted', 'Accepted'), $data['topInstitutions'],
                        array('acronym', 'projects', 'submitted', 'accepted')); ?>
                </section>
            <?php } ?>
        </div>

        <h2 class="section-title">Failure analysis</h2>
        <section class="panel">
            <h2>Causes, ranked</h2>
            <p class="muted">Number of projects per cause. Idea not realised = failed as an intention; not submitted = failed as a draft or in preparation; refused = refused by the funder.</p>
            <?php $this->table(array('Cause', 'Projects', 'Idea not realised', 'Not submitted', 'Refused'), $data['failureCauses'],
                array('label', 'projects', 'not_realised', 'not_submitted', 'refused')); ?>
        </section>
        <div class="chart-grid">
            <section class="panel">
                <h2>Programme × cause</h2>
                <?php $this->crossTable('Programme', $data['failuresProgramme']); ?>
            </section>
            <?php if ($data['isNational']) { ?>
                <section class="panel">
                    <h2>Institution × cause</h2>
                    <?php $this->crossTable('Institution', $data['failuresInstitution']); ?>
                </section>
            <?php } ?>
            <section class="panel">
                <h2>Support needs by type</h2>
                <?php $this->table(array('Support', 'Requests', 'Still open'), $data['needsByType'], array('label', 'requests', 'open')); ?>
            </section>
            <?php if ($data['isNational']) { ?>
                <section class="panel">
                    <h2>Support needs by institution</h2>
                    <?php $this->table(array('Institution', 'Requests', 'Still open'), $data['needsByInstitution'], array('label', 'requests', 'open')); ?>
                </section>
            <?php } ?>
        </div>

        <section class="panel">
            <h2>Latest evaluator recommendations</h2>
            <?php $this->recommendations($data['recommendations'], $data['isNational']); ?>
        </section>
        <?php
        $this->footer();
    }

    // ------------------------------------------------------------------ pieces

    private function filterForm(array $data)
    {
        $f = $data['filters'];
        $o = $data['options'];
        ?>
        <form method="get" action="index.php" class="panel filter-grid">
            <input type="hidden" name="page" value="stats">
            <div class="form-row">
                <label for="year_from">Year from</label>
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?= $this->e($f['year_from']) ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?= $this->e($f['year_to']) ?>">
            </div>
            <?php if ($data['isNational']) { ?>
                <?php $this->select('institution_id', 'Institution', $o['institutions'], 'acronym', $f['institution_id']); ?>
                <?php $this->select('region_id', 'Region', $o['regions'], 'name', $f['region_id']); ?>
            <?php } ?>
            <?php $this->select('programme_id', 'Programme', $o['programmes'], 'acronym', $f['programme_id']); ?>
            <?php $this->select('type_id', 'Type', $o['types'], 'name', $f['type_id']); ?>
            <div class="actions filter-wide">
                <button type="submit" class="btn">Apply</button>
                <a class="btn btn-outline" href="index.php?page=stats">Reset</a>
            </div>
        </form>
        <?php
    }

    private function select($name, $label, array $rows, $column, $selected)
    {
        ?>
        <div class="form-row">
            <label for="<?= $this->e($name) ?>"><?= $this->e($label) ?></label>
            <select id="<?= $this->e($name) ?>" name="<?= $this->e($name) ?>">
                <option value="">All</option>
                <?php foreach ($rows as $row) { ?>
                    <option value="<?= $this->e($row['id']) ?>" <?= $selected === (int) $row['id'] ? 'selected' : '' ?>><?= $this->e($row[$column]) ?></option>
                <?php } ?>
            </select>
        </div>
        <?php
    }

    // One KPI tile: big number, label, kind (snapshot / flow), optional explanation.
    private function tile($value, $label, $kind, $status, $help = '')
    {
        ?>
        <div class="tile tile-<?= $this->e($status) ?>">
            <span class="count"><?= $this->e($value) ?></span>
            <span class="label"><?= $this->e($label) ?></span>
            <span class="kind kind-<?= $this->e($kind) ?>"><?= $this->e($kind) ?></span>
            <?php if ($help !== '') { ?><small class="tile-help"><?= $this->e($help) ?></small><?php } ?>
        </div>
        <?php
    }

    private function percent($rate)
    {
        return $rate === null ? '—' : $rate . ' %';
    }

    private function barPanel($title, array $values)
    {
        ?>
        <section class="panel">
            <h2><?= $this->e($title) ?></h2>
            <?php ChartView::bars($title, $values); ?>
        </section>
        <?php
    }

    // A simple table: $headers, $rows (arrays), $columns = keys to print in order.
    private function table(array $headers, array $rows, array $columns)
    {
        if (empty($rows)) {
            ?><p class="muted">No data for these filters.</p><?php
            return;
        }
        ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach ($headers as $header) { ?>
                            <th><?= $this->e($header) ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) { ?>
                        <tr>
                            <?php foreach ($columns as $column) { ?>
                                <td><?= $this->e($row[$column]) ?></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    // Cross table built by Statistics::failuresBy(): one row per label, one column per cause.
    private function crossTable($firstHeader, array $table)
    {
        if (empty($table['rows'])) {
            ?><p class="muted">No failure recorded for these filters.</p><?php
            return;
        }
        ?>
        <div class="table-wrap">
            <table class="data-table cross-table">
                <thead>
                    <tr>
                        <th><?= $this->e($firstHeader) ?></th>
                        <?php foreach ($table['columns'] as $cause) { ?>
                            <th><?= $this->e($cause) ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($table['rows'] as $label => $counts) { ?>
                        <tr>
                            <th scope="row"><?= $this->e($label) ?></th>
                            <?php foreach ($table['columns'] as $cause) { ?>
                                <td><?= isset($counts[$cause]) ? (int) $counts[$cause] : '' ?></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function recommendations(array $rows, $isNational)
    {
        if (empty($rows)) {
            ?><p class="muted">No recommendation recorded for these filters.</p><?php
            return;
        }
        ?>
        <ul class="recommendations">
            <?php foreach ($rows as $row) { ?>
                <?php $url = $this->recommendationUrl($row, $isNational); ?>
                <li>
                    <blockquote><?= $this->e($row['content']) ?></blockquote>
                    <small class="muted"><?php if ($url !== null) { ?><a href="<?= $this->e($url) ?>"><?= $this->e($row['reference']) ?></a><?php } else { ?><?= $this->e($row['reference']) ?><?php } ?> · <?= $this->e($row['title']) ?> · <?= $this->e($row['source']) ?> · <?= $this->e(formatDate($row['received_date'])) ?></small>
                </li>
            <?php } ?>
        </ul>
        <?php
    }

    // The gestionnaire / admin open the read-only consultation page; the institution its own
    // project page, which an archived project no longer has (null: no link).
    private function recommendationUrl(array $row, $isNational)
    {
        if ($isNational) {
            return 'index.php?page=consult&action=show&id=' . (int) $row['project_id'];
        }
        if ((int) $row['is_archived'] === 0) {
            return 'index.php?page=project&action=show&id=' . (int) $row['project_id'];
        }
        return null;
    }
}
