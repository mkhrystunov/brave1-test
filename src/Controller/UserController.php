<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/v1/api/users')]
#[IsGranted('ROLE_USER')]
final class UserController extends AbstractController
{
    #[Route('/{id:user}', methods: ['GET'])]
    #[IsGranted('USER_ACCESS', subject: 'user')]
    public function get(User $user): JsonResponse
    {
        return $this->json([
            'login' => $user->getLogin(),
            'pass' => $user->getPassword(),
            'phone' => $user->getPhone(),
        ]);
    }

    #[Route('/', methods: ['POST'])]
    #[IsGranted('ROLE_ROOT')]
    public function post(
        Request $request,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        /** @var User $user */
        $user = $serializer->deserialize($request->getContent(), User::class, 'json');

        $errors = $validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return $this->json($errorMessages, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json([
            'id' => $user->getId(),
            'login' => $user->getLogin(),
            'pass' => $user->getPassword(),
            'phone' => $user->getPhone(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id:user}', methods: ['PUT'])]
    #[IsGranted('USER_ACCESS', subject: 'user')]
    public function put(
        User $user,
        Request $request,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $serializer->deserialize(
            $request->getContent(),
            User::class,
            'json',
            [AbstractNormalizer::OBJECT_TO_POPULATE => $user]
        );

        $errors = $validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return $this->json($errorMessages, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();

        return $this->json(['id' => $user->getId()]);
    }

    #[IsGranted('ROLE_ROOT')]
    #[Route('/{id:user}', methods: ['DELETE'])]
    public function delete(User $user, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($user);
        $entityManager->flush();
        return new JsonResponse();
    }
}
