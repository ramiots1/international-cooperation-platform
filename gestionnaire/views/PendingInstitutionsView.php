<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/gestionnaire/layouts/GestionnaireLayout.php';

class PendingInstitutionsView extends View
{
    protected $layout = 'GestionnaireLayout';

    private static $typeLabels = array('university' => 'University', 'school' => 'Higher school', 'research_centre' => 'Research centre');

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard', 'tables'));
        ?>
        <div class="page-head">
            <h1>Pending Institutions</h1>
        </div>
        <p class="muted">These institutions registered themselves. Until you verify them, their account cannot log in
            and researchers cannot register with them.</p>

        <?php if (empty($data['pending'])) { ?>
            <p class="panel">No institution is waiting for verification.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Institution</th><th>Type</th><th>Wilaya / Region</th><th>Contact</th><th>Registered</th><th>Decision</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['pending'] as $row) { ?>
                        <tr>
                            <td><strong><?php echo $this->e($row['acronym']); ?></strong><br><?php echo $this->e($row['name']); ?></td>
                            <td><?php echo $this->e(self::$typeLabels[$row['type']]); ?></td>
                            <td><?php echo $this->e(($row['wilaya'] === null ? '-' : $row['wilaya']) . ' / ' . $row['region_name']); ?></td>
                            <td>
                                <?php if ($row['username'] === null) { ?>
                                    <span class="muted">No contact account</span>
                                <?php } else { ?>
                                    <?php echo $this->e($row['first_name'] . ' ' . $row['last_name']); ?><br>
                                    <span class="muted"><?php echo $this->e($row['email']); ?></span>
                                <?php } ?>
                            </td>
                            <td><?php echo $this->e($row['created_at'] === null ? '-' : formatDateTime($row['created_at'])); ?></td>
                            <td>
                                <form method="post" class="inline-form" action="index.php?page=gestionnaire&amp;action=decideInstitution&amp;id=<?php echo $this->e($row['id']); ?>">
                                    <?php echo Csrf::field(); ?>
                                    <button type="submit" name="decision" value="verify" class="btn btn-small">Verify</button>
                                    <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline">Reject</button>
                                </form>
                            </td>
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
