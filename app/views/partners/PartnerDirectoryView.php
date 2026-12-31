<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// Directory of partners with filters (GET form, so a filtered list can be bookmarked).
class PartnerDirectoryView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $filters = $data['filters'];
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">International cooperation</p>
                <h1>Partners</h1>
                <p class="page-lead">Organisations that work with Algerian institutions. Each partner exists once:
                   the same name written differently in the same country is recognised.</p>
            </div>
        </div>

        <form method="get" action="index.php" class="panel filter-grid">
            <input type="hidden" name="page" value="partner">
            <div class="form-row filter-wide">
                <label for="q">Name</label>
                <input type="text" id="q" name="q" maxlength="100" value="<?= $this->e($filters['q']) ?>">
            </div>
            <div class="form-row">
                <label for="country_id">Country</label>
                <select id="country_id" name="country_id">
                    <option value="">All</option>
                    <?php foreach ($data['countries'] as $country) { ?>
                        <option value="<?= $this->e($country['id']) ?>" <?= $filters['country_id'] === (int) $country['id'] ? 'selected' : '' ?>><?= $this->e($country['name_en']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="continent">Continent</label>
                <select id="continent" name="continent">
                    <option value="">All</option>
                    <?php foreach ($data['continents'] as $continent) { ?>
                        <option value="<?= $this->e($continent) ?>" <?= $filters['continent'] === $continent ? 'selected' : '' ?>><?= $this->e($continent) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="partner_type">Type</label>
                <select id="partner_type" name="partner_type">
                    <option value="">All</option>
                    <?php foreach ($data['types'] as $value => $label) { ?>
                        <option value="<?= $this->e($value) ?>" <?= $filters['partner_type'] === $value ? 'selected' : '' ?>><?= $this->e($label) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="programme_id">Programme</label>
                <select id="programme_id" name="programme_id">
                    <option value="">All</option>
                    <?php foreach ($data['programmes'] as $programme) { ?>
                        <option value="<?= $this->e($programme['id']) ?>" <?= $filters['programme_id'] === (int) $programme['id'] ? 'selected' : '' ?>><?= $this->e($programme['acronym']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="institution_id">Algerian institution</label>
                <select id="institution_id" name="institution_id">
                    <option value="">All</option>
                    <?php foreach ($data['institutions'] as $institution) { ?>
                        <option value="<?= $this->e($institution['id']) ?>" <?= $filters['institution_id'] === (int) $institution['id'] ? 'selected' : '' ?>><?= $this->e($institution['acronym']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="year_from">Year from</label>
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?= $this->e($filters['year_from']) ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?= $this->e($filters['year_to']) ?>">
            </div>
            <div class="actions filter-wide">
                <button type="submit" class="btn">Filter</button>
                <a class="btn btn-outline" href="index.php?page=partner">Reset</a>
            </div>
        </form>

        <?php if (empty($data['partners'])) { ?>
            <p class="panel">No partner matches these filters.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Partner</th><th scope="col">Type</th><th scope="col" class="col-num">Projects</th><th scope="col" class="col-num">Submitted</th><th scope="col" class="col-num">Accepted</th><th scope="col" class="col-num">Institutions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['partners'] as $partner) { ?>
                        <tr>
                            <td class="col-main">
                                <a class="cell-title" href="index.php?page=partner&amp;action=show&amp;id=<?= $this->e($partner['id']) ?>"><?= $this->e($partner['name']) ?></a>
                                <span class="cell-meta"><?= $this->e(($partner['city'] === null ? '' : $partner['city'] . ', ') . $partner['country']) ?></span>
                            </td>
                            <td><?= $this->e($data['types'][$partner['partner_type']]) ?></td>
                            <td class="col-num"><?= (int) $partner['projects_total'] ?></td>
                            <td class="col-num"><?= (int) $partner['projects_submitted'] ?></td>
                            <td class="col-num"><?= (int) $partner['projects_accepted'] ?></td>
                            <td class="col-num"><?= (int) $partner['institutions_total'] ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="form-help"><?= count($data['partners']) ?> partner(s). "Submitted" counts the projects declared submitted or later.</p>
        <?php } ?>
        <?php
        $this->footer();
    }
}
