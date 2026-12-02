<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $comptes = [
            ['agent@biblio.tn', 'Ben Salah', 'Mohamed', 'ROLE_AGENT', 'agent123'],
            ['etudiant1@biblio.tn', 'Trabelsi', 'Amine', 'ROLE_ETUDIANT', 'etu123'],
            ['etudiant2@biblio.tn', 'Gharbi', 'Sarra', 'ROLE_ETUDIANT', 'etu123'],
        ];

        foreach ($comptes as [$email, $nom, $prenom, $role, $mdp]) {
            $user = new User();
            $user->setEmail($email);
            $user->setNom($nom);
            $user->setPrenom($prenom);
            $user->setRoles([$role]);
            $user->setPassword($this->hasher->hashPassword($user, $mdp));
            $manager->persist($user);
        }

        $manager->flush();
    }
}