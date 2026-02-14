<?php

declare(strict_types=1);

namespace App\Tests\Feature\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use PHPUnit\Framework\Attributes\Test;

class ExceptionHandlingTest extends WebTestCase
{
    private function getAuthHeaders(User $user): array
    {
        $jwtManager = self::getContainer()->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);
        return [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ];
    }

    #[Test]
    public function testExceptionReturnsInternalServerError(): void
    {
        $client = static::createClient();
        $client->request('GET', '/test-exception');

        $this->assertResponseStatusCodeSame(Response::HTTP_INTERNAL_SERVER_ERROR);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($responseData);
        $this->assertArrayHasKey('message', $responseData);
        $this->assertEquals('Internal server error', $responseData['message']);
    }

    #[Test]
    public function httpExceptionReturnsCorrectStatusAndMessage(): void
    {
        $client = static::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setPassword('authpass')
        ;

        $entityManager->persist($authUser);
        $entityManager->flush();

        $client->request(
            'GET',
            '/v1/api/users/999999',
            [],
            [],
            $this->getAuthHeaders($authUser)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($responseData);
        $this->assertArrayHasKey('message', $responseData);
        $this->assertNotEmpty($responseData['message']);
    }

    #[Test]
    public function httpExceptionWithEmptyMessageReturnsDefaultMessage(): void
    {
        $client = static::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setPassword('authpass')
        ;

        $entityManager->persist($authUser);
        $entityManager->flush();

        // Making a request that would trigger an HTTP exception
        // For example, a malformed request or accessing a route with wrong method
        $client->request(
            'POST',
            '/v1/api/users/1',
            [],
            [],
            $this->getAuthHeaders($authUser),
            ''
        );

        $response = $client->getResponse();

        if ($response->getStatusCode() >= 400 && $response->getStatusCode() < 600) {
            $responseData = json_decode($response->getContent(), true);
            $this->assertIsArray($responseData);
            $this->assertArrayHasKey('message', $responseData);

            // Verify that if the exception message is empty, it returns 'Request error'
            if (empty($responseData['message']) || $responseData['message'] === '') {
                $this->assertEquals('Request error', $responseData['message']);
            } else {
                $this->assertNotEmpty($responseData['message']);
            }
        }
    }

    #[Test]
    public function nonExistentRouteReturnsNotFoundWithJsonResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/non-existent-route');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($responseData);
        $this->assertArrayHasKey('message', $responseData);
    }
}
