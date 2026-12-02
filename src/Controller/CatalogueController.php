<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CatalogueController extends AbstractController
{
    // Annule les réservations actives de plus de 24h
    private function annulerReservationsExpirees(EntityManagerInterface $em): void
    {
        $em->createQuery(
            'UPDATE ' . Reservation::class . " r SET r.statut = 'annulee'
             WHERE r.statut = 'active' AND r.dateExpiration < :now"
        )->setParameter('now', new \DateTimeImmutable())->execute();
    }

    // Exemplaires libres = total - réservations actives - emprunts non retournés
    private function disponibles(Livre $livre, EntityManagerInterface $em): int
    {
        $reserves = $em->getRepository(Reservation::class)
            ->count(['livre' => $livre, 'statut' => 'active']);
        $empruntes = $em->getRepository(Emprunt::class)
            ->count(['livre' => $livre, 'dateRetourEffective' => null]);

        return max(0, $livre->getNbExemplaires() - $reserves - $empruntes);
    }

    #[Route('/catalogue', name: 'catalogue_index')]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        LivreRepository $livreRepository,
        CategorieRepository $categorieRepository,
        AuteurRepository $auteurRepository,
        EditeurRepository $editeurRepository
    ): Response {
        $this->annulerReservationsExpirees($em);

        $titre = trim((string) $request->query->get('titre', ''));
        $categorie = $request->query->getInt('categorie');
        $auteur = $request->query->getInt('auteur');
        $editeur = $request->query->getInt('editeur');

        $qb = $livreRepository->createQueryBuilder('l')->orderBy('l.titre', 'ASC');
        if ($titre !== '') {
            $qb->andWhere('l.titre LIKE :titre')->setParameter('titre', '%' . $titre . '%');
        }
        if ($categorie) {
            $qb->andWhere('l.categorie = :categorie')->setParameter('categorie', $categorie);
        }
        if ($editeur) {
            $qb->andWhere('l.editeur = :editeur')->setParameter('editeur', $editeur);
        }
        $auteurTrouve = $auteur ? $auteurRepository->find($auteur) : null;
        if ($auteurTrouve) {
            $qb->andWhere(':auteur MEMBER OF l.auteurs')->setParameter('auteur', $auteurTrouve);
        }

        $livres = $qb->getQuery()->getResult();

        $disponibilite = [];
        foreach ($livres as $livre) {
            $disponibilite[$livre->getId()] = $this->disponibles($livre, $em);
        }

        // ids des livres que cet étudiant a déjà réservés (réservation active)
        $reservees = [];
        $actives = $em->getRepository(Reservation::class)
            ->findBy(['etudiant' => $this->getUser(), 'statut' => 'active']);
        foreach ($actives as $reservation) {
            $reservees[] = $reservation->getLivre()->getId();
        }

        return $this->render('catalogue/index.html.twig', [
            'livres' => $livres,
            'disponibilite' => $disponibilite,
            'reservees' => $reservees,
            'categories' => $categorieRepository->findAll(),
            'auteurs' => $auteurRepository->findAll(),
            'editeurs' => $editeurRepository->findAll(),
            'filtres' => ['titre' => $titre, 'categorie' => $categorie, 'auteur' => $auteur, 'editeur' => $editeur],
        ]);
    }

    #[Route('/catalogue/{id}/reserver', name: 'catalogue_reserver', methods: ['POST'])]
    public function reserver(Livre $livre, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('reserver' . $livre->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->annulerReservationsExpirees($em);

        $dejaReserve = $em->getRepository(Reservation::class)
            ->findOneBy(['livre' => $livre, 'etudiant' => $this->getUser(), 'statut' => 'active']);
        if ($dejaReserve) {
            $this->addFlash('warning', 'Vous avez déjà réservé ce livre.');
            return $this->redirectToRoute('catalogue_index');
        }
        if ($this->disponibles($livre, $em) <= 0) {
            $this->addFlash('danger', "Ce livre n'est plus disponible.");
            return $this->redirectToRoute('catalogue_index');
        }

        $maintenant = new \DateTimeImmutable();
        $reservation = new Reservation();
        $reservation->setLivre($livre);
        $reservation->setEtudiant($this->getUser());
        $reservation->setDateReservation($maintenant);
        $reservation->setDateExpiration($maintenant->modify('+24 hours'));
        $reservation->setStatut('active');
        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Livre réservé jusqu\'au ' . $reservation->getDateExpiration()->format('d/m/Y H:i'));

        return $this->redirectToRoute('catalogue_index');
    }

    #[Route('/mes-reservations', name: 'reservation_index')]
    public function mesReservations(EntityManagerInterface $em): Response
    {
        $this->annulerReservationsExpirees($em);

        $reservations = $em->getRepository(Reservation::class)
            ->findBy(['etudiant' => $this->getUser()], ['dateReservation' => 'DESC']);

        return $this->render('reservation/index.html.twig', ['reservations' => $reservations]);
    }

    #[Route('/mes-reservations/{id}/annuler', name: 'reservation_annuler', methods: ['POST'])]
    public function annuler(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('annuler' . $reservation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($reservation->getEtudiant() === $this->getUser() && $reservation->getStatut() === 'active') {
            $reservation->setStatut('annulee');
            $em->flush();
            $this->addFlash('success', 'Réservation annulée.');
        }

        return $this->redirectToRoute('reservation_index');
    }
}