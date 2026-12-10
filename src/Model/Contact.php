<?php

declare(strict_types=1);

namespace App\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class Contact
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'L\'e-mail est obligatoire.')]
    #[Assert\Email(message: 'Cet e-mail n\'est pas valide.')]
    public ?string $email = null;
}
