<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\QuoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: QuoteRepository::class)]
class Quote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $number;

    #[ORM\ManyToOne(inversedBy: 'quotes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Client $client = null;

    #[ORM\Column(length: 16, enumType: QuoteStatus::class)]
    private QuoteStatus $status = QuoteStatus::Draft;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $decidedAt = null;

    /** @var Collection<int, QuoteLine> */
    #[ORM\OneToMany(targetEntity: QuoteLine::class, mappedBy: 'quote', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $lines;

    public function __construct(string $number, Client $client)
    {
        $this->number = $number;
        $this->createdAt = new \DateTimeImmutable();
        $this->lines = new ArrayCollection();
        $client->addQuote($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(Client $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function getStatus(): QuoteStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getDecidedAt(): ?\DateTimeImmutable
    {
        return $this->decidedAt;
    }

    /** @return Collection<int, QuoteLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(QuoteLine $line): static
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setQuote($this);
        }

        return $this;
    }

    public function removeLine(QuoteLine $line): static
    {
        $this->lines->removeElement($line);

        return $this;
    }

    /** Total TTC en centimes. */
    public function getTotal(): int
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $line->getTotal();
        }

        return $total;
    }

    public function isEditable(): bool
    {
        return QuoteStatus::Draft === $this->status;
    }

    public function send(\DateTimeImmutable $at = new \DateTimeImmutable()): void
    {
        if (QuoteStatus::Draft !== $this->status) {
            throw new \DomainException('Seul un brouillon peut être envoyé.');
        }
        if ($this->lines->isEmpty()) {
            throw new \DomainException('Ajoutez au moins une ligne avant d\'envoyer le devis.');
        }
        $this->status = QuoteStatus::Sent;
        $this->sentAt = $at;
    }

    public function accept(\DateTimeImmutable $at = new \DateTimeImmutable()): void
    {
        $this->decide(QuoteStatus::Accepted, $at);
    }

    public function refuse(\DateTimeImmutable $at = new \DateTimeImmutable()): void
    {
        $this->decide(QuoteStatus::Refused, $at);
    }

    public function duplicate(string $number): self
    {
        $copy = new self($number, $this->client ?? throw new \LogicException('Devis sans client.'));
        foreach ($this->lines as $line) {
            $copy->addLine(new QuoteLine($line->getLabel(), $line->getQuantity(), $line->getUnitPrice()));
        }

        return $copy;
    }

    private function decide(QuoteStatus $status, \DateTimeImmutable $at): void
    {
        if (QuoteStatus::Sent !== $this->status) {
            throw new \DomainException('Seul un devis envoyé peut être accepté ou refusé.');
        }
        $this->status = $status;
        $this->decidedAt = $at;
    }
}
