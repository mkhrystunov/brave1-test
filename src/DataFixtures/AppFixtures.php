<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $root = new User()
            ->setLogin('root')
            ->setPhone('12345678')
            ->setRoles(['ROLE_ROOT'])
            ->setPassword('pass')
        ;

        $manager->persist($root);

        $regular = new User()
            ->setLogin('regular')
            ->setPhone('98765432')
            ->setPassword('pass')
        ;

        $manager->persist($regular);

        $manager->flush();
    }
}
