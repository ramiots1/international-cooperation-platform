<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

// Shell of one reference-data screen. The table and the form are drawn by public/js/admin.js
// from the JSON returned by AdminController::list().
class ReferenceView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard', 'tables', 'forms'));
        ?>
        <h1>Reference data</h1>
        <ul class="ref-tabs">
            <?php foreach ($data['entities'] as $key => $label) { ?>
                <li><a class="<?php echo $key === $data['entity'] ? 'active' : ''; ?>"
                       href="index.php?page=admin&amp;action=reference&amp;entity=<?php echo $this->e($key); ?>"><?php echo $this->e($label); ?></a></li>
            <?php } ?>
        </ul>

        <div id="reference-app" data-entity="<?php echo $this->e($data['entity']); ?>" data-csrf="<?php echo $this->e($data['csrf']); ?>">
            <div id="ref-message" class="flash" role="alert" style="display:none"></div>

            <div class="page-head">
                <h2 id="ref-title"><?php echo $this->e($data['title']); ?></h2>
                <button type="button" id="ref-add" class="btn btn-secondary">Add a record</button>
            </div>

            <form id="ref-form" class="panel form-wide" style="display:none" novalidate>
                <h2 id="ref-form-title"></h2>
                <div id="ref-fields"></div>
                <div class="actions">
                    <button type="submit" class="btn">Save</button>
                    <button type="button" id="ref-cancel" class="btn btn-outline">Cancel</button>
                </div>
            </form>

            <div class="table-wrap"><table class="data-table" id="ref-table"><tbody><tr><td>Loading...</td></tr></tbody></table></div>
            <p class="muted">A record used by other data (projects, partners, accounts...) can only be deactivated: inactive records stay visible on existing projects but disappear from the forms. Delete works only for a record that nothing uses.</p>
        </div>
        <?php
        $this->footer(array('admin'));
    }
}
