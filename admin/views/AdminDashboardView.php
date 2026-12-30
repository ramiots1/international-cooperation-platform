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
        $this->header($data['title'], array('dashboard'));
        ?>
        <div class="page-head">
            <h1>Administration dashboard</h1>
            <div class="actions">
                <a class="btn" href="index.php?page=admin&amp;action=users">Manage users</a>
                <a class="btn btn-outline" href="index.php?page=admin&amp;action=reference">Manage reference data</a>
            </div>
        </div>

        <div class="tiles">
            <div class="tile"><span class="count"><?php echo (int) $stats['users']['total']; ?></span>
                <span class="label">Users (<?php echo (int) $stats['users']['active']; ?> active)</span></div>
            <div class="tile"><span class="count"><?php echo (int) $stats['institutions']['total']; ?></span>
                <span class="label">Institutions (<?php echo (int) $stats['institutions']['active']; ?> active)</span></div>
            <div class="tile"><span class="count"><?php echo (int) $totalProjects; ?></span>
                <span class="label">Projects and intentions</span></div>
        </div>

        <h2>Projects by status</h2>
        <div class="tiles">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile tile-<?php echo $this->e($status); ?>">
                    <span class="count"><?php echo isset($stats['byStatus'][$status]) ? (int) $stats['byStatus'][$status] : 0; ?></span>
                    <span class="label"><?php echo $this->e(statusLabel($status)); ?></span>
                </div>
            <?php } ?>
        </div>

        <p><a class="btn btn-secondary" href="index.php?page=stats">Open the full dashboard and analysis</a></p>

        <h2>Reference data</h2>
        <div class="actions">
            <?php foreach ($data['entities'] as $key => $label) { ?>
                <a class="btn btn-small btn-outline" href="index.php?page=admin&amp;action=reference&amp;entity=<?php echo $this->e($key); ?>"><?php echo $this->e($label); ?></a>
            <?php } ?>
        </div>
        <?php
        $this->footer();
    }
}
