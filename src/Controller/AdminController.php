<?php

namespace App\Controller;

use App\Entity\AppelTable;
use App\Entity\Cagnotte;
use App\Entity\Don;
use App\Entity\User;
use App\Repository\CagnotteRepository;
use App\Repository\DonRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('', name: 'app_admin')]
    public function index(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        DonRepository $donRepo,
        UserRepository $userRepo,
    ): Response {
        $cagnottes = $cagnotteRepo->findBy([], ['createdAt' => 'DESC']);
        $cagnotteActive = $cagnotteRepo->findOneBy(['estActive' => true]);
        $utilisateurs = $userRepo->findBy([], ['id' => 'ASC']);

        $activeTab = (string) $request->query->get('tab', 'pilotage');
        if (!in_array($activeTab, ['pilotage', 'dons', 'caisses', 'equipe', 'superadmin'], true)) {
            $activeTab = 'pilotage';
        }

        $dons = [];
        $totalEncaisse = 0.0;
        $totalPromesses = 0.0;
        $totalHelloAsso = 0.0;
        $caisses = [];
        $nbMessagesEnAttente = 0;

        if ($cagnotteActive) {
            $dons = $donRepo->findBy(['cagnotte' => $cagnotteActive], ['createdAt' => 'DESC']);

            foreach ($dons as $don) {
                if ($don->getStatut() === 'annule') {
                    continue;
                }

                if ($don->getStatut() === 'encaisse') {
                    $totalEncaisse += $don->getMontant();
                    if ($don->getType() === 'helloasso') {
                        $totalHelloAsso += $don->getMontant();
                    }
                } else {
                    $totalPromesses += $don->getMontant();
                }

                if ($don->getMessage() && !$don->isMessageValide()) {
                    $nbMessagesEnAttente++;
                }

                if ($don->getCollecteur() && $don->getStatut() === 'encaisse') {
                    $cid = $don->getCollecteur()->getId();
                    if (!isset($caisses[$cid])) {
                        $caisses[$cid] = [
                            'nom' => $don->getCollecteur()->getNom(),
                            'username' => $don->getCollecteur()->getUsername(),
                            'especes' => 0.0,
                            'cb' => 0.0,
                            'cheque' => 0.0,
                            'total' => 0.0,
                            'nb' => 0,
                        ];
                    }
                    if ($don->getType() === 'especes') {
                        $caisses[$cid]['especes'] += $don->getMontant();
                    } elseif ($don->getType() === 'cb') {
                        $caisses[$cid]['cb'] += $don->getMontant();
                    } elseif ($don->getType() === 'cheque') {
                        $caisses[$cid]['cheque'] += $don->getMontant();
                    }
                    $caisses[$cid]['total'] += $don->getMontant();
                    $caisses[$cid]['nb']++;
                }
            }
        }

        return $this->render('admin/index.html.twig', [
            'activeTab' => $activeTab,
            'cagnottes' => $cagnottes,
            'cagnotteActive' => $cagnotteActive,
            'dons' => $dons,
            'utilisateurs' => $utilisateurs,
            'totalEncaisse' => $totalEncaisse,
            'totalPromesses' => $totalPromesses,
            'totalHelloAsso' => $totalHelloAsso,
            'caisses' => $caisses,
            'nbMessagesEnAttente' => $nbMessagesEnAttente,
        ]);
    }

    #[Route('/cagnotte/creer', name: 'app_admin_cagnotte_creer', methods: ['POST'])]
    public function creerCagnotte(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_cagnotte_creer', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action expirée.');
            return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
        }

        $nom = trim((string) $request->request->get('nom'));
        $objectif = (float) $request->request->get('objectif', 10000);
        $style = (string) $request->request->get('style', 'arc');
        $description = trim((string) $request->request->get('description'));
        $iban = trim((string) $request->request->get('iban'));
        $lienHelloAsso = trim((string) $request->request->get('lien_helloasso'));
        $activerMaintenant = $request->request->get('activer') === '1';

        if ($nom === '' || $objectif <= 0) {
            $this->addFlash('error', 'Indique un nom et un objectif supérieur à 0 €.');
            return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
        }

        if (!in_array($style, ['arc', 'anneau', 'barre'], true)) {
            $style = 'arc';
        }

        if ($activerMaintenant) {
            foreach ($cagnotteRepo->findBy(['estActive' => true]) as $ancienne) {
                $ancienne->setEstActive(false);
            }
        }

        $cagnotte = (new Cagnotte())
            ->setNom($nom)
            ->setDescription($description !== '' ? $description : null)
            ->setObjectif($objectif)
            ->setStyleGraphique($style)
            ->setIban($iban !== '' ? $iban : null)
            ->setLienHelloAsso($lienHelloAsso !== '' ? $lienHelloAsso : null)
            ->setAfficherTopDonateurs($request->request->get('afficher_top') === '1')
            ->setAfficherCerfa(false)
            ->setEstActive($activerMaintenant);

        $em->persist($cagnotte);
        $em->flush();

        $this->addFlash('success', "Cagnotte « {$nom} » créée !");
        return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
    }

    #[Route('/cagnotte/{id}/activer', name: 'app_admin_cagnotte_activer', methods: ['POST'])]
    public function activerCagnotte(
        Cagnotte $cagnotte,
        Request $request,
        CagnotteRepository $cagnotteRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_cagnotte_activer_' . $cagnotte->getId(), (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
        }

        foreach ($cagnotteRepo->findBy(['estActive' => true]) as $ancienne) {
            $ancienne->setEstActive(false);
        }
        $cagnotte->setEstActive(true);
        $em->flush();

        $this->addFlash('success', "« {$cagnotte->getNom()} » est maintenant affichée sur l'Écran Géant !");
        return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
    }

    #[Route('/cagnotte/{id}/modifier', name: 'app_admin_cagnotte_modifier', methods: ['POST'])]
    public function modifierCagnotte(
        Cagnotte $cagnotte,
        Request $request,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_cagnotte_modif_' . $cagnotte->getId(), (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
        }

        $nom = trim((string) $request->request->get('nom'));
        $objectif = (float) $request->request->get('objectif');
        $style = (string) $request->request->get('style', 'arc');
        $iban = trim((string) $request->request->get('iban'));
        $lienHelloAsso = trim((string) $request->request->get('lien_helloasso'));
        $bandeau = trim((string) $request->request->get('message_bandeau'));
        $seuil = (float) $request->request->get('seuil_notif', 1000);

        if ($nom !== '') {
            $cagnotte->setNom($nom);
        }
        if ($objectif > 0) {
            $cagnotte->setObjectif($objectif);
        }
        if (in_array($style, ['arc', 'anneau', 'barre'], true)) {
            $cagnotte->setStyleGraphique($style);
        }

        $cagnotte
            ->setIban($iban !== '' ? $iban : null)
            ->setLienHelloAsso($lienHelloAsso !== '' ? $lienHelloAsso : null)
            ->setMessageBandeau($bandeau !== '' ? $bandeau : null)
            ->setSeuilNotificationGrosDon(max(1, $seuil))
            ->setAfficherTopDonateurs($request->request->get('afficher_top') === '1')
            ->setAfficherCerfa(false);

        $em->flush();
        $this->addFlash('success', 'Réglages mis à jour en direct !');
        return $this->redirectToRoute('app_admin', ['tab' => 'pilotage']);
    }

    #[Route('/don/{id}/encaisser', name: 'app_admin_don_encaisser', methods: ['POST'])]
    public function encaisserDon(Don $don, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('admin_don_' . $don->getId(), (string) $request->request->get('_token'))) {
            $don->setStatut('encaisse');
            $em->flush();
            $this->addFlash('success', "Promesse de {$don->getMontant()} € marquée comme encaissée.");
        }
        return $this->redirectToRoute('app_admin', ['tab' => 'dons']);
    }

    #[Route('/don/{id}/annuler', name: 'app_admin_don_annuler', methods: ['POST'])]
    public function annulerDon(Don $don, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('admin_don_' . $don->getId(), (string) $request->request->get('_token'))) {
            $don->setStatut('annule');
            $em->flush();
            $this->addFlash('success', "Don de {$don->getMontant()} € annulé et retiré de la jauge.");
        }
        return $this->redirectToRoute('app_admin', ['tab' => 'dons']);
    }

    #[Route('/don/{id}/toggle-message', name: 'app_admin_don_toggle_message', methods: ['POST'])]
    public function toggleMessage(Don $don, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('admin_don_' . $don->getId(), (string) $request->request->get('_token'))) {
            $don->setMessageValide(!$don->isMessageValide());
            $em->flush();
            $this->addFlash(
                'success',
                $don->isMessageValide()
                    ? 'Message validé et affiché sur l\'Écran Géant.'
                    : 'Message masqué de l\'Écran Géant.'
            );
        }
        return $this->redirectToRoute('app_admin', ['tab' => 'dons']);
    }

    #[Route('/utilisateur/creer', name: 'app_admin_user_creer', methods: ['POST'])]
    public function creerUtilisateur(
        Request $request,
        UserRepository $userRepo,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_user_creer', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
        }

        $username = trim((string) $request->request->get('username'));
        $nom = trim((string) $request->request->get('nom'));
        $password = (string) $request->request->get('password');
        $role = (string) $request->request->get('role', 'ROLE_COLLECTEUR');

        if ($username === '' || $nom === '' || $password === '') {
            $this->addFlash('error', 'Tous les champs sont requis pour créer un compte.');
            return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
        }

        if ($userRepo->findOneBy(['username' => $username])) {
            $this->addFlash('error', "L'identifiant « {$username} » existe déjà.");
            return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
        }

        $roles = $role === 'ROLE_ADMIN' ? ['ROLE_ADMIN'] : ['ROLE_COLLECTEUR'];

        $user = (new User())
            ->setUsername($username)
            ->setNom($nom)
            ->setRoles($roles);
        $user->setPassword($hasher->hashPassword($user, $password));

        $em->persist($user);
        $em->flush();

        $this->addFlash('success', "Compte « {$nom} » ({$username}) créé !");
        return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
    }

    #[Route('/utilisateur/{id}/supprimer', name: 'app_admin_user_supprimer', methods: ['POST'])]
    public function supprimerUtilisateur(User $user, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('admin_user_del_' . $user->getId(), (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
        }

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Tu ne peux pas supprimer ton propre compte connecté.');
            return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
        }

        $em->remove($user);
        $em->flush();
        $this->addFlash('success', "Compte « {$user->getNom()} » supprimé.");
        return $this->redirectToRoute('app_admin', ['tab' => 'equipe']);
    }

    #[Route('/super-admin/reset', name: 'app_admin_super_reset', methods: ['POST'])]
    public function superAdminReset(Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('super_admin_reset', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Session expirée.');
            return $this->redirectToRoute('app_admin', ['tab' => 'superadmin']);
        }

        $expectedPassword = (string) ($_ENV['SUPER_ADMIN_PASSWORD'] ?? $_SERVER['SUPER_ADMIN_PASSWORD'] ?? getenv('SUPER_ADMIN_PASSWORD') ?: '');
        $submittedPassword = (string) $request->request->get('super_password');
        $action = (string) $request->request->get('reset_action');

        if ($expectedPassword === '') {
            $this->addFlash('error', 'Mot de passe Super Admin non configuré : ajoute la variable SUPER_ADMIN_PASSWORD dans Railway (ou .env.local).');
            return $this->redirectToRoute('app_admin', ['tab' => 'superadmin']);
        }

        if (!hash_equals($expectedPassword, $submittedPassword)) {
            $this->addFlash('error', 'Mot de passe Super Admin incorrect.');
            return $this->redirectToRoute('app_admin', ['tab' => 'superadmin']);
        }

        /** @var User $me */
        $me = $this->getUser();

        if ($action === 'collecte' || $action === 'tout') {
            $em->createQuery('DELETE FROM ' . Don::class . ' d')->execute();
            $em->createQuery('DELETE FROM ' . AppelTable::class . ' a')->execute();
        }

        if ($action === 'equipe' || $action === 'tout') {
            $em->createQuery('DELETE FROM ' . User::class . ' u WHERE u.id != :me')
                ->setParameter('me', $me->getId())
                ->execute();
        }

        if ($action === 'collecte') {
            $this->addFlash('success', 'Collecte remise à zéro : tous les dons et alertes en salle ont été supprimés.');
        } elseif ($action === 'equipe') {
            $this->addFlash('success', 'Équipe vidée : tous les autres comptes ont été supprimés (ton compte actuel est conservé).');
        } elseif ($action === 'tout') {
            $this->addFlash('success', 'Purge complète effectuée : dons, alertes et autres comptes supprimés.');
        } else {
            $this->addFlash('error', 'Action de remise à zéro inconnue.');
        }

        return $this->redirectToRoute('app_admin', ['tab' => 'superadmin']);
    }

    #[Route('/export-csv', name: 'app_admin_export_csv', methods: ['GET'])]
    public function exportCsv(CagnotteRepository $cagnotteRepo, DonRepository $donRepo): StreamedResponse
    {
        $cagnotte = $cagnotteRepo->findOneBy(['estActive' => true]);
        $dons = $cagnotte ? $donRepo->findBy(['cagnotte' => $cagnotte], ['createdAt' => 'DESC']) : [];

        $response = new StreamedResponse(function () use ($dons) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Date', 'Montant (€)', 'Type', 'Statut', 'Anonyme écran',
                'Prénom', 'Nom', 'Email', 'Téléphone', 'Table',
                'Collecteur', 'Petit mot / Doua'
            ], ';');

            foreach ($dons as $don) {
                if ($don->getStatut() === 'annule') {
                    continue;
                }
                fputcsv($out, [
                    $don->getCreatedAt()->format('d/m/Y H:i'),
                    $don->getMontant(),
                    $don->getType(),
                    $don->getStatut(),
                    $don->isEstAnonymeEcran() ? 'Oui' : 'Non',
                    $don->getDonateurPrenom() ?? '',
                    $don->getDonateurNom() ?? '',
                    $don->getDonateurEmail() ?? '',
                    $don->getDonateurTelephone() ?? '',
                    $don->getNumeroTable() ?? '',
                    $don->getCollecteur()?->getNom() ?? ($don->getType() === 'helloasso' ? 'HelloAsso' : 'Site Invité'),
                    $don->getMessage() ?? '',
                ], ';');
            }
            fclose($out);
        });

        $nomFichier = 'gala-dons-' . date('Y-m-d-Hi') . '.csv';
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nomFichier . '"');

        return $response;
    }
}