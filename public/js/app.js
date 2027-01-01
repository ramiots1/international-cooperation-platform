// Shared behaviour, loaded on every page (after jQuery and Bootstrap).

// Small message at the bottom right of the screen, for Ajax results. The text is inserted with
// .text(), never as HTML. isError = true shows it in the error colour and announces it at once.
function showToast(message, isError) {
    var $toast = $('<div class="toast" aria-atomic="true">')
        .attr('role', isError ? 'alert' : 'status')
        .toggleClass('toast-error', isError === true);
    $('<div class="toast-body">').text(message).appendTo($toast);
    $toast.appendTo('#toasts');
    $toast.on('hidden.bs.toast', function () { $toast.remove(); });
    new bootstrap.Toast($toast[0], { delay: 4000 }).show();
}

// "Are you sure?" window (ConfirmDialog component). onYes runs when the user confirms;
// onCancel (optional) runs when the window is closed in any other way.
var confirmYes = null;
var confirmCancel = null;

function askConfirmation(message, buttonLabel, isDanger, onYes, onCancel) {
    var $dialog = $('#confirm-modal');
    confirmYes = onYes;
    confirmCancel = onCancel || null;
    $dialog.find('.confirm-text').text(message);
    $dialog.find('.confirm-yes').text(buttonLabel || 'Confirm').toggleClass('btn-danger', isDanger === true);
    bootstrap.Modal.getOrCreateInstance($dialog[0]).show();
}

$(function () {
    var $dialog = $('#confirm-modal');

    $dialog.find('.confirm-yes').on('click', function () {
        var action = confirmYes;
        confirmYes = null;
        confirmCancel = null;              // confirmed: closing the window is not a cancel
        bootstrap.Modal.getOrCreateInstance($dialog[0]).hide();
        action();
    });

    $dialog.on('hidden.bs.modal', function () {
        var cancel = confirmCancel;
        confirmYes = null;
        confirmCancel = null;
        if (cancel) {
            cancel();
        }
    });

    // Asks before sending the form. clicked = the submit button that asked (null for a whole form).
    // A form inside a window (abandon, status update) hides that window first, because two Bootstrap
    // windows cannot be open together, and shows it again, with what was typed, if the user cancels.
    function confirmBeforeSending($source, form, clicked) {
        var parent = $(form).closest('.modal')[0] || null;
        var ask = function () {
            askConfirmation($source.data('confirm'), $source.data('confirmButton'), $source.is('[data-confirm-danger]'),
                function () {
                    if (clicked) {
                        form.requestSubmit(clicked);      // keeps the clicked button (decision=reject)
                    } else {
                        form.dataset.confirmed = '1';   // lets the next submit event through
                        form.requestSubmit();
                    }
                },
                function () {
                    if (parent) {
                        bootstrap.Modal.getOrCreateInstance(parent).show();
                    }
                });
        };
        if (parent) {
            $(parent).one('hidden.bs.modal', ask);
            bootstrap.Modal.getOrCreateInstance(parent).hide();
        } else {
            ask();
        }
    }

    // A submit button with data-confirm (Reject next to Approve): only that button asks.
    // requestSubmit() does not fire a new click, so the confirmed send is not asked again.
    $(document).on('click', 'button[type=submit][data-confirm]', function (event) {
        if (!this.form.checkValidity()) {
            return;                               // let the browser point at the missing field first
        }
        event.preventDefault();
        confirmBeforeSending($(this), this.form, this);
    });

    // A form with data-confirm asks whichever button sends it; the second pass (after Confirm) goes through.
    $(document).on('submit', 'form[data-confirm]', function (event) {
        if (this.dataset.confirmed === '1') {
            delete this.dataset.confirmed;
            return;
        }
        event.preventDefault();
        confirmBeforeSending($(this), this, null);
    });

    // Light / dark theme. The script at the top of <head> already applied the saved theme;
    // here the button switches it and remembers the choice in localStorage.
    var $toggles = $('.theme-toggle');

    function isDark() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }

    function showToggleState() {
        $toggles.attr('aria-pressed', isDark() ? 'true' : 'false')
            .attr('aria-label', isDark() ? 'Switch to light theme' : 'Switch to dark theme');
    }

    $toggles.on('click', function () {
        var theme = isDark() ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', theme);
        try { localStorage.setItem('theme', theme); } catch (e) { /* storage blocked: the choice lasts until reload */ }
        showToggleState();
    });
    showToggleState();

    // Show / hide password buttons on the authentication forms.
    $('.toggle-password').on('click', function () {
        var $input = $('#' + $(this).data('target'));
        var show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $(this).text(show ? 'Hide' : 'Show').attr('aria-pressed', show);
    });
});
