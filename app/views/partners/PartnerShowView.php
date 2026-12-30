<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// One partner: identity, national counts, Algerian institutions involved, and the projects the user may read.
class PartnerShowView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $p = $data['partner'];
        $this->header($data['title'], array('dashboard', 'tables'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($p['name']); ?></h1>
        </div>
        <p class="muted"><?php echo $this->e($data['types'][$p['partner_type']] . ' · ' . ($p['city'] === null ? '' : $p['city'] . ', ') . $p['country'] . ' (' . $p['continent'] . ')'); ?></p>

        <div class="tiles">
            <div class="tile"><span class="count"><?php echo (int) $p['projects_total']; ?></span><span class="label">Projects</span></div>
            <div class="tile tile-submitted"><span class="count"><?php echo (int) $p['projects_submitted']; ?></span><span class="label">Submitted</span></div>
            <div class="tile tile-accepted"><span class="count"><?php echo (int) $p['projects_accepted']; ?></span><span class="label">Accepted</span></div>
            <div class="tile"><span class="count"><?php echo (int) $p['institutions_total']; ?></span><span class="label">Algerian institutions</span></div>
        </div>

        <table class="detail-table">
            <tr><th>Parent organisation</th><td><?php echo $this->e($p['parent_organisation'] === null ? '-' : $p['parent_organisation']); ?></td></tr>
            <tr><th>Website</th><td><?php if ($p['website'] === null) { echo '-'; } else { ?>
                <a href="<?php echo $this->e($p['website']); ?>" rel="noopener noreferrer" target="_blank"><?php echo $this->e($p['website']); ?></a><?php } ?></td></tr>
        </table>

        <div class="panel">
            <h2>Algerian institutions working with this partner</h2>
            <?php if (empty($data['institutions'])) { ?>
                <p class="muted">None yet.</p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($data['institutions'] as $institution) { ?>
                        <li><?php echo $this->e($institution['name'] . ' (' . $institution['acronym'] . ')'); ?>
                            <span class="muted">- <?php echo (int) $institution['shared_projects']; ?> project(s)</span></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>

        <div class="panel">
            <h2>Projects</h2>
            <?php if (empty($data['projects'])) { ?>
                <p class="muted">No project of this partner is visible to your account.</p>
            <?php } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Reference</th><th>Title</th><th>Institution</th><th>Role of the partner</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($data['projects'] as $project) { ?>
                            <tr>
                                <td><?php echo $this->e($project['reference']); ?></td>
                                <td><?php if ($data['canOpen']) { ?>
                                        <a href="index.php?page=project&amp;action=show&amp;id=<?php echo $this->e($project['id']); ?>"><?php echo $this->e($project['title']); ?></a>
                                    <?php } else { echo $this->e($project['title']); } ?></td>
                                <td><?php echo $this->e($project['institution_acronym']); ?></td>
                                <td><?php echo $this->e(ProjectPartner::$roles[$project['role']]); ?></td>
                                <td><?php StatusBadge::render($project['status']); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>

        <p><a href="index.php?page=partner">&larr; All partners</a></p>
        <?php
        $this->footer();
    }
}
