<?php

namespace App\Form;

use App\Entity\ParametreRh;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ParametreRhType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('congeParMois', NumberType::class, [
                'label' => 'Jours de congé accordés par mois',
                'scale' => 1,
                'attr' => ['class' => 'form-input', 'step' => '0.1', 'min' => 0]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ParametreRh::class,
        ]);
    }
}
