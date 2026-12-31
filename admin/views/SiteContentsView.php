<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';
require_once ROOT . '/app/models/SiteContent.php';

// One form per block of the public site. Slides also have an image field (replace the carousel image).
class SiteContentsView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard'));
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Administration</p>
                <h1><?= $this->e($data['title']) ?></h1>
                <p class="page-lead">Texts and the 4 carousel images of the landing page. Images: JPG, PNG or WEBP, 2 MB at most (about 1600 × 900 pixels looks best).</p>
            </div>
            <div class="actions">
                <a class="btn btn-outline" href="index.php?page=home" target="_blank" rel="noopener">See the public site</a>
            </div>
        </div>

        <div class="content-grid">
        <?php foreach ($data['blocks'] as $block) { ?>
            <form method="post" enctype="multipart/form-data" class="panel content-block"
                  action="index.php?page=content&amp;action=save&amp;id=<?= $this->e($block['id']) ?>">
                <?= Csrf::field() ?>
                <h2><?= $this->e($block['content_key']) ?></h2>
                <?php if (SiteContent::isSlide($block)) { ?>
                    <img class="content-preview" src="<?= $this->e(asset($block['image_path'])) ?>" alt="Current image of <?= $this->e($block['content_key']) ?>">
                <?php } ?>
                <div class="form-row">
                    <label for="title-<?= $this->e($block['id']) ?>">Title *</label>
                    <input type="text" id="title-<?= $this->e($block['id']) ?>" name="title" maxlength="190" required
                           value="<?= $this->e($block['title']) ?>">
                </div>
                <div class="form-row">
                    <label for="body-<?= $this->e($block['id']) ?>">Text</label>
                    <textarea id="body-<?= $this->e($block['id']) ?>" name="body" rows="4" maxlength="2000"><?= $this->e($block['body']) ?></textarea>
                </div>
                <?php if (SiteContent::isSlide($block)) { ?>
                    <div class="form-row">
                        <label for="image-<?= $this->e($block['id']) ?>">Replace the image</label>
                        <input type="file" id="image-<?= $this->e($block['id']) ?>" name="image" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                <?php } ?>
                <p class="muted small">Last change: <?= $this->e(formatDateTime($block['updated_at'])) ?><?= $block['editor'] !== null ? ' by ' . $this->e($block['editor']) : '' ?></p>
                <div class="actions"><button type="submit" class="btn">Save</button></div>
            </form>
        <?php } ?>
        </div>
        <?php
        $this->footer();
    }
}
