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
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Institution workspace &middot; <?= $this->e($institution['acronym']) ?></p>
                <h1><?= $this->e($institution['name']) ?></h1>
                <p class="page-lead">You follow the projects of this institution only. You can create a project in the name of the
                   institution and assign it to one of your researchers, and update a status on behalf of a researcher.</p>
            </div>
            <div class="actions">
                <a class="btn btn-outline" href="index.php?page=project&amp;action=declareDirect">Declare an already submitted project</a>
                <a class="btn btn-outline" href="index.php?page=project&amp;action=createDraft">New project</a>
                <a class="btn" href="index.php?page=project&amp;action=createIntention">New intention</a>
            </div>
        </div>

        <div class="tiles tiles-4">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile">
                    <span class="count"><?= isset($data['counts'][$status]) ? (int) $data['counts'][$status] : 0 ?></span>
                    <span class="label"><?= $this->e(statusLabel($status)) ?></span>
                </div>
            <?php } ?>
        </div>

        <?php
        $this->renderUnacknowledged($data['unacknowledged']);
        $this->renderNeeds($data['needs']);
        $this->renderWatchList('Stalled projects', 'Not submitted yet although the deadline of their call has passed.',
            $data['stalled'], 'Call closed on', 'call_close_date');
        $this->renderWatchList('Results not entered yet', 'Still submitted or under evaluation although the call\'s results were due.',
            $data['awaitingResult'], 'Results due on', 'call_result_date');
        $this->renderProjects($data['projects']);
        $this->renderRegistrations($data['pending']);
        $this->renderSettings($institution);
        $this->footer();
    }

    // Title of a section (small grey capitals) and one sentence under it.
    private function sectionHead($title, $explanation)
    {
        ?>
        <h2 class="section-label"><?= $this->e($title) ?></h2>
        <?php if ($explanation !== '') { ?>
            <p class="form-help section-help"><?= $this->e($explanation) ?></p>
        <?php }
    }

    // A white card with one grey sentence, for an empty list.
    private function emptyCard($text)
    {
        ?><div class="list-card"><p class="list-empty"><?= $this->e($text) ?></p></div><?php
    }

    // First cell of a project row: the title (link) and a grey line under it.
    private function projectCell(array $project, $meta)
    {
        ?>
        <td class="col-main">
            <a class="cell-title" href="index.php?page=project&amp;action=show&amp;id=<?= $this->e($project['id']) ?>"><?= $this->e($project['title']) ?></a>
            <span class="cell-meta"><?= $this->e($meta) ?></span>
        </td>
        <?php
    }

    // Projects recorded by researchers in the name of the institution, not yet seen by it.
    private function renderUnacknowledged(array $projects)
    {
        ?>
        <section class="project-section">
            <?php $this->sectionHead('Projects declared in your name', empty($projects) ? '' : 'Your researchers recorded these projects in the name of your institution.'); ?>
            <?php if (empty($projects)) {
                $this->emptyCard('Nothing new: you have acknowledged every project declared in your name.');
            } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Recorded on</th><th scope="col" class="col-end">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($projects as $project) { ?>
                            <tr>
                                <?php $this->projectCell($project, $project['reference'] . ' · ' . $project['holder_label']); ?>
                                <td class="nowrap"><?php StatusBadge::render($project['status']); ?></td>
                                <td class="muted nowrap"><?= $this->e(formatDateTime($project['created_at'])) ?></td>
                                <td class="col-end">
                                    <form method="post" action="index.php?page=institution&amp;action=acknowledge&amp;id=<?= $this->e($project['id']) ?>">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-small">Acknowledge</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
    }

    private function renderNeeds(array $needs)
    {
        ?>
        <section class="project-section">
            <?php $this->sectionHead('Support requests', empty($needs) ? '' : 'Contact the researcher outside the platform, then mark the request as handled.'); ?>
            <?php if (empty($needs)) {
                $this->emptyCard('No support request is waiting.');
            } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Support</th><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Requested on</th><th scope="col" class="col-end">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($needs as $need) { ?>
                            <tr>
                                <td class="col-side">
                                    <span class="cell-title"><?= $this->e($need['label']) ?></span>
                                    <span class="cell-meta"><?= $this->e($need['comment'] === null ? 'No details' : $need['comment']) ?></span>
                                </td>
                                <?php $this->projectCell(array('id' => $need['project_id'], 'title' => $need['title']), $need['holder_label']); ?>
                                <td class="nowrap"><?php StatusBadge::render($need['status']); ?></td>
                                <td class="muted nowrap"><?= $this->e(formatDate($need['requested_at'])) ?></td>
                                <td class="col-end">
                                    <form method="post" action="index.php?page=institution&amp;action=handleNeed&amp;id=<?= $this->e($need['id']) ?>">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-small">Mark as handled</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
    }

    // Lists computed from the call dates (nothing stored): stalled projects, results not entered.
    private function renderWatchList($title, $explanation, array $projects, $dateLabel, $dateField)
    {
        ?>
        <section class="project-section">
            <?php $this->sectionHead($title, $explanation); ?>
            <?php if (empty($projects)) {
                $this->emptyCard('None.');
            } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Call</th><th scope="col" class="col-end"><?= $this->e($dateLabel) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($projects as $project) { ?>
                            <tr>
                                <?php $this->projectCell($project, $project['reference'] . ' · ' . $project['holder_label']); ?>
                                <td class="nowrap"><?php StatusBadge::render($project['status']); ?></td>
                                <td><?= $this->e($project['call_title']) ?></td>
                                <td class="col-end muted"><?= $this->e(formatDate($project[$dateField])) ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
    }

    private function renderProjects(array $projects)
    {
        ?>
        <section class="project-section">
            <?php $this->sectionHead('Projects of the institution', ''); ?>
            <?php if (empty($projects)) {
                $this->emptyCard('No project has been recorded for this institution yet.');
            } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th scope="col">Project</th><th scope="col">Holder</th><th scope="col">Status</th><th scope="col" class="col-end">Updated</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($projects as $project) { ?>
                            <tr>
                                <?php $this->projectCell($project, $project['reference'] . ' · ' . $project['type_name']
                                    . ($project['origin'] === 'institution' ? ' · Created by the institution' : '')); ?>
                                <td><?= $this->e($project['holder_label']) ?></td>
                                <td class="nowrap"><?php StatusBadge::render($project['status']); ?></td>
                                <td class="col-end muted"><?= $this->e(formatDate($project['updated_at'])) ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
    }

    private function renderRegistrations(array $pending)
    {
        ?>
        <section class="project-section">
            <?php $this->sectionHead('Registrations waiting for approval', empty($pending) ? '' : 'These researchers registered with your institution. They cannot log in until you approve them.'); ?>
            <?php if (empty($pending)) {
                $this->emptyCard('No registration is waiting for your approval.');
            } else { ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th scope="col">Researcher</th><th scope="col">Email</th><th scope="col">Registered</th><th scope="col" class="col-end">Decision</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pending as $user) { ?>
                            <tr>
                                <td class="col-main">
                                    <span class="cell-title"><?= $this->e($user['first_name'] . ' ' . $user['last_name']) ?></span>
                                    <span class="cell-meta"><?= $this->e($user['username']) ?></span>
                                </td>
                                <td><?= $this->e($user['email']) ?></td>
                                <td class="muted nowrap"><?= $this->e(formatDateTime($user['created_at'])) ?></td>
                                <td class="col-end">
                                    <form method="post" class="row-actions" action="index.php?page=institution&amp;action=decideRegistration&amp;id=<?= $this->e($user['id']) ?>">
                                        <?= Csrf::field() ?>
                                        <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline" data-confirm="Reject this registration? The researcher will not be able to log in, and this cannot be undone." data-confirm-button="Reject" data-confirm-danger>Reject</button>
                                        <button type="submit" name="decision" value="approve" class="btn btn-small">Approve</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <?php
    }
    private function renderSettings(array $institution)
    {
        ?>
        <h2 class="section-label">Validation of new researcher accounts</h2>
        <div class="panel">
            <form method="post" action="index.php?page=institution&amp;action=saveSettings">
                <?= Csrf::field() ?>
                <?php foreach (self::$validationOptions as $value => $option) { ?>
                    <div class="check-row">
                        <input type="radio" id="validation_<?= $this->e($value) ?>" name="requires_account_validation" value="<?= $this->e($value) ?>"
                            <?= (string) $institution['requires_account_validation'] === (string) $value ? 'checked' : '' ?>>
                        <label for="validation_<?= $this->e($value) ?>"><strong><?= $this->e($option[0]) ?></strong></label>
                        <span class="hint"><?= $this->e($option[1]) ?></span>
                    </div>
                <?php } ?>
                <button type="submit" class="btn">Save</button>
            </form>
        </div>
        <?php
    }
}
