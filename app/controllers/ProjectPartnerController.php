<?php
require_once ROOT . '/app/controllers/ProjectBaseController.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// Partners of a project, added or removed while its content can still be edited.
// URLs: index.php?page=project&action=addPartner | removePartner&id=<project id> (see Router).
class ProjectPartnerController extends ProjectBaseController
{
    // Links a partner (picked in the suggestions, or found / created from the typed name and country).
    // Partners are part of the content: only while the project can be edited.
    public function addPartner()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);
        $this->requireEditable($project);

        $partners = $this->form->readPartnerRows(1);
        if (empty($partners['rows'])) {
            $message = empty($partners['errors']) ? 'Enter the partner\'s name and country.' : implode(' ', $partners['errors']);
            $this->flash('error', $message);
            $this->redirect('project', 'show', array('id' => $project['id']));
        }
        $row = $partners['rows'][0];
        $partnerModel = new Partner();
        $links = new ProjectPartner();
        $linked = $links->link($project['id'], $partnerModel->idForRow($row, Auth::id()), $row['role'],
            $row['contact_name'], $row['contact_email']);
        $this->flash($linked ? 'success' : 'error', $linked ? 'Partner added to the project.' : 'This partner is already in the project.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Removes the link only; the partner stays in the directory.
    public function removePartner()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);
        $this->requireEditable($project);

        $linkId = $this->request->post('link_id', '');
        $links = new ProjectPartner();
        $removed = ctype_digit($linkId) && $links->unlink((int) $linkId, $project['id']);
        $this->flash($removed ? 'success' : 'error', $removed ? 'Partner removed from the project.' : 'This partner is not in the project.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Partners are part of the content: locked from the declared submission on.
    private function requireEditable(array $project)
    {
        if (!ProjectWorkflow::isEditable($project['status'])) {
            $this->flash('error', 'This project is locked: its partners can no longer be changed.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }
    }
}
