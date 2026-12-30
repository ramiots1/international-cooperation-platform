// Project forms: conditional budget field, calls filtered by programme,
// holder fields (institution accounts) and result fields (direct declaration).
// The server applies the same rules again: this script is only for comfort.
$(function () {
    var $type = $('#project_type_id');
    var $budgetRow = $('#budget-row');
    var $budgetNote = $budgetRow.find('.budget-note');
    var $budgetHidden = $('#budget-hidden-note');

    // budget_rule comes from the data-budget-rule attribute of each <option>
    function applyBudgetRule() {
        var rule = $type.find('option:selected').data('budgetRule') || 'optional';

        if (rule === 'none') {
            $budgetRow.hide().find('input, select').prop('disabled', true);
            $budgetHidden.show();
            return;
        }
        $budgetRow.show().find('input, select').prop('disabled', false);
        $budgetHidden.hide();
        if (rule === 'required') {
            $budgetNote.text('(required to declare a submission)');
        } else {
            $budgetNote.text('(optional)');
        }
    }

    var $programme = $('#programme_id');
    var $call = $('#call_id');

    // Only the calls of the chosen programme can be selected.
    function filterCalls() {
        var programmeId = $programme.val();
        $call.find('option').each(function () {
            var callProgramme = String($(this).data('programme'));
            var allowed = !$(this).val() || !programmeId || callProgramme === programmeId;
            $(this).prop('disabled', !allowed).prop('hidden', !allowed);
        });
        if ($call.find('option:selected').prop('disabled')) {
            $call.val('');
        }
    }

    // Choosing a call fills the programme when it is still empty.
    $call.on('change', function () {
        var callProgramme = $call.find('option:selected').data('programme');
        if (callProgramme && !$programme.val()) {
            $programme.val(String(callProgramme));
        }
    });

    // Institution form: the name/email fields are needed only when no researcher is chosen in the list.
    var $holder = $('#holder_id');
    function toggleHolderFields() {
        $('.holder-free').toggle($holder.val() === '');
    }

    // Direct declaration: decision date and evaluators' comment for a result, reasons for a refusal.
    var $final = $('#final_status');
    function toggleResultFields() {
        var status = $final.val();
        $('.result-only').toggle(status === 'accepted' || status === 'refused');
        $('.refusal-only').toggle(status === 'refused');
    }

    $type.on('change', applyBudgetRule);
    $programme.on('change', filterCalls);
    applyBudgetRule();
    filterCalls();
    if ($holder.length) {
        $holder.on('change', toggleHolderFields);
        toggleHolderFields();
    }
    if ($final.length) {
        $final.on('change', toggleResultFields);
        toggleResultFields();
    }
});
