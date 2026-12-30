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
        $this->header($data['title'], array('dashboard', 'tables', 'forms'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($data['title']); ?></h1>
        </div>
        <p class="muted">Projects of open calls come first. Projects of calls closed in earlier years are shown only on request.</p>

        <form method="get" action="index.php" id="consult-filters" class="panel filter-grid">
            <input type="hidden" name="page" value="consult">
            <div class="form-row filter-wide">
                <label for="q">Search (title, institution, holder, programme)</label>
                <input type="search" id="q" name="q" maxlength="100" value="<?php echo $this->e($f['q']); ?>">
            </div>
            <?php $this->select('type_id', 'Type', $o['types'], 'name', $f['type_id']); ?>
            <div class="form-row">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All</option>
                    <?php foreach ($o['statuses'] as $status) { ?>
                        <option value="<?php echo $this->e($status); ?>" <?php echo $f['status'] === $status ? 'selected' : ''; ?>><?php echo $this->e(statusLabel($status)); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="result">Result</label>
                <select id="result" name="result">
                    <option value="">All</option>
                    <?php foreach ($o['results'] as $value => $label) { ?>
                        <option value="<?php echo $this->e($value); ?>" <?php echo $f['result'] === $value ? 'selected' : ''; ?>><?php echo $this->e($label); ?></option>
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
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?php echo $this->e($f['year_from']); ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?php echo $this->e($f['year_to']); ?>">
            </div>
            <div class="check-row filter-wide">
                <input type="checkbox" id="show_closed" name="show_closed" value="1" <?php echo $f['show_closed'] ? 'checked' : ''; ?>>
                <label for="show_closed">Show the closed calls of previous years</label>
            </div>
            <?php if ($data['isNational']) { ?>
                <div class="check-row filter-wide">
                    <input type="checkbox" id="archived" name="archived" value="1" <?php echo $f['archived'] ? 'checked' : ''; ?>>
                    <label for="archived">Show the archived projects instead</label>
                </div>
            <?php } ?>
            <div class="actions filter-wide">
                <button type="submit" class="btn btn-secondary">Filter</button>
                <a class="btn btn-outline" href="index.php?page=consult">Reset</a>
            </div>
        </form>

        <p class="muted" id="consult-total"><?php echo (int) $data['total']; ?> project(s)</p>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Reference</th><th>Title</th><th>Institution</th><th>Holder</th><th>Type</th><th>Programme</th><th>Call</th><th>Year</th><th>Status</th></tr>
                </thead>
                <tbody id="consult-rows">
                <?php foreach ($data['rows'] as $row) { ?>
                    <tr>
                        <td><?php echo $this->e($row['reference']); ?></td>
                        <td><a href="<?php echo $this->e($row['url']); ?>"><?php echo $this->e($row['title']); ?></a></td>
                        <td><?php echo $this->e($row['institution']); ?></td>
                        <td><?php echo $this->e($row['holder']); ?></td>
                        <td><?php echo $this->e($row['type']); ?></td>
                        <td><?php echo $this->e($row['programme']); ?></td>
                        <td><?php echo $this->e($row['call']); ?></td>
                        <td><?php echo (int) $row['year']; ?></td>
                        <td><?php StatusBadge::render($row['status']); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <p id="consult-empty" class="panel" <?php echo empty($data['rows']) ? '' : 'hidden'; ?>>No project matches these filters.</p>
        <?php $this->pager($data); ?>
        <?php
        $this->footer(array('consultation'));
    }

    private function select($name, $label, array $rows, $column, $selected)
    {
        ?>
        <div class="form-row">
            <label for="<?php echo $this->e($name); ?>"><?php echo $this->e($label); ?></label>
            <select id="<?php echo $this->e($name); ?>" name="<?php echo $this->e($name); ?>">
                <option value="">All</option>
                <?php foreach ($rows as $row) { ?>
                    <option value="<?php echo $this->e($row['id']); ?>" <?php echo $selected === (int) $row['id'] ? 'selected' : ''; ?>><?php echo $this->e($row[$column]); ?></option>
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
                <a href="index.php?<?php echo $this->e($data['query'] . '&p=' . $i); ?>" data-page="<?php echo $i; ?>"
                   class="<?php echo $i === $data['page'] ? 'current' : ''; ?>"><?php echo $i; ?></a>
            <?php } ?>
        </nav>
        <?php
    }
}
