<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $user = new User()
            ->setLogin('user1')
            ->setPhone('12345678')
            ->setPassword('pass1')
        ;

        $manager->persist($user);

        $manager->flush();
    }
}
