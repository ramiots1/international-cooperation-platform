<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

class MyProjectsView extends View
{
    protected $layout = 'WorkspaceLayout';

    private static $statuses = array('intention', 'draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused', 'abandoned');

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard', 'tables'));
        ?>
        <div class="page-head">
            <h1>My projects</h1>
            <div class="actions">
                <a class="btn" href="index.php?page=project&amp;action=createIntention">New intention</a>
                <a class="btn btn-secondary" href="index.php?page=project&amp;action=createDraft">New project</a>
                <a class="btn btn-outline" href="index.php?page=project&amp;action=declareDirect">Declare an already submitted project</a>
            </div>
        </div>

        <div class="tiles">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile tile-<?= $this->e($status) ?>">
                    <span class="count"><?= isset($data['counts'][$status]) ? (int) $data['counts'][$status] : 0 ?></span>
                    <span class="label"><?= $this->e(statusLabel($status)) ?></span>
                </div>
            <?php } ?>
        </div>

        <?php if (empty($data['projects'])) { ?>
            <p class="panel">You have no records yet. Start with an intention if you only have an idea.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Reference</th><th>Title</th><th>Type</th><th>Status</th><th>Last update</th><th>Next action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['projects'] as $project) { ?>
                        <tr>
                            <td><?= $this->e($project['reference']) ?></td>
                            <td>
                                <a href="index.php?page=project&amp;action=show&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($project['title']) ?></a>
                                <?php if ($project['origin'] === 'institution') { ?>
                                    <br><span class="muted">Created by the institution</span>
                                <?php } ?>
                            </td>
                            <td><?= $this->e($project['type_name']) ?></td>
                            <td><?php StatusBadge::render($project['status']); ?></td>
                            <td><?= $this->e(formatDateTime($project['updated_at'])) ?></td>
                            <td><?php $this->nextAction($project); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <?php
        $this->footer();
    }

    // The next possible action for the holder, according to the status: array(action, label).
    private static $nextActions = array(
        'intention'   => array('show', 'Convert to a draft'),
        'draft'       => array('edit', 'Continue the draft'),
        'preparation' => array('show', 'Declare the submission'),
        'submitted'   => array('show', 'Update the status'),
        'evaluation'  => array('show', 'Update the status'),
    );

    private function nextAction(array $project)
    {
        $status = $project['status'];
        list($action, $label) = isset(self::$nextActions[$status]) ? self::$nextActions[$status] : array('show', 'View');
        ?><a href="index.php?page=project&amp;action=<?= $this->e($action) ?>&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($label) ?></a><?php
    }
}
