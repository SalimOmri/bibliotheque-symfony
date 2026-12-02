<?php

namespace App\Controller;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AssistantController extends AbstractController
{
    #[Route('/gestion/assistant', name: 'gestion_assistant')]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'ai.agent.catalogue')] AgentInterface $agent
    ): Response {
        set_time_limit(180); // un modèle local peut être lent

        $question = trim((string) $request->request->get('question', ''));
        $reponse = null;
        $erreur = null;

        if ($request->isMethod('POST') && $question !== '') {
            if (!$this->isCsrfTokenValid('assistant', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }

            try {
                $messages = new MessageBag(
                    Message::forSystem($this->construirePrompt($em)),
                    Message::ofUser($question),
                );
                $reponse = $agent->call($messages)->getContent();
            } catch (\Throwable $e) {
                $erreur = "L'agent IA est indisponible (Ollama est-il lancé ? le modèle est-il téléchargé ?) : " . $e->getMessage();
            }
        }

        return $this->render('gestion/assistant.html.twig', [
            'question' => $question,
            'reponse' => $reponse,
            'erreur' => $erreur,
        ]);
    }

    // Calcule les statistiques du catalogue et les met dans le prompt système
    private function construirePrompt(EntityManagerInterface $em): string
    {
        $categories = [];
        foreach ($em->getRepository(Categorie::class)->findAll() as $c) {
            $categories[$c->getLibelle()] = 0;
        }
        $editeurs = [];
        foreach ($em->getRepository(Editeur::class)->findAll() as $e) {
            $editeurs[$e->getNom()] = 0;
        }
        $auteurs = [];
        foreach ($em->getRepository(Auteur::class)->findAll() as $a) {
            $auteurs[$a->getPrenom() . ' ' . $a->getNom()] = 0;
        }

        $livres = $em->getRepository(Livre::class)->findAll();
        $exemplaires = 0;
        $prixTotal = 0;
        $nbPrix = 0;
        $liste = [];

        foreach ($livres as $livre) {
            $categorie = $livre->getCategorie()?->getLibelle() ?? 'Sans catégorie';
            $editeur = $livre->getEditeur()?->getNom() ?? 'Sans éditeur';
            $categories[$categorie] = ($categories[$categorie] ?? 0) + 1;
            $editeurs[$editeur] = ($editeurs[$editeur] ?? 0) + 1;

            $noms = [];
            foreach ($livre->getAuteurs() as $a) {
                $nom = $a->getPrenom() . ' ' . $a->getNom();
                $auteurs[$nom] = ($auteurs[$nom] ?? 0) + 1;
                $noms[] = $nom;
            }

            $exemplaires += (int) $livre->getNbExemplaires();
            if ($livre->getPrix() !== null) {
                $prixTotal += $livre->getPrix();
                $nbPrix++;
            }
            $liste[] = sprintf('- %s (%s, %s, %s)', $livre->getTitre(), $categorie, $editeur, implode(' / ', $noms) ?: 'auteur inconnu');
        }

        arsort($categories);
        arsort($editeurs);
        arsort($auteurs);

        $format = fn (array $t) => implode("\n", array_map(fn ($k, $v) => "- $k : $v livre(s)", array_keys($t), $t));

        return "Tu es l'assistant d'analyse du catalogue d'une bibliothèque universitaire.\n"
            . "Réponds en français, de façon courte et précise, uniquement à partir des données ci-dessous.\n"
            . "Utilise exactement les chiffres fournis. Si l'information n'est pas dans les données, dis-le.\n\n"
            . "STATISTIQUES GÉNÉRALES\n"
            . '- Nombre de titres : ' . count($livres) . "\n"
            . "- Nombre total d'exemplaires : $exemplaires\n"
            . '- Prix moyen : ' . ($nbPrix ? round($prixTotal / $nbPrix, 2) . ' DT' : 'inconnu') . "\n\n"
            . "LIVRES PAR CATÉGORIE (les catégories avec 0 ou 1 livre sont peu couvertes)\n" . $format($categories) . "\n\n"
            . "LIVRES PAR ÉDITEUR\n" . $format($editeurs) . "\n\n"
            . "LIVRES PAR AUTEUR\n" . $format($auteurs) . "\n\n"
            . "LISTE DES LIVRES\n" . implode("\n", $liste);
    }
}