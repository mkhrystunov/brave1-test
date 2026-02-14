<?php

declare(strict_types=1);

namespace App\Controller;

use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

class TestExceptionController extends AbstractController
{
    #[Route('/test-exception', env: 'test')]
    public function exception()
    {
        throw new RuntimeException('Test exception');
    }
}
