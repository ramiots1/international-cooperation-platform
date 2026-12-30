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
        $this->header($data['title'], array('dashboard', 'tables', 'forms'));
        ?>
        <div class="page-head">
            <h1>Partners</h1>
        </div>
        <p class="muted">Organisations that work with Algerian institutions. Each partner exists once:
           the same name written differently in the same country is recognised.</p>

        <form method="get" action="index.php" class="inline-form panel">
            <input type="hidden" name="page" value="partner">
            <div class="form-row">
                <label for="q">Name</label>
                <input type="text" id="q" name="q" maxlength="100" value="<?php echo $this->e($filters['q']); ?>">
            </div>
            <div class="form-row">
                <label for="country_id">Country</label>
                <select id="country_id" name="country_id">
                    <option value="">All</option>
                    <?php foreach ($data['countries'] as $country) { ?>
                        <option value="<?php echo $this->e($country['id']); ?>" <?php echo $filters['country_id'] === (int) $country['id'] ? 'selected' : ''; ?>><?php echo $this->e($country['name_en']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="continent">Continent</label>
                <select id="continent" name="continent">
                    <option value="">All</option>
                    <?php foreach ($data['continents'] as $continent) { ?>
                        <option value="<?php echo $this->e($continent); ?>" <?php echo $filters['continent'] === $continent ? 'selected' : ''; ?>><?php echo $this->e($continent); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="partner_type">Type</label>
                <select id="partner_type" name="partner_type">
                    <option value="">All</option>
                    <?php foreach ($data['types'] as $value => $label) { ?>
                        <option value="<?php echo $this->e($value); ?>" <?php echo $filters['partner_type'] === $value ? 'selected' : ''; ?>><?php echo $this->e($label); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="programme_id">Programme</label>
                <select id="programme_id" name="programme_id">
                    <option value="">All</option>
                    <?php foreach ($data['programmes'] as $programme) { ?>
                        <option value="<?php echo $this->e($programme['id']); ?>" <?php echo $filters['programme_id'] === (int) $programme['id'] ? 'selected' : ''; ?>><?php echo $this->e($programme['acronym']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="institution_id">Algerian institution</label>
                <select id="institution_id" name="institution_id">
                    <option value="">All</option>
                    <?php foreach ($data['institutions'] as $institution) { ?>
                        <option value="<?php echo $this->e($institution['id']); ?>" <?php echo $filters['institution_id'] === (int) $institution['id'] ? 'selected' : ''; ?>><?php echo $this->e($institution['acronym']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="year_from">Year from</label>
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?php echo $this->e($filters['year_from']); ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?php echo $this->e($filters['year_to']); ?>">
            </div>
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a class="btn btn-outline" href="index.php?page=partner">Reset</a>
        </form>

        <?php if (empty($data['partners'])) { ?>
            <p class="panel">No partner matches these filters.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Partner</th><th>Country</th><th>City</th><th>Type</th><th>Projects</th><th>Submitted</th><th>Accepted</th><th>Institutions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['partners'] as $partner) { ?>
                        <tr>
                            <td><a href="index.php?page=partner&amp;action=show&amp;id=<?php echo $this->e($partner['id']); ?>"><?php echo $this->e($partner['name']); ?></a></td>
                            <td><?php echo $this->e($partner['country']); ?></td>
                            <td><?php echo $this->e($partner['city'] === null ? '-' : $partner['city']); ?></td>
                            <td><?php echo $this->e($data['types'][$partner['partner_type']]); ?></td>
                            <td><?php echo (int) $partner['projects_total']; ?></td>
                            <td><?php echo (int) $partner['projects_submitted']; ?></td>
                            <td><?php echo (int) $partner['projects_accepted']; ?></td>
                            <td><?php echo (int) $partner['institutions_total']; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="muted"><?php echo count($data['partners']); ?> partner(s). "Submitted" counts the projects declared submitted or later.</p>
        <?php } ?>
        <?php
        $this->footer();
    }
}
