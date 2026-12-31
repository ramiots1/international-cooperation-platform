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

$(function () {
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
