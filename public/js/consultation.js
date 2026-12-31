// National table: reloads the rows with Ajax (GET consult/rows) when a filter changes or a page is chosen,
// and keeps the filters in the address bar (history.replaceState), so the URL can be bookmarked.
// Every value is inserted with .text(): nothing coming from the database is read as HTML.
$(function () {
    var $form = $('#consult-filters');
    var $rows = $('#consult-rows');
    var $total = $('#consult-total');
    var $empty = $('#consult-empty');
    var $pager = $('#consult-pager');
    var timer = null;

    function cell(text) {
        return $('<td>').text(text);
    }

    // A cell with a main text and a grey line under it (same markup as ConsultationView).
    function twoLineCell($main, meta) {
        return $('<td>').append($main, $('<span class="cell-meta">').text(meta));
    }

    function render(data) {
        $rows.empty();
        $.each(data.rows, function (i, row) {
            var $tr = $('<tr>');
            $tr.append(twoLineCell($('<a class="cell-title">').attr('href', row.url).text(row.title),
                row.reference + ' · ' + row.type + ' · ' + row.holder).addClass('col-main'));
            $tr.append(cell(row.institution));
            $tr.append(twoLineCell($('<span>').text(row.programme), row.call));
            $tr.append(cell(row.year).addClass('muted'));
            // the status code is one of 8 fixed values; it becomes a CSS class, the label is text
            $tr.append($('<td class="nowrap">').append($('<span>').addClass('status-chip status-' + row.status).text(row.statusLabel)));
            $rows.append($tr);
        });
        $total.text(data.total + ' project(s)');
        $empty.prop('hidden', data.rows.length > 0);

        var pages = Math.max(1, Math.ceil(data.total / data.pageSize));
        $pager.empty();
        for (var p = 1; p <= pages; p++) {
            $('<a href="#">').text(p).attr('data-page', p).toggleClass('current', p === data.page).appendTo($pager);
        }
    }

    function load(page) {
        var query = $form.serialize();
        $.getJSON('index.php?' + query + '&action=rows&p=' + page)
            .done(function (answer) {
                if (answer.success) {
                    render(answer.data);
                    history.replaceState(null, '', 'index.php?' + query + (page > 1 ? '&p=' + page : ''));
                }
            });
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        load(1);
    });
    $form.on('change', 'select, input[type="checkbox"], input[type="number"]', function () {
        load(1);
    });
    $form.find('#q').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { load(1); }, 300); // wait until the user stops typing
    });
    $pager.on('click', 'a', function (event) {
        event.preventDefault();
        load(parseInt($(this).attr('data-page'), 10));
    });
});
