<?php
// Shows (and consumes) the one-shot message stored by Controller::flash().
class FlashMessage
{
    public static function render()
    {
        if (empty($_SESSION['flash'])) {
            return;
        }
        $type = $_SESSION['flash']['type'] === 'error' ? 'error' : 'success';
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        ?>
        <div class="flash flash-<?php echo $type; ?>" role="alert"><?php echo e($message); ?></div>
        <?php
    }
}
