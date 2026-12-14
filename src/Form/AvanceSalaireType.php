<?php

namespace App\Form;

use App\Entity\AvanceSalaire;
use App\Entity\Employe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AvanceSalaireType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $employeOptions = [
            'class' => Employe::class,
            'choice_label' => function(Employe $emp) {
                return $emp->getNom() . ' ' . $emp->getPrenom();
            },
            'attr' => ['class' => 'form-input']
        ];

        if ($options['locked_employe'] !== null) {
            $employeOptions['choices'] = [$options['locked_employe']];
            $employeOptions['disabled'] = true;
        }

        $builder
            ->add('employe', EntityType::class, $employeOptions)
            ->add('montant', NumberType::class, [
                'attr' => ['class' => 'form-input', 'placeholder' => 'Montant en Ar']
            ])
            ->add('dateDemande', DateType::class, [
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'attr' => ['class' => 'form-input']
            ])
            ->add('motif', TextareaType::class, [
                'required' => false,
                'attr' => ['class' => 'form-input', 'rows' => 3]
            ])
            ->add('moisDeduction', ChoiceType::class, [
                'label' => 'Mois de déduction',
                'choices' => [
                    'Janvier' => 1, 'Février' => 2, 'Mars' => 3, 'Avril' => 4,
                    'Mai' => 5, 'Juin' => 6, 'Juillet' => 7, 'Août' => 8,
                    'Septembre' => 9, 'Octobre' => 10, 'Novembre' => 11, 'Décembre' => 12,
                ],
                'placeholder' => false,
                'attr' => ['class' => 'form-input']
            ])
            ->add('anneeDeduction', NumberType::class, [
                'label' => 'Année de déduction',
                'attr' => ['class' => 'form-input']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AvanceSalaire::class,
            'locked_employe' => null,
        ]);
        $resolver->setAllowedTypes('locked_employe', [Employe::class, 'null']);
    }
}
