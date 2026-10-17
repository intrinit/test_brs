<?php

namespace App\Entity;

use App\Repository\NoteRepository;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: NoteRepository::class)]
#[ORM\Table(name: 'note')]
#[OA\Schema(schema: 'Note', description: 'Заметка')]
class Note
{

    /**
     * @var int|null
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[OA\Property(description: 'ID заметки', example: 1)]
    private ?int $id = null;


    /**
     * @var string|null
     */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Заголовок не может быть пустым')]
    #[Assert\Length(max: 255, maxMessage: 'Заголовок не должен превышать {{ limit }} символов')]
    #[OA\Property(description: 'Заголовок', example: 'Купить молоко')]
    private ?string $title = null;

    /**
     * @var string|null
     */
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Текст заметки не может быть пустым')]
    #[Assert\Length(max: 10000, maxMessage: 'Текст не должен превышать {{ limit }} символов')]
    #[OA\Property(description: 'Текст заметки', example: 'Не забыть проверить срок годности')]
    private ?string $content = null;

    /**
     * @var DateTimeImmutable|null
     */
    #[ORM\Column]
    #[OA\Property(description: 'Дата создания', type: 'string', format: 'date-time')]
    private ?DateTimeImmutable $createdAt = null;

    /**
     * @var DateTimeImmutable|null
     */
    #[ORM\Column]
    #[OA\Property(description: 'Дата обновления', type: 'string', format: 'date-time')]
    private ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = new DateTimeImmutable();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getContent(): ?string
    {
        return $this->content;
    }

    /**
     * @param string $content
     * @return $this
     */
    public function setContent(string $content): static
    {
        $this->content = $content;
        return $this;
    }

    /**
     * @return DateTimeImmutable|null
     */
    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return DateTimeImmutable|null
     */
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return $this
     */
    public function touch(): static
    {
        $this->updatedAt = new DateTimeImmutable();
        return $this;
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'createdAt' => $this->createdAt?->format(DateTimeInterface::ATOM),
            'updatedAt' => $this->updatedAt?->format(DateTimeInterface::ATOM),
        ];
    }
}
