// Shared behaviour: show / hide password buttons on the authentication forms.
$(function () {
    $('.toggle-password').on('click', function () {
        var $input = $('#' + $(this).data('target'));
        var show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $(this).text(show ? 'Hide' : 'Show').attr('aria-pressed', show);
    });
});
