<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

// Shell of one reference-data screen. The table and the form fields are drawn by public/js/admin.js
// from the JSON returned by ReferenceController::list(). The form opens in a Bootstrap modal;
// the answers of the server are shown as toasts (showToast() in app.js).
class ReferenceView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Administration</p>
                <h1>Reference data</h1>
                <p class="page-lead">The lists used by the forms: regions, institutions, project types, programmes, calls and more.</p>
            </div>
        </div>

        <ul class="ref-tabs">
            <?php foreach ($data['entities'] as $key => $label) { ?>
                <li><a class="<?= $key === $data['entity'] ? 'active' : '' ?>"
                       href="index.php?page=admin&amp;action=reference&amp;entity=<?= $this->e($key) ?>"><?= $this->e($label) ?></a></li>
            <?php } ?>
        </ul>

        <div id="reference-app" data-entity="<?= $this->e($data['entity']) ?>" data-csrf="<?= $this->e($data['csrf']) ?>">
            <div class="section-head">
                <h2 id="ref-title"><?= $this->e($data['title']) ?></h2>
                <button type="button" id="ref-add" class="btn">Add a record</button>
            </div>

            <div class="table-wrap"><table class="data-table" id="ref-table"><tbody><tr><td>Loading...</td></tr></tbody></table></div>
            <p class="form-help">A record used by other data (projects, partners, accounts...) can only be deactivated: inactive records stay visible on existing projects but disappear from the forms. Delete works only for a record that nothing uses.</p>

            <div class="modal fade" id="ref-modal" tabindex="-1" aria-labelledby="ref-form-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title" id="ref-form-title">Record</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="ref-form" novalidate>
                                <div id="ref-fields"></div>
                                <div class="modal-actions">
                                    <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        $this->footer(array('admin'));
    }
}
