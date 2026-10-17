<?php

namespace App\Controller\Api;

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'Notes', description: 'Операции с заметками')]
#[Route('/api/notes', name: 'api_note_')]
class NoteController extends AbstractController
{
    /**
     * @param EntityManagerInterface $em
     * @param NoteRepository $notes
     * @param ValidatorInterface $validator
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly NoteRepository $notes,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @return JsonResponse
     */
    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(summary: 'Список всех заметок')]
    #[OA\Response(
        response: 200,
        description: 'Список заметок',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Note'))
    )]
    public function list(): JsonResponse
    {
        $items = array_map(
            static fn (Note $note) => $note->toArray(),
            $this->notes->findBy([], ['updatedAt' => 'DESC'])
        );

        return $this->json($items);
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(summary: 'Просмотр одной заметки')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Заметка', content: new OA\JsonContent(ref: '#/components/schemas/Note'))]
    #[OA\Response(response: 404, description: 'Заметка не найдена')]
    public function show(int $id): JsonResponse
    {
        $note = $this->notes->find($id);
        if (!$note) {
            return $this->json(['error' => 'Заметка не найдена'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($note->toArray());
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(summary: 'Создание заметки')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['title', 'content'],
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Купить молоко'),
                new OA\Property(property: 'content', type: 'string', example: 'Не забыть проверить срок годности'),
            ]
        )
    )]
    #[OA\Response(response: 201, description: 'Заметка создана', content: new OA\JsonContent(ref: '#/components/schemas/Note'))]
    #[OA\Response(response: 400, description: 'Ошибка валидации')]
    public function create(Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $note = (new Note())
            ->setTitle($data['title'] ?? '')
            ->setContent($data['content'] ?? '');

        if ($response = $this->validate($note)) {
            return $response;
        }

        $this->em->persist($note);
        $this->em->flush();

        return $this->json($note->toArray(), Response::HTTP_CREATED);
    }

    /**
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[OA\Put(summary: 'Редактирование заметки')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Новый заголовок'),
                new OA\Property(property: 'content', type: 'string', example: 'Новый текст'),
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Заметка обновлена', content: new OA\JsonContent(ref: '#/components/schemas/Note'))]
    #[OA\Response(response: 400, description: 'Ошибка валидации')]
    #[OA\Response(response: 404, description: 'Заметка не найдена')]
    public function update(int $id, Request $request): JsonResponse
    {
        $note = $this->notes->find($id);
        if (!$note) {
            return $this->json(['error' => 'Заметка не найдена'], Response::HTTP_NOT_FOUND);
        }

        $data = $this->decodeJson($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $note
            ->setTitle($data['title'] ?? $note->getTitle())
            ->setContent($data['content'] ?? $note->getContent())
            ->touch();

        if ($response = $this->validate($note)) {
            return $response;
        }

        $this->em->flush();

        return $this->json($note->toArray());
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(summary: 'Удаление заметки')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Заметка удалена')]
    #[OA\Response(response: 404, description: 'Заметка не найдена')]
    public function delete(int $id): JsonResponse
    {
        $note = $this->notes->find($id);
        if (!$note) {
            return $this->json(['error' => 'Заметка не найдена'], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($note);
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @param Request $request
     * @return array|JsonResponse
     */
    private function decodeJson(Request $request): array|JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['error' => 'Тело запроса должно быть валидным JSON'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($data)) {
            return $this->json(['error' => 'Тело запроса должно быть JSON-объектом'], Response::HTTP_BAD_REQUEST);
        }

        return $data;
    }

    /**
     * @param Note $note
     * @return JsonResponse|null
     */
    private function validate(Note $note): ?JsonResponse
    {
        $errors = $this->validator->validate($note);
        if (count($errors) === 0) {
            return null;
        }

        return $this->json(
            ['errors' => $this->formatErrors($errors)],
            Response::HTTP_BAD_REQUEST
        );
    }

    /**
     * @param ConstraintViolationListInterface $errors
     * @return array
     */
    private function formatErrors(ConstraintViolationListInterface $errors): array
    {
        $result = [];
        foreach ($errors as $error) {
            $result[$error->getPropertyPath()][] = $error->getMessage();
        }

        return $result;
    }
}
