// Partner rows: autocomplete on the name (Ajax GET partner/search), so an existing partner is
// picked instead of being created twice. The server checks everything again (find-or-create).
$(function () {
    $('.partner-row').each(function () {
        var $row = $(this);
        var $id = $row.find('.partner-id');
        var $name = $row.find('.partner-name');
        var $country = $row.find('.partner-country');
        var $list = $row.find('.partner-suggestions');
        var $picked = $row.find('.partner-picked');
        var $newFields = $row.find('.partner-new');
        var timer = null;

        // A picked partner needs no city/type/website: those fields are only for a new one.
        function showPicked(isPicked) {
            $picked.prop('hidden', !isPicked);
            $newFields.toggle(!isPicked);
        }

        function clearPick() {
            if ($id.val() !== '') {
                $id.val('');
                showPicked(false);
            }
        }

        function search() {
            var term = $.trim($name.val());
            if (term.length < 2) {
                $list.empty().prop('hidden', true);
                return;
            }
            $.getJSON('index.php', { page: 'partner', action: 'search', q: term, country_id: $country.val() })
                .done(function (answer) {
                    $list.empty();
                    if (!answer.success || answer.data.length === 0) {
                        $list.prop('hidden', true);
                        return;
                    }
                    $.each(answer.data, function (i, partner) {
                        // .text(): names typed by other users are never inserted as HTML
                        var place = (partner.city ? partner.city + ', ' : '') + partner.country;
                        $('<li tabindex="0">').text(partner.name + ' (' + place + ')')
                            .data('partner', partner)
                            .appendTo($list);
                    });
                    $list.prop('hidden', false);
                });
        }

        function pick($item) {
            var partner = $item.data('partner');
            $id.val(partner.id);
            $name.val(partner.name);
            $country.val(String(partner.country_id));
            $list.empty().prop('hidden', true);
            showPicked(true);
        }

        $name.on('input', function () {
            clearPick();
            clearTimeout(timer);
            timer = setTimeout(search, 250); // wait until the user stops typing
        });
        $country.on('change', clearPick);
        $list.on('click', 'li', function () { pick($(this)); });
        $list.on('keydown', 'li', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                pick($(this));
            }
        });

        showPicked($id.val() !== '');
    });
});
