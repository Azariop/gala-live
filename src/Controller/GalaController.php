<?php

namespace App\Controller;

use App\Entity\AppelTable;
use App\Entity\Don;
use App\Repository\CagnotteRepository;
use App\Repository\DonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GalaController extends AbstractController
{
    #[Route('/langue/{lang}', name: 'app_langue', requirements: ['lang' => 'fr|ar'])]
    public function changerLangue(string $lang, Request$request): Response
    {
        $request->getSession()->set('lang',$lang);
        $referer =$request->headers->get('referer');

        return $referer ? $this->redirect($referer) :$this->redirectToRoute('app_home');
    }

    #[Route('/live', name: 'app_live')]
    public function live(CagnotteRepository $cagnotteRepo): Response
    {
        $cagnotte =$cagnotteRepo->findOneBy(['estActive' => true]);

        return $this->render('gala/live.html.twig', [
            'cagnotte' => $cagnotte,
        ]);
    }

    #[Route('/api/live', name: 'app_api_live', methods: ['GET'])]
    public function apiLive(CagnotteRepository $cagnotteRepo, DonRepository$donRepo): JsonResponse
    {
        $cagnotte =$cagnotteRepo->findOneBy(['estActive' => true]);

        if (!$cagnotte) {
            return $this->json(['active' => false]);
        }

        $dons = $donRepo->findBy(['cagnotte' =>$cagnotte], ['createdAt' => 'DESC']);

        $totalEncaisse = 0.0;
        $totalPromesses = 0.0;
        $derniersDons = [];$donsPourTop = [];
        $messagesValides = [];$nombreDonsValides = 0;
        $dernierDonId = 0;

        foreach ($dons as$don) {
            if ($don->getStatut() === 'annule') {
                continue;
            }

            $nombreDonsValides++;
            if ($dernierDonId === 0) {
                $dernierDonId =$don->getId();
            }

            if ($don->getStatut() === 'encaisse') {
                $totalEncaisse +=$don->getMontant();
            } else {
                $totalPromesses +=$don->getMontant();
            }

            if (count($derniersDons) < 6) {$derniersDons[] = [
                    'id' => $don->getId(),
                    'nom' => $don->getNomAffiche(),
                    'montant' => $don->getMontant(),
                    'type' => $don->getType(),
                    'statut' => $don->getStatut(),
                    'heure' => $don->getCreatedAt()->format('H:i'),
                ];
            }

            if ($don->isMessageValide() && $don->getMessage()) {$messagesValides[] = [
                    'nom' => $don->isEstAnonymeEcran() ? '' : trim(($don->getDonateurPrenom() ?? '') . ' ' . ($don->getDonateurNom() ?? '')),
                    'texte' => $don->getMessage(),
                ];
            }

            $donsPourTop[] = [
                'nom' => $don->getNomAffiche(),
                'montant' => $don->getMontant(),
                'statut' => $don->getStatut(),
            ];
        }

        usort($donsPourTop, fn($a,$b) => $b['montant'] <=>$a['montant']);
        $topDonateurs = array_slice($donsPourTop, 0, 5);

        return $this->json([
            'active' => true,
            'id' => $cagnotte->getId(),
            'nom' => $cagnotte->getNom(),
            'description' => $cagnotte->getDescription(),
            'objectif' => $cagnotte->getObjectif(),
            'styleGraphique' => $cagnotte->getStyleGraphique(),
            'afficherTopDonateurs' => $cagnotte->isAfficherTopDonateurs(),
            'messageBandeau' => $cagnotte->getMessageBandeau(),
            'totalEncaisse' => $totalEncaisse,
            'totalPromesses' => $totalPromesses,
            'totalGlobal' => $totalEncaisse +$totalPromesses,
            'nombreDons' => $nombreDonsValides,
            'dernierDonId' => $dernierDonId,
            'topDonateurs' => $topDonateurs,
            'derniersDons' => $derniersDons,
            'messagesValides' => $messagesValides,
        ]);
    }

    #[Route('/promesse', name: 'app_promesse', methods: ['GET', 'POST'])]
    public function promesse(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        EntityManagerInterface $em,
    ): Response {
        $cagnotte = $cagnotteRepo->findOneBy(['estActive' => true]);$erreur = null;
        $succes = false;
        $donCree = null;
        $prefill =$request->getSession()->remove('prefill_promesse') ?? [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('promesse_don', (string) $request->request->get('_token'))) {$erreur = 'Session expirée, merci de réessayer.';
            } elseif (!$cagnotte) {$erreur = 'Aucune cagnotte n\'est active pour le moment.';
            } else {
$montant = (float) $request->request->get('montant');
                $nom = trim((string) $request->request->get('nom'));
                $prenom = trim((string) $request->request->get('prenom'));
                $contactMode = (string) $request->request->get('contact_mode', 'telephone');
                $telephone = $contactMode === 'telephone' ? trim((string) $request->request->get('telephone')) : '';
                $email = $contactMode === 'email' ? trim((string) $request->request->get('email')) : '';
                $table = trim((string) $request->request->get('table'));
                $message = trim((string) $request->request->get('message'));
                $anonymeEcran = $request->request->get('anonyme_ecran') === '1';

                if ($montant <= 0 || $nom === '' || $prenom === '' || $table === '' || ($telephone === '' && $email === '')) {
                    $erreur = 'Merci de renseigner le montant, votre prénom, votre nom, votre numéro de table ainsi que votre téléphone ou votre e-mail.';
                    $prefill = $request->request->all();
                } else {
                    $don = (new Don())
                        ->setCagnotte($cagnotte)
                        ->setMontant($montant)
                        ->setType('promesse')
                        ->setStatut('en_attente')
                        ->setEstAnonymeEcran($anonymeEcran)
                        ->setDonateurNom($nom)
                        ->setDonateurPrenom($prenom)
                        ->setDonateurEmail($email !== '' ? $email : null)
                        ->setDonateurTelephone($telephone !== '' ? $telephone : null)
                        ->setDonateurAdresse(null)
                        ->setNumeroTable($table)
                        ->setMessage($message !== '' ?$message : null)
                        ->setMessageValide(false);

                    $em->persist($don);

                    // Notification prioritaire automatique aux collecteurs si promesse >= seuil
                    if ($montant >=$cagnotte->getSeuilNotificationGrosDon()) {
                        $contact =$telephone !== '' ? $telephone :$email;
                        $appel = (new AppelTable())
                            ->setNumeroTable($table)
                            ->setNote(sprintf('Promesse %s € — %s %s (%s)', number_format($montant, 0, ',', ' '),$prenom, $nom,$contact))
                            ->setStatut('en_attente')
                            ->setPrioritaire(true);
                        $em->persist($appel);
                    }

                    $em->flush();

                    // Mémorise le don en session pendant 2 minutes pour permettre une correction rapide
                    $request->getSession()->set('dernier_don_invite_id', $don->getId());$request->getSession()->set('dernier_don_invite_time', time());

                    $succes = true;
                    $donCree =$don;
                }
            }
        }

        return $this->render('gala/promesse.html.twig', [
            'cagnotte' => $cagnotte,
            'erreur' => $erreur,
            'succes' => $succes,
            'donCree' => $donCree,
            'prefill' => $prefill,
        ]);
    }

    #[Route('/promesse/corriger', name: 'app_promesse_corriger', methods: ['POST'])]
    public function corrigerPromesse(
        Request $request,
        DonRepository $donRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('corriger_promesse_invite', (string)$request->request->get('_token'))) {
            return $this->redirectToRoute('app_promesse');
        }

        $session =$request->getSession();
        $donId =$session->get('dernier_don_invite_id');
        $donTime =$session->get('dernier_don_invite_time', 0);

        if ($donId && (time() - $donTime) <= 120) {$don = $donRepo->find($donId);
            if ($don && $don->getStatut() === 'en_attente') {$contactMode = ($don->getDonateurEmail() && !$don->getDonateurTelephone()) ? 'email' : 'telephone';

                $session->set('prefill_promesse', [
                    'montant' => $don->getMontant(),
                    'prenom' => $don->getDonateurPrenom(),
                    'nom' => $don->getDonateurNom(),
                    'contact_mode' => $contactMode,
                    'telephone' => $don->getDonateurTelephone(),
                    'email' => $don->getDonateurEmail(),
                    'table' => $don->getNumeroTable(),
                    'message' => $don->getMessage(),
                    'anonyme_ecran' => $don->isEstAnonymeEcran() ? '1' : '0',
                ]);

                $don->setStatut('annule');$em->flush();

                $session->remove('dernier_don_invite_id');
                $session->remove('dernier_don_invite_time');$this->addFlash('info', 'Ancienne promesse annulée : corrige simplement ton montant puis valide.');
            }
        }

        return $this->redirectToRoute('app_promesse');
    }

    #[Route('/appeler', name: 'app_appeler', methods: ['GET', 'POST'])]
    public function appeler(Request $request, EntityManagerInterface$em): Response
    {
        $erreur = null;
        $succes = false;
        $tableEnvoyee = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('appel_table', (string) $request->request->get('_token'))) {$erreur = 'Session expirée, merci de réessayer.';
            } else {
                $table = trim((string)$request->request->get('table'));
                $motif = trim((string)$request->request->get('motif'));

                if ($table === '') {$erreur = 'Merci d\'indiquer votre numéro de table.';
                } elseif ($motif === '') {$erreur = 'Merci de choisir le motif de votre appel.';
                } else {
                    $appel = (new AppelTable())
                        ->setNumeroTable($table)
                        ->setNote($motif)
                        ->setStatut('en_attente')
                        ->setPrioritaire(false);

                    $em->persist($appel);
                    $em->flush();$succes = true;
                    $tableEnvoyee =$table;
                }
            }
        }

        return $this->render('gala/appeler.html.twig', [
            'erreur' => $erreur,
            'succes' => $succes,
            'tableEnvoyee' => $tableEnvoyee,
        ]);
    }

    #[Route('/helloasso', name: 'app_helloasso', methods: ['GET', 'POST'])]
    public function helloasso(
        Request $request,
        CagnotteRepository $cagnotteRepo,
        EntityManagerInterface $em,
    ): Response {
        $cagnotte = $cagnotteRepo->findOneBy(['estActive' => true]);$erreur = null;
        $succes = false;
        $donCree = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('helloasso_don', (string) $request->request->get('_token'))) {$erreur = 'Session expirée, merci de réessayer.';
            } elseif (!$cagnotte) {$erreur = 'Aucune cagnotte n\'est active pour le moment.';
            } else {
                $montant = (float)$request->request->get('montant');

                if ($montant <= 0) {$erreur = 'Merci d\'indiquer un montant supérieur à 0 €.';
                } else {
                    $don = (new Don())
                        ->setCagnotte($cagnotte)
                        ->setMontant($montant)
                        ->setType('helloasso')
                        ->setStatut('encaisse')
                        ->setEstAnonymeEcran(true);

                    $em->persist($don);$em->flush();

                    $succes = true;
                    $donCree =$don;
                }
            }
        }

        return $this->render('gala/helloasso.html.twig', [
            'cagnotte' => $cagnotte,
            'erreur' => $erreur,
            'succes' => $succes,
            'donCree' => $donCree,
        ]);
    }
}