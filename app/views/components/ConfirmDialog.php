<?php
// The one "Are you sure?" window of the site, printed once on every page by Layout::scripts().
// A form or a button asks for it with data-confirm="the message"; public/js/app.js fills the
// message and only sends the form when the user clicks the confirm button.
// Optional attributes: data-confirm-button="Button label", data-confirm-danger (red button).
class ConfirmDialog
{
    public static function render()
    {
        ?>
<div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="confirm-title">Are you sure?</h2>
            </div>
            <div class="modal-body">
                <p class="confirm-text"></p>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn confirm-yes">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>
        <?php
    }
}
