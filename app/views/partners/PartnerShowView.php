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
        $this->header($data['title']);
        ?>
        <p class="page-context"><a href="index.php?page=partner">&larr; All partners</a></p>
        <div class="page-head">
            <div>
                <p class="page-context"><?= $this->e($data['types'][$p['partner_type']] . ' · ' . ($p['city'] === null ? '' : $p['city'] . ', ') . $p['country'] . ' (' . $p['continent'] . ')') ?></p>
                <h1><?= $this->e($p['name']) ?></h1>
            </div>
        </div>

        <div class="tiles">
            <div class="tile"><span class="count"><?= (int) $p['projects_total'] ?></span><span class="label">Projects</span></div>
            <div class="tile"><span class="count"><?= (int) $p['projects_submitted'] ?></span><span class="label">Submitted</span></div>
            <div class="tile"><span class="count"><?= (int) $p['projects_accepted'] ?></span><span class="label">Accepted</span></div>
            <div class="tile"><span class="count"><?= (int) $p['institutions_total'] ?></span><span class="label">Algerian institutions</span></div>
        </div>

        <section class="project-section">
        <h2 class="section-label">Information</h2>
        <table class="detail-table">
            <tr><th>Parent organisation</th><td><?= $this->e($p['parent_organisation'] === null ? '-' : $p['parent_organisation']) ?></td></tr>
            <tr><th>Website</th><td><?php if ($p['website'] === null) { ?>-<?php } else { ?>
                <a href="<?= $this->e($p['website']) ?>" rel="noopener noreferrer" target="_blank"><?= $this->e($p['website']) ?></a><?php } ?></td></tr>
        </table>
        </section>

        <section class="project-section">
            <h2 class="section-label">Algerian institutions working with this partner</h2>
            <div class="list-card">
                <?php if (empty($data['institutions'])) { ?>
                    <p class="list-empty">None yet.</p>
                <?php } ?>
                <?php foreach ($data['institutions'] as $institution) { ?>
                    <div class="list-row">
                        <div>
                            <span class="cell-title"><?= $this->e($institution['acronym']) ?></span>
                            <span class="cell-meta"><?= $this->e($institution['name']) ?></span>
                        </div>
                        <div class="list-end"><?= (int) $institution['shared_projects'] ?> project(s)</div>
                    </div>
                <?php } ?>
            </div>
        </section>

        <section class="project-section">
            <h2 class="section-label">Projects</h2>
            <?php if (empty($data['projects'])) { ?>
                <div class="list-card"><p class="list-empty">No project of this partner is visible to your account.</p></div>
            <?php } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Project</th><th scope="col">Institution</th><th scope="col">Role of the partner</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($data['projects'] as $project) { ?>
                            <tr>
                                <td class="col-main">
                                    <a class="cell-title" href="index.php?page=<?= $this->e($data['projectPage']) ?>&amp;action=show&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($project['title']) ?></a>
                                    <span class="cell-meta"><?= $this->e($project['reference']) ?></span>
                                </td>
                                <td><?= $this->e($project['institution_acronym']) ?></td>
                                <td><?= $this->e(ProjectPartner::$roles[$project['role']]) ?></td>
                                <td class="nowrap"><?php StatusBadge::render($project['status']); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
        $this->footer();
    }
}
