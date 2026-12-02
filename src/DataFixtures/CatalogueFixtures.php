<?php

namespace App\DataFixtures;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class CatalogueFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['catalogue'];
    }

    public function load(ObjectManager $manager): void
    {
        // ---------- Catégories (Art reste vide : utile pour tester l'agent IA) ----------
        $categories = [];
        $donneesCategories = [
            'Informatique' => 'Programmation, algorithmique et génie logiciel.',
            'Littérature' => 'Romans et classiques de la littérature.',
            'Sciences' => 'Vulgarisation scientifique.',
            'Histoire' => 'Histoire et civilisations.',
            'Économie' => 'Gestion, marketing et économie.',
            'Art' => 'Peinture, musique et architecture.',
        ];
        foreach ($donneesCategories as $libelle => $description) {
            $c = $manager->getRepository(Categorie::class)->findOneBy(['libelle' => $libelle]);
            if (!$c) {
                $c = new Categorie();
                $c->setLibelle($libelle);
                $c->setDescription($description);
                $manager->persist($c);
            }
            $categories[$libelle] = $c;
        }

        // ---------- Éditeurs ----------
        $editeurs = [];
        $donneesEditeurs = [
            ['Eyrolles', 'France', '61 Bd Saint-Germain, Paris', '+33 1 44 41 11 74'],
            ['Dunod', 'France', '11 Rue Paul Bert, Malakoff', '+33 1 41 23 67 00'],
            ['Gallimard', 'France', '5 Rue Gaston Gallimard, Paris', '+33 1 49 54 42 00'],
            ['Cérès Éditions', 'Tunisie', 'Rue de Marseille, Tunis', '+216 71 000 000'],
        ];
        foreach ($donneesEditeurs as [$nom, $pays, $adresse, $tel]) {
            $e = $manager->getRepository(Editeur::class)->findOneBy(['nom' => $nom]);
            if (!$e) {
                $e = new Editeur();
                $e->setNom($nom);
                $e->setPays($pays);
                $e->setAdresse($adresse);
                $e->setTelephone($tel);
                $manager->persist($e);
            }
            $editeurs[$nom] = $e;
        }

        // ---------- Auteurs ----------
        $auteurs = [];
        $donneesAuteurs = [
            ['Hugo', 'Victor', 'Écrivain français du XIXe siècle.'],
            ['Camus', 'Albert', 'Écrivain et philosophe, prix Nobel 1957.'],
            ['Saint-Exupéry', 'Antoine de', 'Écrivain et aviateur français.'],
            ['Martin', 'Robert C.', 'Ingénieur logiciel, auteur de Clean Code.'],
            ['Knuth', 'Donald', 'Informaticien, professeur à Stanford.'],
            ['Cormen', 'Thomas H.', 'Professeur d\'informatique, spécialiste des algorithmes.'],
            ['Harari', 'Yuval Noah', 'Historien et essayiste israélien.'],
            ['Hawking', 'Stephen', 'Physicien théoricien britannique.'],
            ['Kotler', 'Philip', 'Spécialiste mondial du marketing.'],
        ];
        foreach ($donneesAuteurs as [$nom, $prenom, $bio]) {
            $a = $manager->getRepository(Auteur::class)->findOneBy(['nom' => $nom, 'prenom' => $prenom]);
            if (!$a) {
                $a = new Auteur();
                $a->setNom($nom);
                $a->setPrenom($prenom);
                $a->setBiographie($bio);
                $manager->persist($a);
            }
            $auteurs[$nom] = $a;
        }

        // ---------- Livres : titre, isbn, année, pages, prix, exemplaires, catégorie, éditeur, auteur ----------
        $livres = [
            ['Les Misérables', '9782070409228', 1862, 1900, 18.5, 3, 'Littérature', 'Gallimard', 'Hugo'],
            ['Notre-Dame de Paris', '9782070409310', 1831, 700, 12.0, 2, 'Littérature', 'Gallimard', 'Hugo'],
            ["L'Étranger", '9782070360024', 1942, 186, 8.5, 4, 'Littérature', 'Gallimard', 'Camus'],
            ['La Peste', '9782070360420', 1947, 350, 9.5, 2, 'Littérature', 'Gallimard', 'Camus'],
            ['Le Petit Prince', '9782070612758', 1943, 96, 7.0, 5, 'Littérature', 'Gallimard', 'Saint-Exupéry'],
            ['Clean Code', '9780132350884', 2008, 464, 45.0, 3, 'Informatique', 'Eyrolles', 'Martin'],
            ['Clean Architecture', '9780134494166', 2017, 432, 49.0, 2, 'Informatique', 'Eyrolles', 'Martin'],
            ['The Art of Computer Programming', '9780201896831', 1968, 672, 90.0, 2, 'Informatique', 'Dunod', 'Knuth'],
            ["Introduction à l'algorithmique", '9782100545261', 2010, 1200, 65.0, 3, 'Informatique', 'Dunod', 'Cormen'],
            ['Sapiens', '9782226257017', 2015, 512, 22.0, 3, 'Histoire', 'Cérès Éditions', 'Harari'],
            ['Homo Deus', '9782226393876', 2017, 464, 24.0, 1, 'Histoire', 'Cérès Éditions', 'Harari'],
            ['Une brève histoire du temps', '9782081210356', 1988, 256, 15.0, 2, 'Sciences', 'Dunod', 'Hawking'],
            ['Marketing Management', '9782326002456', 2019, 880, 55.0, 2, 'Économie', 'Dunod', 'Kotler'],
        ];
        foreach ($livres as [$titre, $isbn, $annee, $pages, $prix, $nb, $cat, $edi, $aut]) {
            if ($manager->getRepository(Livre::class)->findOneBy(['isbn' => $isbn])) {
                continue; // déjà présent
            }
            $l = new Livre();
            $l->setTitre($titre);
            $l->setIsbn($isbn);
            $l->setAnnee($annee);
            $l->setNbPages($pages);
            $l->setPrix($prix);
            $l->setNbExemplaires($nb);
            $l->setCategorie($categories[$cat]);
            $l->setEditeur($editeurs[$edi]);
            $l->addAuteur($auteurs[$aut]);
            $manager->persist($l);
        }

        $manager->flush();

        // ---------- Exemples d'emprunts et de réservation (pour le tableau de bord) ----------
        $u1 = $manager->getRepository(User::class)->findOneBy(['email' => 'etudiant1@biblio.tn']);
        $u2 = $manager->getRepository(User::class)->findOneBy(['email' => 'etudiant2@biblio.tn']);
        $cleanCode = $manager->getRepository(Livre::class)->findOneBy(['isbn' => '9780132350884']);
        $petitPrince = $manager->getRepository(Livre::class)->findOneBy(['isbn' => '9782070612758']);
        $laPeste = $manager->getRepository(Livre::class)->findOneBy(['isbn' => '9782070360420']);
        $sapiens = $manager->getRepository(Livre::class)->findOneBy(['isbn' => '9782226257017']);

        $dejaDesEmprunts = $manager->getRepository(Emprunt::class)->count([]) > 0;

        if ($u1 && $u2 && $cleanCode && $petitPrince && $laPeste && $sapiens && !$dejaDesEmprunts) {
            // 1. Emprunt en retard (non retourné, retour prévu dépassé)
            $e1 = new Emprunt();
            $e1->setLivre($cleanCode);
            $e1->setEtudiant($u1);
            $e1->setDateEmprunt(new \DateTimeImmutable('-20 days'));
            $e1->setDateRetourPrevue(new \DateTimeImmutable('-5 days'));
            $manager->persist($e1);

            // 2. Emprunt en cours
            $e2 = new Emprunt();
            $e2->setLivre($petitPrince);
            $e2->setEtudiant($u2);
            $e2->setDateEmprunt(new \DateTimeImmutable('-3 days'));
            $e2->setDateRetourPrevue(new \DateTimeImmutable('+12 days'));
            $manager->persist($e2);

            // 3. Emprunt déjà retourné
            $e3 = new Emprunt();
            $e3->setLivre($laPeste);
            $e3->setEtudiant($u1);
            $e3->setDateEmprunt(new \DateTimeImmutable('-40 days'));
            $e3->setDateRetourPrevue(new \DateTimeImmutable('-25 days'));
            $e3->setDateRetourEffective(new \DateTimeImmutable('-30 days'));
            $manager->persist($e3);

            // 4. Réservation active (expire dans 20 h)
            $r = new Reservation();
            $r->setLivre($sapiens);
            $r->setEtudiant($u2);
            $r->setDateReservation(new \DateTimeImmutable('-4 hours'));
            $r->setDateExpiration(new \DateTimeImmutable('+20 hours'));
            $r->setStatut('active');
            $manager->persist($r);

            $manager->flush();
        }
    }
}