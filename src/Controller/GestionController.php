<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GestionController extends AbstractController
{
    // Annule les réservations actives de plus de 24h
    private function annulerReservationsExpirees(EntityManagerInterface $em): void
    {
        $em->createQuery(
            'UPDATE ' . Reservation::class . " r SET r.statut = 'annulee'
             WHERE r.statut = 'active' AND r.dateExpiration < :now"
        )->setParameter('now', new \DateTimeImmutable())->execute();
    }

    #[Route('/gestion/reservations', name: 'gestion_reservations')]
    public function reservations(EntityManagerInterface $em): Response
    {
        $this->annulerReservationsExpirees($em);

        $reservations = $em->getRepository(Reservation::class)
            ->findBy(['statut' => 'active'], ['dateExpiration' => 'ASC']);

        return $this->render('gestion/reservations.html.twig', ['reservations' => $reservations]);
    }

    // Un livre non réservé ne peut pas être emprunté : on part toujours d'une réservation active
    #[Route('/gestion/reservations/{id}/emprunter', name: 'gestion_emprunter', methods: ['POST'])]
    public function emprunter(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('emprunter' . $reservation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->annulerReservationsExpirees($em);
        $em->refresh($reservation); // relire le statut après l'annulation automatique

        if ($reservation->getStatut() !== 'active') {
            $this->addFlash('danger', "Cette réservation n'est plus active.");
            return $this->redirectToRoute('gestion_reservations');
        }

        $maintenant = new \DateTimeImmutable();
        $emprunt = new Emprunt();
        $emprunt->setLivre($reservation->getLivre());
        $emprunt->setEtudiant($reservation->getEtudiant());
        $emprunt->setReservation($reservation);
        $emprunt->setDateEmprunt($maintenant);
        $emprunt->setDateRetourPrevue($maintenant->modify('+15 days'));
        $reservation->setStatut('empruntee');

        $em->persist($emprunt);
        $em->flush();

        $this->addFlash('success', 'Emprunt enregistré. Retour prévu le ' . $emprunt->getDateRetourPrevue()->format('d/m/Y') . '.');

        return $this->redirectToRoute('gestion_reservations');
    }

    #[Route('/gestion/emprunts', name: 'gestion_emprunts')]
    public function emprunts(EntityManagerInterface $em): Response
    {
        $emprunts = $em->getRepository(Emprunt::class)->findBy([], ['dateEmprunt' => 'DESC']);

        return $this->render('gestion/emprunts.html.twig', [
            'emprunts' => $emprunts,
            'titre' => 'Emprunts et retours',
        ]);
    }

    #[Route('/gestion/emprunts/non-retournes', name: 'gestion_non_retournes')]
    public function nonRetournes(EntityManagerInterface $em): Response
    {
        $emprunts = $em->getRepository(Emprunt::class)
            ->findBy(['dateRetourEffective' => null], ['dateRetourPrevue' => 'ASC']);

        return $this->render('gestion/emprunts.html.twig', [
            'emprunts' => $emprunts,
            'titre' => 'Livres non retournés',
        ]);
    }

    #[Route('/gestion/emprunts/{id}/retour', name: 'gestion_retour', methods: ['POST'])]
    public function retour(Emprunt $emprunt, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('retour' . $emprunt->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($emprunt->getDateRetourEffective() === null) {
            $emprunt->setDateRetourEffective(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Retour enregistré.');
        }

        return $this->redirectToRoute('gestion_emprunts');
    }

    #[Route('/gestion/utilisateurs', name: 'gestion_utilisateurs')]
    public function utilisateurs(UserRepository $userRepository): Response
    {
        return $this->render('gestion/utilisateurs.html.twig', [
            'users' => $userRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }
}