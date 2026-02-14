<?php

declare(strict_types=1);

namespace App\Tests\Feature\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use PHPUnit\Framework\Attributes\Test;

class UserControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;
    private JWTTokenManagerInterface $jwtManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->jwtManager = self::getContainer()->get(JWTTokenManagerInterface::class);
    }

    private function getAuthHeaders(User $user): array
    {
        $token = $this->jwtManager->create($user);
        return [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ];
    }

    #[Test]
    public function getReturnsUserData(): void
    {
        $user = new User()
            ->setLogin('testuser')
            ->setPhone('12345678')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('testpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->client->request(
            'GET',
            '/v1/api/users/' . $user->getId(),
            [],
            [],
            $this->getAuthHeaders($user)
        );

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
    public function getUserCannotAccessOtherUsersData(): void
    {
        $user1 = new User()
            ->setLogin('user1')
            ->setPhone('11111111')
            ->setPassword('pass1')
        ;

        $user2 = new User()
            ->setLogin('user2')
            ->setPhone('22222222')
            ->setPassword('pass2')
        ;

        $this->entityManager->persist($user1);
        $this->entityManager->persist($user2);
        $this->entityManager->flush();

        // User1 tries to access User2's data
        $this->client->request(
            'GET',
            '/v1/api/users/' . $user2->getId(),
            [],
            [],
            $this->getAuthHeaders($user1)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    #[Test]
    public function getReturnsNotFoundForNonExistentUser(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

        $this->client->request(
            'GET',
            '/v1/api/users/999999',
            [],
            [],
            $this->getAuthHeaders($authUser)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    #[Test]
    public function postCreatesNewUser(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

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
            $this->getAuthHeaders($authUser),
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
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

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
            $this->getAuthHeaders($authUser),
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertIsArray($responseData);
    }

    #[Test]
    public function postReturnsValidationErrorForMissingLogin(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

        $userData = [
            'phone' => '12345678',
            'password' => 'pass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            $this->getAuthHeaders($authUser),
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function postReturnsValidationErrorForMissingPassword(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

        $userData = [
            'login' => 'testuser',
            'phone' => '12345678',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            $this->getAuthHeaders($authUser),
            json_encode($userData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function postReturnsValidationErrorForDuplicateLoginAndPassword(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

        $existingUser = new User()
            ->setLogin('dupuser')
            ->setPhone('22222222')
            ->setPassword('duppass')
        ;

        $this->entityManager->persist($existingUser);
        $this->entityManager->flush();

        $userData = [
            'login' => 'dupuser',
            'phone' => '33333333',
            'password' => 'duppass',
        ];

        $this->client->request(
            'POST',
            '/v1/api/users/',
            [],
            [],
            $this->getAuthHeaders($authUser),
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
            $this->getAuthHeaders($user),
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
    public function putUserCannotUpdateOtherUsersData(): void
    {
        $user1 = new User()
            ->setLogin('user1')
            ->setPhone('11111111')
            ->setPassword('pass1')
        ;

        $user2 = new User()
            ->setLogin('user2')
            ->setPhone('22222222')
            ->setPassword('pass2')
        ;

        $this->entityManager->persist($user1);
        $this->entityManager->persist($user2);
        $this->entityManager->flush();

        $updatedData = [
            'login' => 'hacked',
            'phone' => '99999999',
            'password' => 'hacked',
        ];

        // User1 tries to update User2's data
        $this->client->request(
            'PUT',
            '/v1/api/users/' . $user2->getId(),
            [],
            [],
            $this->getAuthHeaders($user1),
            json_encode($updatedData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    #[Test]
    public function putRootCanUpdateOtherUsersData(): void
    {
        $rootUser = new User()
            ->setLogin('root')
            ->setPhone('00000000')
            ->setPassword('rootpass')
            ->setRoles(['ROLE_ROOT'])
        ;

        $regularUser = new User()
            ->setLogin('regular')
            ->setPhone('11111111')
            ->setPassword('pass1')
        ;

        $this->entityManager->persist($rootUser);
        $this->entityManager->persist($regularUser);
        $this->entityManager->flush();
        $regularUserId = $regularUser->getId();

        $updatedData = [
            'login' => 'updated',
            'phone' => '99999999',
            'password' => 'newpass',
        ];

        // Root user updates regular user's data
        $this->client->request(
            'PUT',
            '/v1/api/users/' . $regularUserId,
            [],
            [],
            $this->getAuthHeaders($rootUser),
            json_encode($updatedData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($regularUserId, $responseData['id']);

        $this->entityManager->clear();
        $updatedUser = $this->entityManager->find(User::class, $regularUserId);
        $this->assertEquals('updated', $updatedUser->getLogin());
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
            $this->getAuthHeaders($user),
            json_encode($invalidData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    #[Test]
    public function putReturnsNotFoundForNonExistentUser(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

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
            $this->getAuthHeaders($authUser),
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
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('delpass')
        ;

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $userId = $user->getId();

        $this->client->request(
            'DELETE',
            '/v1/api/users/' . $userId,
            [],
            [],
            $this->getAuthHeaders($user)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $this->entityManager->clear();
        $deletedUser = $this->entityManager->find(User::class, $userId);
        $this->assertNull($deletedUser);
    }

    #[Test]
    public function deleteReturnsNotFoundForNonExistentUser(): void
    {
        $authUser = new User()
            ->setLogin('authuser')
            ->setPhone('11111111')
            ->setPassword('authpass')
        ;

        $this->entityManager->persist($authUser);
        $this->entityManager->flush();

        $this->client->request(
            'DELETE',
            '/v1/api/users/999999',
            [],
            [],
            $this->getAuthHeaders($authUser)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
