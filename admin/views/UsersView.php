<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

class UsersView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard', 'tables'));
        ?>
        <div class="page-head">
            <h1>Users</h1>
            <a class="btn btn-secondary" href="index.php?page=admin&amp;action=createUser">Create an institution or gestionnaire account</a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Institution</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($data['users'] as $user) { ?>
                    <tr>
                        <td><?php echo $this->e($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td><?php echo $this->e($user['username']); ?></td>
                        <td><?php echo $this->e($user['email']); ?></td>
                        <td><?php echo $this->e($user['role_label']); ?></td>
                        <td><?php echo $this->e($user['institution_acronym'] === null ? '-' : $user['institution_acronym']); ?></td>
                        <td><?php echo $this->e(ucfirst($user['account_status'])); ?></td>
                        <td>
                            <?php if ((int) $user['id'] === (int) $data['currentId']) { ?>
                                <span class="muted">You</span>
                            <?php } elseif ($user['account_status'] === 'pending' && $user['role_code'] === 'porteur') { ?>
                                <form method="post" class="inline-form" action="index.php?page=admin&amp;action=decideRegistration&amp;id=<?php echo $this->e($user['id']); ?>">
                                    <?php echo Csrf::field(); ?>
                                    <button type="submit" name="decision" value="approve" class="btn btn-small">Approve</button>
                                    <button type="submit" name="decision" value="reject" class="btn btn-small btn-outline">Reject</button>
                                </form>
                            <?php } elseif ($user['account_status'] === 'pending') { ?>
                                <span class="muted">Waiting for the ministry</span>
                            <?php } elseif ($user['account_status'] === 'rejected') { ?>
                                <span class="muted">Registration refused</span>
                            <?php } else { ?>
                                <form method="post" action="index.php?page=admin&amp;action=toggleUser&amp;id=<?php echo $this->e($user['id']); ?>">
                                    <?php echo Csrf::field(); ?>
                                    <button type="submit" class="btn btn-small btn-outline"><?php echo $user['account_status'] === 'active' ? 'Deactivate' : 'Activate'; ?></button>
                                </form>
                            <?php } ?>
                            <?php if ((int) $user['id'] !== (int) $data['currentId']) { ?>
                                <?php // Real deletion: refused by the server when the account is used anywhere. ?>
                                <form method="post" class="inline-form" action="index.php?page=admin&amp;action=deleteUser&amp;id=<?php echo $this->e($user['id']); ?>"
                                      onsubmit="return confirm('Delete this account for good? Only an unused account can be deleted.');">
                                    <?php echo Csrf::field(); ?>
                                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
        $this->footer();
    }
}
