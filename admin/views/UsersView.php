<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

class UsersView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Administration</p>
                <h1>Users</h1>
            </div>
            <div class="actions">
                <a class="btn" href="index.php?page=admin&amp;action=createUser">Create an institution or gestionnaire account</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th scope="col">User</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Institution</th><th scope="col">Status</th><th scope="col" class="col-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($data['users'] as $user) { ?>
                    <tr>
                        <td class="col-main">
                            <span class="cell-title"><?= $this->e($user['first_name'] . ' ' . $user['last_name']) ?></span>
                            <span class="cell-meta"><?= $this->e($user['username']) ?></span>
                        </td>
                        <td><?= $this->e($user['email']) ?></td>
                        <td><?= $this->e($user['role_label']) ?></td>
                        <td><?= $this->e($user['institution_acronym'] === null ? '-' : $user['institution_acronym']) ?></td>
                        <td><span class="state-chip state-<?= $this->e($user['account_status']) ?>"><?= $this->e(ucfirst($user['account_status'])) ?></span></td>
                        <td class="col-end"><div class="row-actions">
                            <?php if ((int) $user['id'] === (int) $data['currentId']) { ?>
                                <span class="muted">You</span>
                            <?php } elseif ($user['account_status'] === 'pending' && $user['role_code'] === 'porteur') { ?>
                                <form method="post" class="row-actions" action="index.php?page=admin&amp;action=decideRegistration&amp;id=<?= $this->e($user['id']) ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline" data-confirm="Reject this registration? The researcher will not be able to log in, and this cannot be undone." data-confirm-button="Reject" data-confirm-danger>Reject</button>
                                    <button type="submit" name="decision" value="approve" class="btn btn-small">Approve</button>
                                </form>
                            <?php } elseif ($user['account_status'] === 'pending') { ?>
                                <span class="muted">Waiting for the ministry</span>
                            <?php } elseif ($user['account_status'] === 'rejected') { ?>
                                <span class="muted">Registration refused</span>
                            <?php } else { ?>
                                <form method="post" action="index.php?page=admin&amp;action=toggleUser&amp;id=<?= $this->e($user['id']) ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-small btn-outline"><?= $user['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php } ?>
                            <?php if ((int) $user['id'] !== (int) $data['currentId']) { ?>
                                <?php // Real deletion: refused by the server when the account is used anywhere. ?>
                                <form method="post" action="index.php?page=admin&amp;action=deleteUser&amp;id=<?= $this->e($user['id']) ?>"
                                      data-confirm="Delete this account for good? Only an unused account can be deleted. This cannot be undone." data-confirm-button="Delete" data-confirm-danger>
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                </form>
                            <?php } ?>
                        </div></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
        $this->footer();
    }
}
