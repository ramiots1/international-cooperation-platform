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
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Ministry</p>
                <h1>Pending Institutions</h1>
                <p class="page-lead">These institutions registered themselves. Until you verify them, their account cannot log in
                    and researchers cannot register with them.</p>
            </div>
        </div>

        <?php if (empty($data['pending'])) { ?>
            <p class="panel">No institution is waiting for verification.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Institution</th><th scope="col">Type</th><th scope="col">Wilaya / Region</th>
                            <th scope="col">Contact</th><th scope="col">Registered</th><th scope="col" class="col-end">Decision</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['pending'] as $row) { ?>
                        <tr>
                            <td class="col-main">
                                <span class="cell-title"><?= $this->e($row['acronym']) ?></span>
                                <span class="cell-meta"><?= $this->e($row['name']) ?></span>
                            </td>
                            <td><?= $this->e(self::$typeLabels[$row['type']]) ?></td>
                            <td><?= $this->e(($row['wilaya'] === null ? '-' : $row['wilaya']) . ' / ' . $row['region_name']) ?></td>
                            <td>
                                <?php if ($row['username'] === null) { ?>
                                    <span class="muted">No contact account</span>
                                <?php } else { ?>
                                    <?= $this->e($row['first_name'] . ' ' . $row['last_name']) ?>
                                    <span class="cell-meta"><?= $this->e($row['email']) ?></span>
                                <?php } ?>
                            </td>
                            <td class="muted nowrap"><?= $this->e($row['created_at'] === null ? '-' : formatDateTime($row['created_at'])) ?></td>
                            <td class="col-end">
                                <form method="post" class="row-actions" action="index.php?page=gestionnaire&amp;action=decideInstitution&amp;id=<?= $this->e($row['id']) ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline" data-confirm="Reject this institution? Its account will not be able to log in, and this cannot be undone." data-confirm-button="Reject" data-confirm-danger>Reject</button>
                                    <button type="submit" name="decision" value="verify" class="btn btn-small">Verify</button>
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
