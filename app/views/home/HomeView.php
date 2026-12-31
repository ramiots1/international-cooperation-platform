<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

// Landing page. Dynamic parts (site_contents, edited by the admin): the introduction and the 4 slides.
// Sections, in the order of the approved mockup: hero, carousel, lifecycle, about, platform, call to action.
class HomeView extends View
{
    // The 8 statuses as shown in the lifecycle row: the main path, then the two other final statuses.
    private static $mainPath = array('intention', 'draft', 'preparation', 'submitted', 'evaluation', 'accepted');

    public function render(array $data)
    {
        $this->header($data['title'], array('landing'));
        $workspace = $this->workspaceUrl();
        ?>
        <section class="hero container">
            <p class="hero-eyebrow">International cooperation and research · Algerian institutions</p>
            <h1>Connecting Research. Empowering Cooperation. Tracking Impact.</h1>
            <p class="hero-lead">A national platform dedicated to monitoring international cooperation and research projects across Algerian higher education institutions.</p>
            <div class="hero-actions">
                <a class="btn btn-large" href="<?= $this->e($workspace) ?>">Access Your Workspace</a>
                <a class="link-more" href="#about">Explore the Platform</a>
            </div>
            <p class="hero-note">ARCO never submits a project: projects are submitted to the funders, then declared here.</p>
        </section>

        <section class="container carousel-section">
            <div class="carousel" role="region" aria-label="Platform highlights">
                <?php foreach ($data['slides'] as $i => $slide) { ?>
                    <div class="slide slide-<?= $i + 1 ?>">
                        <div class="slide-text">
                            <p class="slide-step"><?= sprintf('%02d', $i + 1) ?></p>
                            <h2><?= $this->e($slide['title']) ?></h2>
                            <p><?= $this->e($slide['body']) ?></p>
                        </div>
                        <img class="slide-image" src="<?= $this->e($slide['image_path']) ?>" alt="">
                    </div>
                <?php } ?>
                <div class="carousel-bars" aria-hidden="true">
                    <?php foreach ($data['slides'] as $i => $slide) { ?>
                        <span class="bar bar-<?= $i + 1 ?>"><i></i></span>
                    <?php } ?>
                </div>
            </div>
        </section>

        <section class="band band-grey" id="lifecycle">
            <div class="container">
                <h2 class="band-title">From an Idea to a Documented Outcome</h2>
                <p class="band-lead">These stages are not a fixed path: a project holder can also declare a project directly as already submitted.</p>
                <div class="lifecycle-chips">
                    <?php foreach (self::$mainPath as $n => $status) { ?>
                        <?php if ($n > 0) { ?><span class="arrow" aria-hidden="true">→</span><?php } ?>
                        <?php StatusBadge::render($status); ?>
                    <?php } ?>
                    <?php StatusBadge::render('refused'); ?>
                    <span class="lifecycle-gap"><?php StatusBadge::render('abandoned'); ?></span>
                </div>
                <ol class="steps">
                    <li><h3>Intention</h3><p>Record an early project idea and indicate where assistance may be needed.</p></li>
                    <li><h3>Draft</h3><p>Start developing the project and progressively complete its information.</p></li>
                    <li><h3>Preparation</h3><p>Finalize project information before external submission.</p></li>
                    <li><h3>Submitted and evaluated</h3><p>Record the external submission and follow its evaluation.</p></li>
                    <li><h3>Outcome</h3><p>Record acceptance, rejection or the reasons why the project did not progress.</p></li>
                </ol>
                <p class="band-note">The outcome is decided by the funder. ARCO only records the result that was communicated.</p>
            </div>
        </section>

        <section class="band" id="about">
            <div class="container">
                <h2 class="band-title"><?= $this->e($data['intro']['title']) ?></h2>
                <p class="band-lead"><?= $this->e($data['intro']['body']) ?></p>
                <ul class="grid-3">
                    <li class="soft-card"><h3>Centralized Project Information</h3><p>One shared record for ideas, drafts, submissions and outcomes.</p></li>
                    <li class="soft-card"><h3>Institutional and National Visibility</h3><p>Institutions follow their own activity while national insight emerges from the same data.</p></li>
                    <li class="soft-card"><h3>Data-Driven Decision Support</h3><p>Understand why projects progress, stall or fail, and where support is needed.</p></li>
                </ul>
            </div>
        </section>

        <section class="band band-grey" id="platform">
            <div class="container">
                <h2 class="band-title">Everything Connected in One Platform</h2>
                <ul class="grid-4">
                    <li><h3>Project Tracking</h3><p>Record intentions, drafts, submissions and project outcomes.</p></li>
                    <li><h3>Institutional Supervision</h3><p>Monitor projects and progress within each institution.</p></li>
                    <li><h3>National Insights</h3><p>Explore activity and outcomes across institutions and regions.</p></li>
                    <li id="cooperation"><h3>International Partnerships</h3><p>Explore partner organizations and international cooperation.</p></li>
                </ul>
            </div>
        </section>

        <section class="band cta">
            <div class="container">
                <h2 class="band-title">Turn Research Intentions into Measurable Progress.</h2>
                <p class="band-lead">Join a connected national ecosystem for international research and cooperation.</p>
                <div class="hero-actions">
                    <a class="btn btn-large" href="<?= $this->e($workspace) ?>">Access the Platform</a>
                    <?php if (!Auth::check()) { ?>
                        <a class="link-more" href="index.php?page=auth&amp;action=register">Create an account</a>
                    <?php } ?>
                </div>
                <p class="hero-note">Use your institutional email address: Gmail, Yahoo, Outlook and other public mailboxes are not accepted.</p>
            </div>
        </section>
        <?php
        $this->footer();
    }

    // Logged-in users go to their own area; guests go to the login page.
    private function workspaceUrl()
    {
        if (Auth::check()) {
            $home = Auth::homeFor(Auth::user()['role']);
            return 'index.php?page=' . $home[0] . '&action=' . $home[1];
        }
        return 'index.php?page=auth&action=login';
    }
}
