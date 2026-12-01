<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractType<array<string, mixed>>
 */
class ChangePasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Current password',
                'mapped' => false,
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [
                    new NotBlank(message: 'Please enter your current password.'),
                    new UserPassword(message: 'Your current password is incorrect.'),
                ],
            ])
            ->add('newPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'The new password fields must match.',
                'first_options' => [
                    'label' => 'New password',
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'placeholder' => 'At least 8 characters',
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirm new password',
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'placeholder' => 'Repeat your new password',
                    ],
                ],
                'constraints' => [
                    new NotBlank(message: 'Please enter a new password.'),
                    new Length(
                        min: 8,
                        max: 4096,
                        minMessage: 'Your new password should be at least {{ limit }} characters.',
                    ),
                ],
            ]);
    }
}
