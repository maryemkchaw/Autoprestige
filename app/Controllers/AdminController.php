<?php
class AdminController extends Controller
{
    public function dashboard(): void
    {
        $this->requireAdmin();

        $commandeModel = new CommandeModel();
        $this->render('admin/dashboard', [
            'title' => 'Tableau de bord',
            'stats' => [
                'voitures'   => (new VoitureModel())->countAll(),
                'clients'    => (new ClientModel())->countAll(),
                'commandes'  => $commandeModel->countAll(),
                'en_attente' => $commandeModel->countByStatus('en_attente'),
                'vendus' => $commandeModel->countVendus(),
                'ca' => $commandeModel->sumConfirme(),
            ],
            'commandesRecentes' => $commandeModel->findRecentWithClients(),
            'classement' => (new AvisModel())->findClassement(),
            'produits' => (new VoitureModel())->findStatsProduits(),
            'avisSite' => (new AvisModel())->findSiteStats(),
        ]);
    }
}
