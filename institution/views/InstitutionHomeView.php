<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

// Page of an institution account: what needs its attention first, then all its projects,
// then the researcher registrations and the account-validation setting.
class InstitutionHomeView extends View
{
    protected $layout = 'WorkspaceLayout';

    private static $statuses = array('intention', 'draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused', 'abandoned');

    // value of requires_account_validation => label, one-line explanation
    private static $validationOptions = array(
        '1' => array('Approve each new researcher', 'A researcher who registers with your institution waits for your approval before logging in.'),
        '0' => array('No approval', 'A researcher who registers with your institution can log in at once.'),
    );

    public function render(array $data)
    {
        $institution = $data['institution'];
        $this->header($data['title'], array('dashboard', 'tables', 'forms'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($institution['name']); ?></h1>
            <div class="actions">
                <a class="btn" href="index.php?page=project&amp;action=createIntention">New intention</a>
                <a class="btn btn-secondary" href="index.php?page=project&amp;action=createDraft">New project</a>
                <a class="btn btn-outline" href="index.php?page=project&amp;action=declareDirect">Declare an already submitted project</a>
            </div>
        </div>
        <p class="muted">You follow the projects of this institution only. You can create a project in the name of the
           institution and assign it to one of your researchers, and update a status on behalf of a researcher.</p>

        <?php
        $this->renderUnacknowledged($data['unacknowledged']);
        $this->renderNeeds($data['needs']);
        $this->renderWatchList('Stalled projects', 'Not submitted yet although the deadline of their call has passed.',
            $data['stalled'], 'Call closed on', 'call_close_date');
        $this->renderWatchList('Results not entered yet', 'Still submitted or under evaluation although the call\'s results were due.',
            $data['awaitingResult'], 'Results due on', 'call_result_date');
        ?>

        <div class="tiles">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile tile-<?php echo $this->e($status); ?>">
                    <span class="count"><?php echo isset($data['counts'][$status]) ? (int) $data['counts'][$status] : 0; ?></span>
                    <span class="label"><?php echo $this->e(statusLabel($status)); ?></span>
                </div>
            <?php } ?>
        </div>

        <?php $this->renderProjects($data['projects']); ?>
        <?php $this->renderRegistrations($data['pending']); ?>
        <?php $this->renderSettings($institution); ?>
        <?php
        $this->footer();
    }

    private function projectLink(array $project)
    {
        return '<a href="index.php?page=project&amp;action=show&amp;id=' . $this->e($project['id']) . '">'
             . $this->e($project['title']) . '</a>';
    }

    // Projects recorded by researchers in the name of the institution, not yet seen by it.
    private function renderUnacknowledged(array $projects)
    {
        ?>
        <div class="panel">
            <h2>Projects declared in your name</h2>
            <?php if (empty($projects)) { ?>
                <p class="muted">Nothing new: you have acknowledged every project declared in your name.</p>
            <?php } else { ?>
                <p class="muted">Your researchers recorded these projects in the name of your institution.</p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Reference</th><th>Title</th><th>Holder</th><th>Status</th><th>Recorded on</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($projects as $project) { ?>
                            <tr>
                                <td><?php echo $this->e($project['reference']); ?></td>
                                <td><?php echo $this->projectLink($project); ?></td>
                                <td><?php echo $this->e($project['holder_label']); ?></td>
                                <td><?php StatusBadge::render($project['status']); ?></td>
                                <td><?php echo $this->e(formatDateTime($project['created_at'])); ?></td>
                                <td>
                                    <form method="post" action="index.php?page=institution&amp;action=acknowledge&amp;id=<?php echo $this->e($project['id']); ?>">
                                        <?php echo Csrf::field(); ?>
                                        <button type="submit" class="btn btn-small">Acknowledge</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    private function renderNeeds(array $needs)
    {
        ?>
        <div class="panel">
            <h2>Support requests</h2>
            <?php if (empty($needs)) { ?>
                <p class="muted">No support request is waiting.</p>
            <?php } else { ?>
                <p class="muted">Contact the researcher outside the platform, then mark the request as handled.</p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Support</th><th>Project</th><th>Holder</th><th>Details</th><th>Requested on</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($needs as $need) { ?>
                            <tr>
                                <td><?php echo $this->e($need['label']); ?></td>
                                <td><?php echo $this->projectLink(array('id' => $need['project_id'], 'title' => $need['title'])); ?>
                                    <?php StatusBadge::render($need['status']); ?></td>
                                <td><?php echo $this->e($need['holder_label']); ?></td>
                                <td><?php echo $this->e($need['comment'] === null ? '-' : $need['comment']); ?></td>
                                <td><?php echo $this->e(formatDate($need['requested_at'])); ?></td>
                                <td>
                                    <form method="post" action="index.php?page=institution&amp;action=handleNeed&amp;id=<?php echo $this->e($need['id']); ?>">
                                        <?php echo Csrf::field(); ?>
                                        <button type="submit" class="btn btn-small">Mark as handled</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    // Lists computed from the call dates (nothing stored): stalled projects, results not entered.
    private function renderWatchList($title, $explanation, array $projects, $dateLabel, $dateField)
    {
        ?>
        <div class="panel">
            <h2><?php echo $this->e($title); ?></h2>
            <p class="muted"><?php echo $this->e($explanation); ?></p>
            <?php if (empty($projects)) { ?>
                <p class="muted">None.</p>
            <?php } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Reference</th><th>Title</th><th>Holder</th><th>Status</th><th>Call</th><th><?php echo $this->e($dateLabel); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($projects as $project) { ?>
                            <tr>
                                <td><?php echo $this->e($project['reference']); ?></td>
                                <td><?php echo $this->projectLink($project); ?></td>
                                <td><?php echo $this->e($project['holder_label']); ?></td>
                                <td><?php StatusBadge::render($project['status']); ?></td>
                                <td><?php echo $this->e($project['call_title']); ?></td>
                                <td><?php echo $this->e(formatDate($project[$dateField])); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    private function renderProjects(array $projects)
    {
        ?>
        <h2>Projects of the institution</h2>
        <?php if (empty($projects)) { ?>
            <p class="panel">No project has been recorded for this institution yet.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Reference</th><th>Title</th><th>Holder</th><th>Type</th><th>Status</th><th>Last update</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($projects as $project) { ?>
                        <tr>
                            <td><?php echo $this->e($project['reference']); ?></td>
                            <td><?php echo $this->projectLink($project); ?>
                                <?php if ($project['origin'] === 'institution') { ?><br><span class="muted">Created by the institution</span><?php } ?></td>
                            <td><?php echo $this->e($project['holder_label']); ?></td>
                            <td><?php echo $this->e($project['type_name']); ?></td>
                            <td><?php StatusBadge::render($project['status']); ?></td>
                            <td><?php echo $this->e(formatDateTime($project['updated_at'])); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php }
    }

    private function renderRegistrations(array $pending)
    {
        ?>
        <div class="panel">
            <h2>Registrations waiting for approval</h2>
            <?php if (empty($pending)) { ?>
                <p class="muted">No registration is waiting for your approval.</p>
            <?php } else { ?>
                <p class="muted">These researchers registered with your institution. They cannot log in until you approve them.</p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Name</th><th>Username</th><th>Email</th><th>Registered</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pending as $user) { ?>
                            <tr>
                                <td><?php echo $this->e($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                <td><?php echo $this->e($user['username']); ?></td>
                                <td><?php echo $this->e($user['email']); ?></td>
                                <td><?php echo $this->e(formatDateTime($user['created_at'])); ?></td>
                                <td>
                                    <form method="post" class="inline-form" action="index.php?page=institution&amp;action=decideRegistration&amp;id=<?php echo $this->e($user['id']); ?>">
                                        <?php echo Csrf::field(); ?>
                                        <button type="submit" name="decision" value="approve" class="btn btn-small">Approve</button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    private function renderSettings(array $institution)
    {
        ?>
        <div class="panel">
            <h2>Validation of new researcher accounts</h2>
            <form method="post" action="index.php?page=institution&amp;action=saveSettings" class="form-wide">
                <?php echo Csrf::field(); ?>
                <?php foreach (self::$validationOptions as $value => $option) { ?>
                    <div class="check-row">
                        <input type="radio" id="validation_<?php echo $this->e($value); ?>" name="requires_account_validation" value="<?php echo $this->e($value); ?>"
                            <?php echo (string) $institution['requires_account_validation'] === (string) $value ? 'checked' : ''; ?>>
                        <label for="validation_<?php echo $this->e($value); ?>"><strong><?php echo $this->e($option[0]); ?></strong></label>
                        <span class="hint"><?php echo $this->e($option[1]); ?></span>
                    </div>
                <?php } ?>
                <button type="submit" class="btn btn-secondary">Save</button>
            </form>
        </div>
        <?php
    }
}
