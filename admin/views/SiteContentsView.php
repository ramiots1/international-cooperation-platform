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
        $this->header($data['title'], array('dashboard', 'forms'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($data['title']); ?></h1>
            <a class="btn btn-outline" href="index.php?page=home" target="_blank" rel="noopener">See the public site</a>
        </div>
        <p class="muted">Texts and the 4 carousel images of the landing page. Images: JPG, PNG or WEBP, 2 MB at most (about 1600 × 900 pixels looks best).</p>

        <div class="content-grid">
        <?php foreach ($data['blocks'] as $block) { ?>
            <form method="post" enctype="multipart/form-data" class="panel content-block"
                  action="index.php?page=content&amp;action=save&amp;id=<?php echo $this->e($block['id']); ?>">
                <?php echo Csrf::field(); ?>
                <h2><?php echo $this->e($block['content_key']); ?></h2>
                <?php if (SiteContent::isSlide($block)) { ?>
                    <img class="content-preview" src="<?php echo $this->e($block['image_path']); ?>" alt="Current image of <?php echo $this->e($block['content_key']); ?>">
                <?php } ?>
                <div class="form-row">
                    <label for="title-<?php echo $this->e($block['id']); ?>">Title *</label>
                    <input type="text" id="title-<?php echo $this->e($block['id']); ?>" name="title" maxlength="190" required
                           value="<?php echo $this->e($block['title']); ?>">
                </div>
                <div class="form-row">
                    <label for="body-<?php echo $this->e($block['id']); ?>">Text</label>
                    <textarea id="body-<?php echo $this->e($block['id']); ?>" name="body" rows="4" maxlength="2000"><?php echo $this->e($block['body']); ?></textarea>
                </div>
                <?php if (SiteContent::isSlide($block)) { ?>
                    <div class="form-row">
                        <label for="image-<?php echo $this->e($block['id']); ?>">Replace the image</label>
                        <input type="file" id="image-<?php echo $this->e($block['id']); ?>" name="image" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                <?php } ?>
                <p class="muted small">Last change: <?php echo $this->e(formatDateTime($block['updated_at'])); ?><?php echo $block['editor'] !== null ? ' by ' . $this->e($block['editor']) : ''; ?></p>
                <div class="actions"><button type="submit" class="btn">Save</button></div>
            </form>
        <?php } ?>
        </div>
        <?php
        $this->footer();
    }
}
