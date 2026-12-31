<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

class AdminDashboardView extends View
{
    protected $layout = 'AdminLayout';

    private static $statuses = array('intention', 'draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused', 'abandoned');

    public function render(array $data)
    {
        $stats = $data['stats'];
        $totalProjects = array_sum($stats['byStatus']);
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Administration</p>
                <h1>Dashboard</h1>
            </div>
            <div class="actions">
                <a class="btn btn-outline" href="index.php?page=admin&amp;action=reference">Manage reference data</a>
                <a class="btn" href="index.php?page=admin&amp;action=users">Manage users</a>
            </div>
        </div>

        <div class="tiles">
            <div class="tile"><span class="count"><?= (int) $stats['users']['total'] ?></span>
                <span class="label">Users (<?= (int) $stats['users']['active'] ?> active)</span></div>
            <div class="tile"><span class="count"><?= (int) $stats['institutions']['total'] ?></span>
                <span class="label">Institutions (<?= (int) $stats['institutions']['active'] ?> active)</span></div>
            <div class="tile"><span class="count"><?= (int) $totalProjects ?></span>
                <span class="label">Projects and intentions</span></div>
        </div>

        <div class="section-head">
            <h2 class="section-label">Projects by status</h2>
            <a class="link-more" href="index.php?page=stats">Full dashboard and analysis</a>
        </div>
        <div class="tiles tiles-4">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile">
                    <span class="count"><?= isset($stats['byStatus'][$status]) ? (int) $stats['byStatus'][$status] : 0 ?></span>
                    <span class="label"><?= $this->e(statusLabel($status)) ?></span>
                </div>
            <?php } ?>
        </div>

        <h2 class="section-label">Reference data</h2>
        <ul class="ref-tabs">
            <?php foreach ($data['entities'] as $key => $label) { ?>
                <li><a href="index.php?page=admin&amp;action=reference&amp;entity=<?= $this->e($key) ?>"><?= $this->e($label) ?></a></li>
            <?php } ?>
        </ul>
        <?php
        $this->footer();
    }
}
