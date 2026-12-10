<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ClientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClientRepository::class)]
class Client
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120)]
    private ?string $name = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'L\'e-mail est obligatoire.')]
    #[Assert\Email(message: 'Cet e-mail n\'est pas valide.')]
    private ?string $email = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Length(max: 120)]
    private ?string $company = null;

    /** Encours autorisé, en centimes. */
    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'L\'encours autorisé ne peut pas être négatif.')]
    private int $creditLimit = 1_000_000;

    /** @var Collection<int, Quote> */
    #[ORM\OneToMany(targetEntity: Quote::class, mappedBy: 'client', cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'DESC'])]
    private Collection $quotes;

    public function __construct()
    {
        $this->quotes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getCompany(): ?string
    {
        return $this->company;
    }

    public function setCompany(?string $company): static
    {
        $this->company = $company;

        return $this;
    }

    public function getCreditLimit(): int
    {
        return $this->creditLimit;
    }

    public function setCreditLimit(?int $creditLimit): static
    {
        $this->creditLimit = $creditLimit ?? 0;

        return $this;
    }

    /** @return Collection<int, Quote> */
    public function getQuotes(): Collection
    {
        return $this->quotes;
    }

    public function addQuote(Quote $quote): static
    {
        if (!$this->quotes->contains($quote)) {
            $this->quotes->add($quote);
            $quote->setClient($this);
        }

        return $this;
    }

    /** Encours : total des devis acceptés, en centimes. */
    public function getOutstanding(): int
    {
        $total = 0;
        foreach ($this->quotes as $quote) {
            if (QuoteStatus::Accepted === $quote->getStatus()) {
                $total += $quote->getTotal();
            }
        }

        return $total;
    }

    public function isOverCreditLimit(): bool
    {
        return $this->getOutstanding() > $this->creditLimit;
    }

    public function hasAcceptedQuotes(): bool
    {
        return $this->quotes->exists(static fn (int $k, Quote $q): bool => QuoteStatus::Accepted === $q->getStatus());
    }

    public function getDisplayName(): string
    {
        return $this->company ? sprintf('%s (%s)', $this->company, $this->name) : (string) $this->name;
    }
}
