<?php

namespace App\Controller;

use App\Entity\AppelTable;
use App\Entity\Don;
use App\Entity\User;
use App\Repository\AppelTableRepository;
use App\Repository\CagnotteRepository;
use App\Repository\DonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/collecteur')]
class CollecteurController extends AbstractController
{
    #[Route('', name: 'app_collecteur')]
    public function index(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        DonRepository $donRepo,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $cagnotte = $cagnotteRepo->findOneBy(['estActive' => true]);

        $mesDons = [];
        $totalEspeces = 0.0;
        $totalCb = 0.0;
        $totalCheque = 0.0;

        if ($cagnotte) {
            $tousMesDons = $donRepo->findBy(
                ['cagnotte' => $cagnotte, 'collecteur' => $user],
                ['createdAt' => 'DESC']
            );

            foreach ($tousMesDons as $d) {
                if ($d->getStatut() === 'annule') {
                    continue;
                }
                if ($d->getStatut() === 'encaisse') {
                    if ($d->getType() === 'especes') {
                        $totalEspeces += $d->getMontant();
                    } elseif ($d->getType() === 'cb') {
                        $totalCb += $d->getMontant();
                    } elseif ($d->getType() === 'cheque') {
                        $totalCheque += $d->getMontant();
                    }
                }
                if (count($mesDons) < 5) {
                    $mesDons[] = $d;
                }
            }
        }

        $donACorriger = null;
        $corrigerId = $request->query->getInt('corriger');
        if ($corrigerId > 0) {
            $candidat = $donRepo->find($corrigerId);
            if ($candidat && $candidat->getStatut() !== 'annule' && ($candidat->getCollecteur() === $user || $this->isGranted('ROLE_ADMIN'))) {
                $donACorriger = $candidat;
            }
        }

        $prefill = $request->getSession()->remove('prefill_collecteur') ?? [];

        return $this->render('collecteur/index.html.twig', [
            'cagnotte' => $cagnotte,
            'mesDons' => $mesDons,
            'totalEspeces' => $totalEspeces,
            'totalCb' => $totalCb,
            'totalCheque' => $totalCheque,
            'donACorriger' => $donACorriger,
            'prefill' => $prefill,
            'tablePrefill' => $request->query->get('table', ''),
        ]);
    }

    #[Route('/encaisser', name: 'app_collecteur_encaisser', methods: ['POST'])]
    public function encaisser(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        DonRepository $donRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('collecteur_don', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Session expirée, merci de réessayer.');
            return $this->redirectToRoute('app_collecteur');
        }

        $cagnotte = $cagnotteRepo->findOneBy(['estActive' => true]);
        if (!$cagnotte) {
            $this->addFlash('error', 'Aucune cagnotte active.');
            return $this->redirectToRoute('app_collecteur');
        }

        /** @var User $user */
        $user = $this->getUser();
        $montant = (float) $request->request->get('montant');
        $type = (string) $request->request->get('type', 'especes');
        $nom = trim((string) $request->request->get('nom'));
        $prenom = trim((string) $request->request->get('prenom'));
        $email = trim((string) $request->request->get('email'));
        $telephone = trim((string) $request->request->get('telephone'));
        $table = trim((string) $request->request->get('table'));
        $message = trim((string) $request->request->get('message'));
        $anonymeEcran = $request->request->get('anonyme_ecran') === '1';
        $corrigerId = (int) $request->request->get('corriger_id');

        if (!in_array($type, ['especes', 'cb', 'cheque', 'promesse'], true)) {
            $type = 'especes';
        }

        if ($montant <= 0 || $table === '' || $nom === '' || $prenom === '' || ($telephone === '' && $email === '')) {
            $request->getSession()->set('prefill_collecteur', $request->request->all());
            $this->addFlash('error', 'Merci de remplir le montant, le numéro de table, le prénom, le nom et au moins un téléphone ou un e-mail.');
            return $this->redirectToRoute('app_collecteur');
        }

        if ($corrigerId > 0) {
            $ancien = $donRepo->find($corrigerId);
            if ($ancien && $ancien->getStatut() !== 'annule' && ($ancien->getCollecteur() === $user || $this->isGranted('ROLE_ADMIN'))) {
                $ancien->setStatut('annule');
            }
        }

        $don = (new Don())
            ->setCagnotte($cagnotte)
            ->setCollecteur($user)
            ->setMontant($montant)
            ->setType($type)
            ->setStatut($type === 'promesse' ? 'en_attente' : 'encaisse')
            ->setEstAnonymeEcran($anonymeEcran)
            ->setDonateurNom($nom)
            ->setDonateurPrenom($prenom)
            ->setDonateurEmail($email !== '' ? $email : null)
            ->setDonateurTelephone($telephone !== '' ? $telephone : null)
            ->setDonateurAdresse(null)
            ->setNumeroTable($table)
            ->setMessage($message !== '' ? $message : null)
            ->setMessageValide(false);

        $em->persist($don);
        $em->flush();

        $this->addFlash(
            'success',
            $corrigerId > 0
                ? "Don corrigé ({$montant} €). L'ancien montant a été retiré de la jauge !"
                : "Don de {$montant} € enregistré !"
        );

        return $this->redirectToRoute('app_collecteur');
    }

    #[Route('/don/{id}/annuler', name: 'app_collecteur_annuler', methods: ['POST'])]
    public function annuler(Don $don, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('annuler_don_' . $don->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action non autorisée.');
            return $this->redirectToRoute('app_collecteur');
        }

        if ($don->getCollecteur() === $this->getUser() || $this->isGranted('ROLE_ADMIN')) {
            $don->setStatut('annule');
            $em->flush();
            $this->addFlash('success', "Don de {$don->getMontant()} € annulé et retiré de la jauge.");
        }

        return $this->redirectToRoute('app_collecteur');
    }

    #[Route('/api/alertes', name: 'app_collecteur_api_alertes', methods: ['GET'])]
    public function apiAlertes(AppelTableRepository $appelRepo): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $appels = $appelRepo->createQueryBuilder('a')
            ->where('a.statut IN (:statuts)')
            ->setParameter('statuts', ['en_attente', 'pris_en_charge'])
            ->orderBy('a.prioritaire', 'DESC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $liste = [];
        $nbEnAttente = 0;
        $maxIdEnAttente = 0;

        /** @var AppelTable $a */
        foreach ($appels as $a) {
            if ($a->getStatut() === 'en_attente') {
                $nbEnAttente++;
                if ($a->getId() > $maxIdEnAttente) {
                    $maxIdEnAttente = $a->getId();
                }
            }
            $estAMoi = $a->getCollecteur()?->getId() === $user->getId();
            $liste[] = [
                'id' => $a->getId(),
                'table' => $a->getNumeroTable(),
                'note' => $a->getNote(),
                'statut' => $a->getStatut(),
                'prioritaire' => $a->isPrioritaire(),
                'heure' => $a->getCreatedAt()->format('H:i'),
                'collecteurNom' => $a->getCollecteur()?->getNom(),
                'estAMoi' => $estAMoi,
                'peutTerminer' => $estAMoi || $this->isGranted('ROLE_ADMIN'),
            ];
        }

        return $this->json([
            'nbEnAttente' => $nbEnAttente,
            'maxIdEnAttente' => $maxIdEnAttente,
            'alertes' => $liste,
        ]);
    }

    #[Route('/appel/{id}/prendre', name: 'app_collecteur_prendre', methods: ['POST'])]
    public function prendre(AppelTable $appel, EntityManagerInterface $em): JsonResponse
    {
        if ($appel->getStatut() !== 'en_attente') {
            return $this->json([
                'ok' => false,
                'message' => 'Déjà pris par ' . ($appel->getCollecteur()?->getNom() ?? 'un collègue'),
            ]);
        }

        /** @var User $user */
        $user = $this->getUser();
        $appel->setStatut('pris_en_charge')->setCollecteur($user);
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/appel/{id}/terminer', name: 'app_collecteur_terminer', methods: ['POST'])]
    public function terminer(AppelTable $appel, EntityManagerInterface $em): JsonResponse
    {
        $appel->setStatut('termine');
        $em->flush();

        return $this->json(['ok' => true]);
    }
}