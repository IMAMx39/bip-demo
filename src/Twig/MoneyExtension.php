<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class MoneyExtension
{
    /** Centimes → « 1 234,50 € ». */
    #[AsTwigFilter('money')]
    public function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', "\u{202F}")."\u{00A0}€";
    }
}
