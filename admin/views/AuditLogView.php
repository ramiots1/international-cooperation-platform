<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

// Read-only list of the audit log, newest first. Old / new values are the JSON stored by AuditLog::record(),
// shown as escaped text (folded in a <details> when long).
class AuditLogView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $f = $data['filters'];
        $o = $data['options'];
        $this->header($data['title'], array('dashboard'));
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Administration</p>
                <h1><?= $this->e($data['title']) ?></h1>
                <p class="page-lead">Every sensitive action is recorded here and can never be changed: account validations, institution verifications, actions on behalf of a researcher, reference data, archiving and real deletions.</p>
            </div>
        </div>

        <form method="get" action="index.php" class="panel filter-grid">
            <input type="hidden" name="page" value="audit">
            <?php $this->select('filter_action', 'Action', $o['actions'], $f['action']); ?>
            <?php $this->select('entity', 'Data', $o['entities'], $f['entity']); ?>
            <div class="form-row">
                <label for="user_id">Done by</label>
                <select id="user_id" name="user_id">
                    <option value="">Anyone</option>
                    <?php foreach ($o['authors'] as $author) { ?>
                        <option value="<?= $this->e($author['id']) ?>" <?= $f['user_id'] === (int) $author['id'] ? 'selected' : '' ?>><?= $this->e($author['username']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="actions filter-wide">
                <button type="submit" class="btn">Filter</button>
                <a class="btn btn-outline" href="index.php?page=audit">Reset</a>
            </div>
        </form>

        <p class="form-help"><?= (int) $data['total'] ?> entr<?= $data['total'] === 1 ? 'y' : 'ies' ?></p>
        <div class="table-wrap">
            <table class="data-table audit-table">
                <thead><tr><th>Date</th><th>By</th><th>Action</th><th>Data</th><th>Before</th><th>After</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($data['rows'] as $row) { ?>
                    <tr>
                        <td class="muted nowrap"><?= $this->e(formatDateTime($row['created_at'])) ?></td>
                        <td><?= $this->e($row['username']) ?></td>
                        <td><?= $this->e(str_replace('_', ' ', $row['action'])) ?></td>
                        <td><?= $this->e($row['entity'] . ($row['entity_id'] !== null ? ' #' . $row['entity_id'] : '')) ?></td>
                        <td><?php $this->values($row['old_values']); ?></td>
                        <td><?php $this->values($row['new_values']); ?></td>
                        <td><?= $this->e($row['ip']) ?></td>
                    </tr>
                <?php } ?>
                <?php if (empty($data['rows'])) { ?>
                    <tr><td colspan="7" class="muted">No entry for these filters.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php $this->pager($data); ?>
        <?php
        $this->footer();
    }

    private function select($name, $label, array $values, $selected)
    {
        ?>
        <div class="form-row">
            <label for="<?= $this->e($name) ?>"><?= $this->e($label) ?></label>
            <select id="<?= $this->e($name) ?>" name="<?= $this->e($name) ?>">
                <option value="">All</option>
                <?php foreach ($values as $value) { ?>
                    <option value="<?= $this->e($value) ?>" <?= $selected === $value ? 'selected' : '' ?>><?= $this->e(str_replace('_', ' ', $value)) ?></option>
                <?php } ?>
            </select>
        </div>
        <?php
    }

    // Short JSON shown as it is; long JSON (e.g. the snapshot of a deleted project) folded.
    private function values($json)
    {
        if ($json === null || $json === '') {
            ?><span class="muted">-</span><?php
        } elseif (mb_strlen($json) <= 120) {
            ?><code><?= $this->e($json) ?></code><?php
        } else {
            ?>
            <details>
                <summary><?= $this->e(mb_substr($json, 0, 60)) ?>…</summary>
                <code class="audit-json"><?= $this->e($json) ?></code>
            </details>
            <?php
        }
    }

    private function pager(array $data)
    {
        $pages = (int) ceil($data['total'] / $data['pageSize']);
        if ($pages <= 1) {
            return;
        }
        $params = array('page' => 'audit');
        if ($data['filters']['action'] !== null) {
            $params['filter_action'] = $data['filters']['action'];
        }
        if ($data['filters']['entity'] !== null) {
            $params['entity'] = $data['filters']['entity'];
        }
        if ($data['filters']['user_id'] !== null) {
            $params['user_id'] = $data['filters']['user_id'];
        }
        ?>
        <nav class="pager" aria-label="Pages">
            <?php for ($i = 1; $i <= $pages; $i++) { ?>
                <?php $params['p'] = $i; ?>
                <a href="index.php?<?= $this->e(http_build_query($params)) ?>"<?= $i === $data['page'] ? ' class="current"' : '' ?>><?= $i ?></a>
            <?php } ?>
        </nav>
        <?php
    }
}
