<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/gestionnaire/views/GestionnaireHomeView.php';
require_once ROOT . '/gestionnaire/views/PendingInstitutionsView.php';

// Gestionnaire = the ministry (the client). Consults everything, verifies new institutions,
// archives projects (national table and archiving: ConsultationController). Never edits project content.
class GestionnaireController extends Controller
{
    // ?page=gestionnaire without an action goes to the dashboard
    public function index()
    {
        $this->redirect('gestionnaire', 'dashboard');
    }

    // Home page: shortcuts to the national table, the dashboard (StatisticsController) and pending institutions.
    public function dashboard()
    {
        $this->requireRole('gestionnaire');
        $institutions = new Institution();
        $view = new GestionnaireHomeView();
        $view->render(array(
            'title'        => 'Ministry dashboard',
            'userName'     => Auth::user()['name'],
            'pendingCount' => count($institutions->findPendingWithContact()),
        ));
    }

    // Institutions that registered themselves and wait for verification.
    public function institutions()
    {
        $this->requireRole('gestionnaire');
        $institutions = new Institution();
        $view = new PendingInstitutionsView();
        $view->render(array(
            'title'   => 'Pending institutions',
            'pending' => $institutions->findPendingWithContact(),
        ));
    }

    // POST: verify or reject a pending institution (and its contact account, in the same transaction).
    // URL: index.php?page=gestionnaire&action=decideInstitution&id=<institution id>, field "decision" = verify | reject.
    public function decideInstitution()
    {
        $this->requireRole('gestionnaire');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('gestionnaire', 'institutions');
        }
        $decisions = array('verify' => 'verified', 'reject' => 'rejected');
        $decision = $this->request->post('decision', '');
        $institutionId = $this->request->get('id', '');
        if (!isset($decisions[$decision]) || !ctype_digit($institutionId)) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('gestionnaire', 'institutions');
        }

        $institutions = new Institution();
        if (!$institutions->decideVerification((int) $institutionId, $decisions[$decision], Auth::id())) {
            $this->flash('error', 'This institution does not exist or has already been decided.');
            $this->redirect('gestionnaire', 'institutions');
        }

        $audit = new AuditLog();
        $audit->record(Auth::id(), $decision . '_institution', 'institutions', (int) $institutionId,
            array('verification_status' => 'pending'), array('verification_status' => $decisions[$decision]));

        $this->flash('success', $decision === 'verify'
            ? 'Institution verified. Its account can now log in and researchers can register with it.'
            : 'Institution rejected.');
        $this->redirect('gestionnaire', 'institutions');
    }
}
