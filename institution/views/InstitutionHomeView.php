<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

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
        </div>
        <p class="muted">You supervise the projects of this institution only. The list below is read-only.</p>

        <div class="panel">
            <h2>Registrations waiting for approval</h2>
            <?php if (empty($data['pending'])) { ?>
                <p class="muted">No registration is waiting for your approval.</p>
            <?php } else { ?>
                <p class="muted">These researchers registered with your institution. They cannot log in until you approve them.</p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Name</th><th>Username</th><th>Email</th><th>Registered</th><th>Decision</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($data['pending'] as $user) { ?>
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

        <div class="tiles">
            <?php foreach (self::$statuses as $status) { ?>
                <div class="tile tile-<?php echo $this->e($status); ?>">
                    <span class="count"><?php echo isset($data['counts'][$status]) ? (int) $data['counts'][$status] : 0; ?></span>
                    <span class="label"><?php echo $this->e(statusLabel($status)); ?></span>
                </div>
            <?php } ?>
        </div>

        <h2>Projects of the institution</h2>
        <?php if (empty($data['projects'])) { ?>
            <p class="panel">No project has been recorded for this institution yet.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Reference</th><th>Title</th><th>Holder</th><th>Type</th><th>Status</th><th>Last update</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['projects'] as $project) { ?>
                        <tr>
                            <td><?php echo $this->e($project['reference']); ?></td>
                            <td><?php echo $this->e($project['title']); ?></td>
                            <td><?php echo $this->e($project['holder_label']); ?></td>
                            <td><?php echo $this->e($project['type_name']); ?></td>
                            <td><?php StatusBadge::render($project['status']); ?></td>
                            <td><?php echo $this->e(formatDateTime($project['updated_at'])); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <?php
        $this->footer();
    }
}
