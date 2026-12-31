<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

class MyProjectsView extends View
{
    protected $layout = 'WorkspaceLayout';

    // The 4 tiles of the mockup: each one adds up the counts of some statuses.
    // The exact status of each project is still shown by its chip in the table.
    private static $tiles = array(
        'Ideas'              => array('intention'),
        'In preparation'     => array('draft', 'preparation'),
        'Awaiting the result' => array('submitted', 'evaluation'),
        'Finished'           => array('accepted', 'refused', 'abandoned'),
    );

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Project holder workspace</p>
                <h1>My projects</h1>
            </div>
            <div class="actions">
                <a class="btn btn-outline" href="index.php?page=project&amp;action=declareDirect">Declare an already submitted project</a>
                <a class="btn btn-outline" href="index.php?page=project&amp;action=createDraft">New project</a>
                <a class="btn" href="index.php?page=project&amp;action=createIntention">New intention</a>
            </div>
        </div>

        <div class="tiles tiles-4">
            <?php foreach (self::$tiles as $label => $statuses) { ?>
                <div class="tile">
                    <span class="count"><?= $this->sumCounts($data['counts'], $statuses) ?></span>
                    <span class="label"><?= $this->e($label) ?></span>
                </div>
            <?php } ?>
        </div>

        <?php if (empty($data['projects'])) { ?>
            <p class="panel">You have no records yet. Start with an intention if you only have an idea.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Project</th>
                            <th scope="col">Programme</th>
                            <th scope="col">Status</th>
                            <th scope="col">Updated</th>
                            <th scope="col" class="col-end">Next step</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['projects'] as $project) { ?>
                        <tr>
                            <td class="col-main">
                                <a class="cell-title" href="index.php?page=project&amp;action=show&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($project['title']) ?></a>
                                <span class="cell-meta">
                                    <?= $this->e($project['reference']) ?> · <?= $this->e($project['type_name']) ?>
                                    <?php if ($project['origin'] === 'institution') { ?> · Created by the institution<?php } ?>
                                </span>
                            </td>
                            <td class="<?= $project['programme_acronym'] === null ? 'muted' : '' ?>">
                                <?= $this->e($project['programme_acronym'] === null ? 'Not chosen' : $project['programme_acronym']) ?>
                            </td>
                            <td class="nowrap"><?php StatusBadge::render($project['status']); ?></td>
                            <td class="muted nowrap"><?= $this->e(formatDate($project['updated_at'])) ?></td>
                            <td class="col-end"><?php $this->nextAction($project); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="form-help">A project stays editable until its submission is declared.</p>
        <?php } ?>
        <?php
        $this->footer();
    }

    private function sumCounts(array $counts, array $statuses)
    {
        $total = 0;
        foreach ($statuses as $status) {
            $total += isset($counts[$status]) ? (int) $counts[$status] : 0;
        }
        return $total;
    }

    // The next possible action for the holder, according to the status: array(action, label).
    private static $nextActions = array(
        'intention'   => array('show', 'Convert to a draft'),
        'draft'       => array('edit', 'Continue the draft'),
        'preparation' => array('show', 'Declare the submission'),
        'submitted'   => array('show', 'Update the status'),
        'evaluation'  => array('show', 'Update the status'),
    );

    // Finished projects only offer "View", in a quieter colour (as in the mockup).
    private function nextAction(array $project)
    {
        $status = $project['status'];
        $isFinal = !isset(self::$nextActions[$status]);
        list($action, $label) = $isFinal ? array('show', 'View') : self::$nextActions[$status];
        ?><a class="<?= $isFinal ? 'link-quiet' : '' ?>" href="index.php?page=project&amp;action=<?= $this->e($action) ?>&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($label) ?></a><?php
    }
}
