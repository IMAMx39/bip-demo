<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\QuoteLine;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class QuoteLineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, ['label' => 'Libellé', 'required' => false, 'attr' => ['placeholder' => 'Ex. : Écran 27 pouces']])
            ->add('quantity', IntegerType::class, ['label' => 'Qté', 'required' => false])
            ->add('unitPrice', MoneyType::class, [
                'label' => 'Prix unitaire (€)',
                'currency' => false,
                'divisor' => 100,
                'input' => 'integer',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => QuoteLine::class]);
    }
}
