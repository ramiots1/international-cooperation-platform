<?php
require_once ROOT . '/core/View.php';

class HomeView extends View
{
    public function render(array $data)
    {
        $this->header($data['title'], array('landing'));
        $workspace = $this->workspaceUrl();
        ?>
        <section class="hero">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <h1>Connecting Research. Empowering Cooperation. <em>Tracking Impact.</em></h1>
                    <p>A national platform dedicated to monitoring international cooperation and research projects across Algerian higher education institutions.</p>
                    <div class="hero-actions">
                        <a class="btn btn-gold" href="#about">Explore the Platform</a>
                        <a class="btn btn-outline" href="<?php echo $this->e($workspace); ?>">Access Your Workspace</a>
                    </div>
                </div>
                <div class="hero-media">
                    <div class="carousel" role="region" aria-label="Platform highlights">
                        <?php foreach ($data['slides'] as $slide) { ?>
                        <figure class="slide">
                            <img src="<?php echo $this->e($slide['image_path']); ?>" alt="">
                            <figcaption>
                                <strong><?php echo $this->e($slide['title']); ?></strong>
                                <span><?php echo $this->e($slide['body']); ?></span>
                            </figcaption>
                        </figure>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="about">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">About TDW</span>
                    <h2><?php echo $this->e($data['intro']['title']); ?></h2>
                    <p><?php echo $this->e($data['intro']['body']); ?></p>
                </div>
                <ul class="highlights">
                    <li class="highlight"><span class="num">01</span><h3>Centralized Project Information</h3><p>One shared record for ideas, drafts, submissions and outcomes.</p></li>
                    <li class="highlight"><span class="num">02</span><h3>Institutional and National Visibility</h3><p>Institutions follow their own activity while national insight emerges from the same data.</p></li>
                    <li class="highlight"><span class="num">03</span><h3>Data-Driven Decision Support</h3><p>Understand why projects progress, stall or fail, and where support is needed.</p></li>
                </ul>
            </div>
        </section>

        <section class="section lifecycle" id="lifecycle">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">Project lifecycle</span>
                    <h2>From an Idea to a Documented Outcome</h2>
                </div>
                <ol class="steps">
                    <li class="step"><span class="step-dot">1</span><h3>Intention</h3><p>Record an early project idea and indicate where assistance may be needed.</p></li>
                    <li class="step"><span class="step-dot">2</span><h3>Draft</h3><p>Start developing the project and progressively complete its information.</p></li>
                    <li class="step"><span class="step-dot">3</span><h3>Preparation</h3><p>Finalize project information before external submission.</p></li>
                    <li class="step"><span class="step-dot">4</span><h3>Submitted and Evaluated</h3><p>Record external submission and follow its evaluation.</p></li>
                    <li class="step"><span class="step-dot">5</span><h3>Outcome</h3><p>Record acceptance, rejection or reasons why the project did not progress.</p></li>
                </ol>
                <div class="notes">
                    <div class="note">
                        <h3>Not a mandatory sequence</h3>
                        <p>These stages are not a fixed path. A project holder can declare a project directly as already submitted.</p>
                    </div>
                    <div class="note">
                        <h3>TDW does not submit projects</h3>
                        <p>TDW records and tracks external submissions. It never submits a project to a funder.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="platform">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">The platform</span>
                    <h2>Everything Connected in One Platform</h2>
                </div>
                <ul class="cards">
                    <li class="card"><span class="card-icon"></span><h3>Project Tracking</h3><p>Record intentions, drafts, submissions and project outcomes.</p></li>
                    <li class="card"><span class="card-icon"></span><h3>Institutional Supervision</h3><p>Monitor projects and progress within each institution.</p></li>
                    <li class="card"><span class="card-icon"></span><h3>National Insights</h3><p>Explore activity and outcomes across institutions and regions.</p></li>
                    <li class="card" id="cooperation"><span class="card-icon"></span><h3>International Partnerships</h3><p>Explore partner organizations and international cooperation.</p></li>
                </ul>
            </div>
        </section>

        <section class="cta">
            <div class="container">
                <h2>Turn Research Intentions into Measurable Progress.</h2>
                <p>Join a connected national ecosystem for international research and cooperation.</p>
                <a class="btn btn-gold" href="<?php echo $this->e($workspace); ?>">Access the Platform</a>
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
