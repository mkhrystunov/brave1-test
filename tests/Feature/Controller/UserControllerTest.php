<?php

declare(strict_types=1);

namespace App\Tests\Feature\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use PHPUnit\Framework\Attributes\Test;

class UserControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    #[Test]
    public function getReturnsUserData(): void
    {
        $user = new User()
            ->setLogin('testuser')
            ->setPhone('12345678')
            ->setPassword('testpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->client->request('GET', '/v1/api/users/' . $user->getId());

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('login', $responseData);
        $this->assertArrayHasKey('pass', $responseData);
        $this->assertArrayHasKey('phone', $responseData);
        $this->assertEquals('testuser', $responseData['login']);
        $this->assertEquals('testpass', $responseData['pass']);
        $this->assertEquals('12345678', $responseData['phone']);
    }

    #[Test]
    public function getReturnsNotFoundForNonExistentUser(): void
    {
        $this->client->request('GET', '/v1/api/users/999999');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    #[Test]
    public function postCreatesNewUser(): void
    {
        $userData = [
            'login' => 'newuser',
            'phone' => '87654321',
            'password' => 'newpass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertArrayHasKey('login', $responseData);
        $this->assertArrayHasKey('pass', $responseData);
        $this->assertArrayHasKey('phone', $responseData);
        $this->assertEquals('newuser', $responseData['login']);
        $this->assertEquals('newpass', $responseData['pass']);
        $this->assertEquals('87654321', $responseData['phone']);

        $userId = $responseData['id'];
        $user = $this->entityManager->find(User::class, $userId);
        $this->assertNotNull($user);
        $this->assertEquals('newuser', $user->getLogin());
    }

    #[Test]
    public function postReturnsValidationErrorForInvalidData(): void
    {
        $userData = [
            'login' => '123456789', // Too long (max 8)
            'phone' => '12345678',
            'password' => 'pass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertIsArray($responseData);
    }

    #[Test]
    public function postReturnsValidationErrorForMissingLogin(): void
    {
        $userData = [
            'phone' => '12345678',
            'password' => 'pass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function postReturnsValidationErrorForMissingPassword(): void
    {
        $userData = [
            'login' => 'testuser',
            'phone' => '12345678',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function postReturnsValidationErrorForDuplicateLoginAndPassword(): void
    {
        $existingUser = new User()
            ->setLogin('dupuser')
            ->setPhone('11111111')
            ->setPassword('duppass')
        ;

        $this->entityManager->persist($existingUser);
        $this->entityManager->flush();

        $userData = [
            'login' => 'dupuser',
            'phone' => '22222222',
            'password' => 'duppass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function putUpdatesExistingUser(): void
    {
        $user = new User()
            ->setLogin('oldlogin')
            ->setPhone('11111111')
            ->setPassword('oldpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $userId = $user->getId();

        $updatedData = [
            'login' => 'newlogin',
            'phone' => '99999999',
            'password' => 'newpass',
        ];

        $this->client->request(
            'PUT',
            '/v1/api/users/' . $userId,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($updatedData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($userId, $responseData['id']);

        $this->entityManager->clear();
        $updatedUser = $this->entityManager->find(User::class, $userId);
        $this->assertEquals('newlogin', $updatedUser->getLogin());
        $this->assertEquals('newpass', $updatedUser->getPassword());
        $this->assertEquals('99999999', $updatedUser->getPhone());
    }

    #[Test]
    public function putReturnsValidationErrorForInvalidData(): void
    {
        $user = new User()
            ->setLogin('testuser')
            ->setPhone('12345678')
            ->setPassword('testpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $invalidData = [
            'login' => '123456789', // Too long
            'phone' => '12345678',
            'password' => 'pass',
        ];

        $this->client->request(
            'PUT',
            '/v1/api/users/' . $user->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($invalidData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function putReturnsNotFoundForNonExistentUser(): void
    {
        $updatedData = [
            'login' => 'newlogin',
            'phone' => '99999999',
            'password' => 'newpass',
        ];

        $this->client->request(
            'PUT',
            '/v1/api/users/999999',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($updatedData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    #[Test]
    public function deleteRemovesUser(): void
    {
        $user = new User()
            ->setLogin('deluser')
            ->setPhone('12345678')
            ->setPassword('delpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $userId = $user->getId();

        $this->client->request('DELETE', '/v1/api/users/' . $userId);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $this->entityManager->clear();
        $deletedUser = $this->entityManager->find(User::class, $userId);
        $this->assertNull($deletedUser);
    }

    #[Test]
    public function deleteReturnsNotFoundForNonExistentUser(): void
    {
        $this->client->request('DELETE', '/v1/api/users/999999');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
