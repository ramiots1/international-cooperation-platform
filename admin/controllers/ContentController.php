<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/SiteContent.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/admin/views/SiteContentsView.php';

// Administrator only: texts of the public site and the 4 carousel images (site_contents table).
//   index -> one form per block;  save -> POST (multipart) of one block, with an optional new image.
class ContentController extends Controller
{
    public function index()
    {
        $this->requireRole('admin');
        $contents = new SiteContent();
        $view = new SiteContentsView();
        $view->render(array(
            'title'  => 'Site contents',
            'blocks' => $contents->allForAdmin(),
        ));
    }

    public function save()
    {
        $this->requireRole('admin');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired (or the image was too large). Please try again.');
            $this->redirect('content', 'index');
        }
        $contents = new SiteContent();
        $id = $this->request->get('id', '');
        $block = ctype_digit($id) ? $contents->find((int) $id) : null;
        if ($block === null) {
            $this->flash('error', 'This block does not exist.');
            $this->redirect('content', 'index');
        }

        $title = trim($this->request->post('title', ''));
        $body = trim($this->request->post('body', ''));
        if ($title === '' || mb_strlen($title) > 190 || mb_strlen($body) > 2000) {
            $this->flash('error', 'The title is required (190 characters at most) and the text is limited to 2000 characters.');
            $this->redirect('content', 'index');
        }
        $data = array('title' => $title, 'body' => $body === '' ? null : $body, 'updated_by' => Auth::id());

        // A new carousel image (slides only). The file is checked before anything is saved.
        $file = $this->request->file('image');
        $newImage = null;
        if (SiteContent::isSlide($block) && $file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $check = SiteContent::checkImage($file);
            if (!empty($check['errors'])) {
                $this->flash('error', $check['errors'][0]);
                $this->redirect('content', 'index');
            }
            $newImage = SiteContent::storeImage($file, $check['extension']);
            if ($newImage === null) {
                $this->flash('error', 'The image could not be saved.');
                $this->redirect('content', 'index');
            }
            $data['image_path'] = $newImage;
        }

        $contents->update($block['id'], $data);
        if ($newImage !== null) {
            SiteContent::removeUploadedImage($block['image_path']); // the old one, if it was uploaded here
        }
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'update_site_content', 'site_contents', $block['id'],
            array_intersect_key($block, $data), $data);
        $this->flash('success', 'The block "' . $block['content_key'] . '" was saved. It is visible on the public site at once.');
        $this->redirect('content', 'index');
    }
}
