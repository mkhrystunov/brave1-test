<?php

declare(strict_types=1);

namespace App\Tests\Feature\Entity;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserValidationTest extends KernelTestCase
{
    private ValidatorInterface $validator;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->validator = self::getContainer()->get(ValidatorInterface::class);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    #[Test]
    public function validUserPassesValidation(): void
    {
        $user = (new User())
            ->setLogin('login')
            ->setPhone('12345678')
            ->setPassword('pass123')
        ;

        $errors = $this->validator->validate($user);

        $this->assertCount(0, $errors, (string)$errors);
    }

    #[Test]
    #[DataProvider('maxLengthValidationProvider')]
    public function maxLengthValidation(string $field, callable $userFactory, string $expectedPropertyPath): void
    {
        $user = $userFactory();
        $errors = $this->validator->validate($user);

        $this->assertGreaterThan(
            0,
            count($errors),
            "Expected validation errors for field '$field', got none."
        );

        $paths = array_map(fn($error) => $error->getPropertyPath(), iterator_to_array($errors));
        $this->assertContains($expectedPropertyPath, $paths, "Expected error on: $expectedPropertyPath");
    }

    public static function maxLengthValidationProvider(): iterable
    {
        $baseUser = fn() => new User()
            ->setLogin('login')
            ->setPhone('12345678')
            ->setPassword('pass123')
        ;

        yield 'login too long' => [
            'login',
            fn() => ($baseUser())->setLogin('123456789'),
            'login',
        ];

        yield 'phone too long' => [
            'phone',
            fn() => ($baseUser())->setPhone('1234567890'),
            'phone',
        ];

        yield 'password too long' => [
            'password',
            fn() => ($baseUser())->setPassword(''),
            'password',
        ];
    }

    #[Test]
    public function compositeUniqueEntityLoginPass(): void
    {
        $user1 = new User()
            ->setLogin('user1')
            ->setPhone('12345678')
            ->setPassword('pass1')
        ;

        $this->entityManager->persist($user1);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $user2 = new User()
            ->setLogin('user1')
            ->setPhone('12345678')
            ->setPassword('pass1')
        ;

        $errors = $this->validator->validate($user2);

        $this->assertGreaterThan(0, count($errors), 'Expected UniqueEntity violation, got none');

        $messages = array_map(fn($error) => $error->getMessage(), iterator_to_array($errors));
        $this->assertContains('login+pass already exist', $messages);
    }
}
