<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Imamx95\Bip\LiveComponent\LiveToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Stock d'un article : chaque LiveAction affiche un toast avec la réponse du composant.
 */
#[AsLiveComponent]
final class StockCounter
{
    use DefaultActionTrait;
    use LiveToastTrait;

    private const LOW_STOCK = 2;

    #[LiveProp]
    public string $reference = 'ART-1188';

    #[LiveProp]
    public int $stock = 3;

    #[LiveAction]
    public function receive(): void
    {
        ++$this->stock;
        $this->toast(Toast::success(sprintf('%s : 1 article reçu', $this->reference))
            ->description(sprintf('Stock : %d', $this->stock))
            ->id('stock'));
    }

    #[LiveAction]
    public function ship(): void
    {
        if (0 === $this->stock) {
            $this->toast(Toast::error('Rupture de stock')
                ->description(sprintf('%s ne peut pas être expédié.', $this->reference))
                ->id('stock'));

            return;
        }

        --$this->stock;
        $toast = $this->stock <= self::LOW_STOCK
            ? Toast::warning(sprintf('Stock bas sur %s', $this->reference))
            : Toast::success(sprintf('%s : 1 article expédié', $this->reference));
        $this->toast($toast->description(sprintf('Stock : %d', $this->stock))
            ->id('stock'));
    }
}
