<?php

namespace App\Tests\Controller;

use App\Controller\RecommendationController;
use App\Entity\Livre;
use App\Repository\LivreRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\AI\Agent\AgentInterface;

class RecommendationControllerTest extends TestCase
{
    public function testUnknownAndDuplicateBookIdentifiersAreRejected(): void
    {
        $livre = $this->createLivre(12, 'Architecture logicielle');
        $controller = new RecommendationController(
            $this->createStub(LivreRepository::class),
            $this->createStub(AgentInterface::class),
            $this->createStub(LoggerInterface::class),
        );
        $reponse = json_encode([
            'recommendations' => [
                ['id' => 999, 'raison' => 'Ce livre a été inventé.'],
                ['id' => 12, 'raison' => 'Ce livre présente les principes essentiels.'],
                ['id' => 12, 'raison' => 'Cette recommandation est dupliquée.'],
            ],
        ], JSON_THROW_ON_ERROR);

        $method = new \ReflectionMethod($controller, 'extraireRecommandations');
        $recommendations = $method->invoke($controller, $reponse, [$livre]);

        self::assertCount(1, $recommendations);
        self::assertSame($livre, $recommendations[0]['livre']);
        self::assertSame('Ce livre présente les principes essentiels.', $recommendations[0]['raison']);
    }

    public function testAgentFailureReturnsSafeUserMessageAndIsLogged(): void
    {
        $livreRepository = $this->createMock(LivreRepository::class);
        $livreRepository
            ->expects(self::once())
            ->method('findAllForRecommendation')
            ->willReturn([$this->createLivre(12, 'Architecture logicielle')]);

        $agent = $this->createMock(AgentInterface::class);
        $agent
            ->expects(self::once())
            ->method('call')
            ->willThrowException(new \RuntimeException('Connexion Ollama refusée sur le port interne.'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::once())
            ->method('error');

        $controller = new RecommendationController($livreRepository, $agent, $logger);
        $method = new \ReflectionMethod($controller, 'recommander');
        [$recommendations, $erreur] = $method->invoke($controller, 'Un livre sur les logiciels');

        self::assertSame([], $recommendations);
        self::assertSame(
            "L'agent de recommandation est momentanément indisponible. Veuillez réessayer plus tard.",
            $erreur,
        );
        self::assertStringNotContainsString('port interne', $erreur);
    }

    private function createLivre(int $id, string $titre): Livre
    {
        $livre = (new Livre())
            ->setTitre($titre)
            ->setIsbn('9780000000000')
            ->setNbexemplaires(1);

        $idProperty = new \ReflectionProperty(Livre::class, 'id');
        $idProperty->setValue($livre, $id);

        return $livre;
    }
}
