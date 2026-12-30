<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

// World map page. PHP prints only the frame (filters, continent buttons, empty map and side panel);
// public/js/map.js draws the map with Leaflet and fills it from the JSON actions of MapController.
class MapView extends View
{
    protected $layout = 'WorkspaceLayout';

    // Continent buttons: value = the code used by map.js to zoom (fixed bounds there).
    private static $continents = array(
        'World'         => 'World',
        'Europe'        => 'Europe',
        'Africa'        => 'Africa',
        'Asia'          => 'Asia',
        'North America' => 'North America',
        'South America' => 'South America',
        'Oceania'       => 'Oceania',
    );

    public function render(array $data)
    {
        $f = $data['filters'];
        $o = $data['options'];
        $this->header($data['title'], array('vendor/leaflet', 'dashboard', 'forms', 'tables'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($data['title']); ?></h1>
        </div>
        <p class="muted">One circle per country with partners, sized by the number of shared projects. Click a country to see its partners, the Algerian institutions involved and the shared projects.</p>

        <form method="get" action="index.php" id="map-filters" class="panel filter-grid">
            <input type="hidden" name="page" value="map">
            <?php $this->select('programme_id', 'Programme', $o['programmes'], 'acronym', $f['programme_id']); ?>
            <?php $this->select('institution_id', 'Algerian institution', $o['institutions'], 'acronym', $f['institution_id']); ?>
            <div class="form-row">
                <label for="result">Projects</label>
                <select id="result" name="result">
                    <?php foreach ($o['results'] as $value => $label) { ?>
                        <option value="<?php echo $this->e($value); ?>" <?php echo $f['result'] === $value ? 'selected' : ''; ?>><?php echo $this->e($label); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="year_from">Year from</label>
                <input type="number" id="year_from" name="year_from" min="2000" max="2100" value="<?php echo $this->e($f['year_from']); ?>">
            </div>
            <div class="form-row">
                <label for="year_to">Year to</label>
                <input type="number" id="year_to" name="year_to" min="2000" max="2100" value="<?php echo $this->e($f['year_to']); ?>">
            </div>
            <div class="actions filter-wide">
                <button type="submit" class="btn btn-secondary">Apply</button>
                <a class="btn btn-outline" href="index.php?page=map">Reset</a>
            </div>
        </form>

        <div class="continent-bar" role="group" aria-label="Zoom to a continent">
            <?php foreach (self::$continents as $code => $label) { ?>
                <button type="button" class="btn btn-small btn-outline" data-continent="<?php echo $this->e($code); ?>"><?php echo $this->e($label); ?></button>
            <?php } ?>
        </div>

        <div class="map-layout">
            <div id="map" class="map" aria-label="World map of partners"></div>
            <aside id="map-panel" class="panel map-panel">
                <p class="muted" id="map-hint">Choose a continent, then click a country.</p>
                <div id="map-detail" hidden>
                    <h2 id="map-country"></h2>
                    <h3>Partners</h3>
                    <ul id="map-partners" class="map-list"></ul>
                    <h3>Algerian institutions</h3>
                    <ul id="map-institutions" class="map-list"></ul>
                    <h3>Shared projects</h3>
                    <ul id="map-projects" class="map-list"></ul>
                    <p class="muted" id="map-no-projects" hidden>No shared project you can open.</p>
                </div>
            </aside>
        </div>
        <noscript><p class="muted">The map needs JavaScript. The partner directory lists the same partners.</p></noscript>
        <p class="muted map-note">Map tiles: &copy; OpenStreetMap contributors (an internet connection is needed for the background map; the circles and the panel work without it).</p>
        <?php
        $this->footer(array('vendor/leaflet', 'map'));
    }

    private function select($name, $label, array $rows, $column, $selected)
    {
        ?>
        <div class="form-row">
            <label for="<?php echo $this->e($name); ?>"><?php echo $this->e($label); ?></label>
            <select id="<?php echo $this->e($name); ?>" name="<?php echo $this->e($name); ?>">
                <option value="">All</option>
                <?php foreach ($rows as $row) { ?>
                    <option value="<?php echo $this->e($row['id']); ?>" <?php echo $selected === (int) $row['id'] ? 'selected' : ''; ?>><?php echo $this->e($row[$column]); ?></option>
                <?php } ?>
            </select>
        </div>
        <?php
    }
}
