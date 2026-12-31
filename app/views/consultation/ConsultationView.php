<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

// National table (gestionnaire, admin) or the institution's own table. PHP prints the first page;
// public/js/consultation.js then reloads the rows with Ajax when a filter changes (same URL parameters).
class ConsultationView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $f = $data['filters'];
        $o = $data['options'];
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context"><?= $data['isNational'] ? 'All institutions' : 'Your institution only' ?></p>
                <h1><?= $this->e($data['title']) ?></h1>
                <p class="page-lead">Projects of open calls come first. Projects of calls closed in earlier years are shown only on request.</p>
            </div>
        </div>

        <form method="get" action="index.php" id="consult-filters" class="panel filter-grid">
            <input type="hidden" name="page" value="consult">
            <div class="form-row filter-wide">
                <label for="q">Search (title, institution, holder, programme)</label>
                <input type="search" id="q" name="q" maxlength="100" value="<?= $this->e($f['q']) ?>">
            </div>
            <?php $this->select('type_id', 'Type', $o['types'], 'name', $f['type_id']); ?>
            <div class="form-row">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All</option>
                    <?php foreach ($o['statuses'] as $status) { ?>
                        <option value="<?= $this->e($status) ?>" <?= $f['status'] === $status ? 'selected' : '' ?>><?= $this->e(statusLabel($status)) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="result">Result</label>
                <select id="result" name="result">
                    <option value="">All</option>
                    <?php foreach ($o['results'] as $value => $label) { ?>
                        <option value="<?= $this->e($value) ?>" <?= $f['result'] === $value ? 'selected' : '' ?>><?= $this->e($label) ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php $this->select('programme_id', 'Programme', $o['programmes'], 'acronym', $f['programme_id']); ?>
            <?php if ($data['isNational']) { ?>
                <?php $this->select('region_id', 'Region', $o['regions'], 'name', $f['region_id']); ?>
                <?php $this->select('institution_id', 'Institution', $o['institutions'], 'acronym', $f['institution_id']); ?>
            <?php } ?>
            <div class="form-row">
                <label for="year_from">Year from</label>
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?= $this->e($f['year_from']) ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?= $this->e($f['year_to']) ?>">
            </div>
            <div class="check-row filter-wide">
                <input type="checkbox" id="show_closed" name="show_closed" value="1" <?= $f['show_closed'] ? 'checked' : '' ?>>
                <label for="show_closed">Show the closed calls of previous years</label>
            </div>
            <?php if ($data['isNational']) { ?>
                <div class="check-row filter-wide">
                    <input type="checkbox" id="archived" name="archived" value="1" <?= $f['archived'] ? 'checked' : '' ?>>
                    <label for="archived">Show the archived projects instead</label>
                </div>
            <?php } ?>
            <div class="actions filter-wide">
                <button type="submit" class="btn">Filter</button>
                <a class="btn btn-outline" href="index.php?page=consult">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th scope="col">Project</th><th scope="col">Institution</th><th scope="col">Programme / call</th><th scope="col">Year</th><th scope="col">Status</th></tr>
                </thead>
                <tbody id="consult-rows">
                <?php foreach ($data['rows'] as $row) { ?>
                    <tr>
                        <td class="col-main">
                            <a class="cell-title" href="<?= $this->e($row['url']) ?>"><?= $this->e($row['title']) ?></a>
                            <span class="cell-meta"><?= $this->e($row['reference'] . ' · ' . $row['type'] . ' · ' . $row['holder']) ?></span>
                        </td>
                        <td><?= $this->e($row['institution']) ?></td>
                        <td>
                            <span><?= $this->e($row['programme']) ?></span>
                            <span class="cell-meta"><?= $this->e($row['call']) ?></span>
                        </td>
                        <td class="muted"><?= (int) $row['year'] ?></td>
                        <td class="nowrap"><?php StatusBadge::render($row['status']); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <p id="consult-empty" class="panel" <?= empty($data['rows']) ? '' : 'hidden' ?>>No project matches these filters.</p>
        <div class="table-foot">
            <span id="consult-total"><?= (int) $data['total'] ?> project(s)</span>
            <?php $this->pager($data); ?>
        </div>
        <?php
        $this->footer(array('consultation'));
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

    // Plain links (work without JavaScript); consultation.js intercepts them to load the page with Ajax.
    private function pager(array $data)
    {
        $pages = max(1, (int) ceil($data['total'] / $data['pageSize']));
        ?>
        <nav class="pager" id="consult-pager" aria-label="Pages">
            <?php for ($i = 1; $i <= $pages; $i++) { ?>
                <a href="index.php?<?= $this->e($data['query'] . '&p=' . $i) ?>" data-page="<?= $i ?>"
                   class="<?= $i === $data['page'] ? 'current' : '' ?>"><?= $i ?></a>
            <?php } ?>
        </nav>
        <?php
    }
}
