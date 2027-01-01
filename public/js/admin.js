// Administration screens: reference data managed with jQuery Ajax (no page reload).
// The table and the form are built from the JSON sent by ReferenceController::list().
// The form opens in a Bootstrap modal; every answer of the server is shown as a toast (showToast() in app.js).
$(function () {
    var $app = $('#reference-app');

    // --- user form: the institution only applies to institution accounts
    var $role = $('#role');
    if ($role.length) {
        var toggleInstitution = function () {
            $('#institution-row').toggle($role.val() === 'institution');
        };
        $role.on('change', toggleInstitution);
        toggleInstitution();
    }

    if ($app.length === 0) {
        return;
    }

    var entity = $app.data('entity');
    var csrf = $app.data('csrf');
    var base = 'index.php?page=admin&action=';
    var schema = null;
    var $form = $('#ref-form');
    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('ref-modal'));

    // Answer of the server (success or error), as a toast. showToast() inserts the text with .text(): never as HTML.
    function showMessage(text, success) {
        showToast(text, !success);
    }

    function load() {
        $.getJSON(base + 'list&entity=' + encodeURIComponent(entity))
            .done(function (res) {
                if (!res.success) {
                    showMessage(res.message, false);
                    return;
                }
                schema = res.data;
                renderTable();
            })
            .fail(function () { showMessage('The data could not be loaded.', false); });
    }

    function renderTable() {
        var $table = $('#ref-table').empty();
        var $head = $('<tr>');
        $.each(schema.fields, function (i, field) { $head.append($('<th>').text(field.label)); });
        $head.append($('<th>').text('Status'), $('<th class="col-end">').text('Actions'));
        $table.append($('<thead>').append($head));

        var $body = $('<tbody>');
        if (schema.rows.length === 0) {
            $body.append($('<tr>').append($('<td>').attr('colspan', schema.fields.length + 2).text('No records yet.')));
        }
        $.each(schema.rows, function (i, row) {
            var $tr = $('<tr>');
            if (!row.is_active) { $tr.addClass('inactive-row'); }
            $.each(schema.fields, function (j, field) { $tr.append($('<td>').text(row.display[field.name])); });
            $tr.append($('<td>').append($('<span class="state-chip">').toggleClass('state-off', !row.is_active)
                .text(row.is_active ? 'Active' : 'Inactive')));

            var $actions = $('<td class="col-end">');
            $actions.append($('<button type="button" class="btn btn-small btn-outline">').text('Edit')
                .on('click', function () { openForm(row); }));
            $actions.append(' ');
            $actions.append($('<button type="button" class="btn btn-small btn-outline">').text(row.is_active ? 'Deactivate' : 'Reactivate')
                .on('click', function () { toggle(row); }));
            $actions.append(' ');
            $actions.append($('<button type="button" class="btn btn-small btn-danger">').text('Delete')
                .on('click', function () { remove(row); }));
            $tr.append($actions);
            $body.append($tr);
        });
        $table.append($body);
    }

    // Opens the inline form (row = null: new record).
    function openForm(row) {
        $('#ref-form-title').text(row ? 'Edit record' : 'New record');
        var $fields = $('#ref-fields').empty();
        $form.data('id', row ? row.id : '');

        $.each(schema.fields, function (i, field) {
            var current = row ? row.values[field.name] : '';
            current = current === null ? '' : String(current);
            var $input;

            if (field.type === 'select') {
                $input = $('<select>').attr({ id: 'f_' + field.name, name: field.name });
                $input.append($('<option>').val('').text('-- Select --'));
                $.each(field.options, function (j, option) {
                    // inactive options are hidden, except the one the record already uses
                    if (option.active || option.value === current) {
                        $input.append($('<option>').val(option.value).text(option.label + (option.active ? '' : ' (inactive)')));
                    }
                });
            } else {
                var type = field.type === 'date' ? 'date' : 'text';
                $input = $('<input>').attr({ type: type, id: 'f_' + field.name, name: field.name });
                if (field.max && field.type === 'text') { $input.attr('maxlength', field.max); }
            }
            $input.val(current);

            var $row = $('<div class="form-row">').attr('data-field', field.name);
            $row.append($('<label>').attr('for', 'f_' + field.name).text(field.label + (field.required ? ' *' : '')));
            $row.append($input).append($('<span class="field-error">'));
            $fields.append($row);
        });
        clearErrors();
        modal.show();
    }

    // Once the modal is open, the cursor goes to the first field.
    $('#ref-modal').on('shown.bs.modal', function () {
        $('#ref-fields').find('input, select').first().trigger('focus');
    });

    function clearErrors() {
        $form.find('.field-error').text('');
        $form.find('.form-row').removeClass('has-error');
    }

    function toggle(row) {
        $.post(base + 'toggleActive', { entity: entity, id: row.id, csrf_token: csrf })
            .done(function (res) { showMessage(res.message, res.success); if (res.success) { load(); } })
            .fail(function () { showMessage('The request failed. Please reload the page.', false); });
    }

    // Real deletion: the server refuses it when the record is used (then it can only be deactivated).
    function remove(row) {
        askConfirmation('Delete this record for good? Only a record that nothing uses can be deleted. This cannot be undone.',
            'Delete', true, function () {
                $.post(base + 'deleteRow', { entity: entity, id: row.id, csrf_token: csrf })
                    .done(function (res) { showMessage(res.message, res.success); if (res.success) { load(); } })
                    .fail(function () { showMessage('The request failed. Please reload the page.', false); });
            });
    }

    $('#ref-add').on('click', function () { if (schema) { openForm(null); } });

    $form.on('submit', function (event) {
        event.preventDefault();
        clearErrors();
        var data = $form.serializeArray();
        data.push({ name: 'entity', value: entity }, { name: 'id', value: $form.data('id') }, { name: 'csrf_token', value: csrf });

        $.post(base + 'save', data)
            .done(function (res) {
                if (res.success) {
                    modal.hide();
                    showMessage(res.message, true);
                    load();
                    return;
                }
                // field errors are shown next to each field, without reloading the page
                $.each(res.errors || {}, function (name, text) {
                    var $row = $form.find('[data-field="' + name + '"]').addClass('has-error');
                    $row.find('.field-error').text(text);
                });
                showMessage(res.message, false);
            })
            .fail(function () { showMessage('The request failed. Please reload the page.', false); });
    });

    load();
});
