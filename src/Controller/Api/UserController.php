<?php

namespace App\Controller\Api;

use App\Dto\UserDto;
use App\Exception\UserRegistrationException;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route(path: '/api/user')]
class UserController extends AbstractController
{
    private UserService $userService;
    private ValidatorInterface $validator;

    public function __construct(UserService $userService, ValidatorInterface $validator)
    {
        $this->userService = $userService;
        $this->validator = $validator;
    }

    #[Route(methods: ['POST'])]
    public function addUser(#[MapRequestPayload] UserDto $userDto): JsonResponse
    {
        $errors = $this->validator->validate($userDto);
        if (count($errors) > 0) {
            $messages = [];

            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }

            return $this->json([
                'status' => 'Validation error',
                'errors' => $messages
            ], 400);
        }

        try {
            $user = $this->userService->createUser($userDto);
        } catch (UserRegistrationException $e) {

            return $this->json([
                'status' => 'Error',
                'errors' => $e->getMessage()
            ], 400);
        }

        return $this->json([
            'status' => 'User created',
            'id' => $user->getId()
        ], 201);
    }

    #[Route(methods: ['GET'])]
    public function getUsers(Request $request, SerializerInterface $serializer): Response
    {
        $users = $this->userService->getUsers();
        if (!$users) {

            return $this->json(['errors' => 'No user found in the database'], 404);
        }

        return $this->formatResponse($users, $request, $serializer);
    }

    #[Route(path: '/{id}', methods: ['GET'])]
    public function getSingleUser(int $id, Request $request, SerializerInterface $serializer): Response
    {
        $user = $this->userService->getUser($id);
        if (!$user) {

            return $this->json(['errors' => 'User not found'], 404);
        }

        return $this->formatResponse([$user], $request, $serializer);
    }

    private function formatResponse(array $data, Request $request, SerializerInterface $serializer): Response
    {
        $format = $request->query->get('format', $request->getPreferredFormat());
        $context = [AbstractNormalizer::GROUPS => ['user:read']];

        try {
            if ($format === 'yaml') {
                $yaml = $serializer->serialize($data, 'yaml', $context);

                return new Response($yaml, 200, ['Content-Type' => 'application/x-yaml']);
            }

            $json = $serializer->serialize($data, 'json', $context);

            return new Response($json, 200, ['Content-Type' => 'application/json']);

        } catch (ExceptionInterface $e) {
            $error = [
                'error' => 'Serialization failed',
                'message' => $e->getMessage()
            ];
            $jsonError = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            return new Response($jsonError, 500, ['Content-Type' => 'application/json']);
        }
    }
}
