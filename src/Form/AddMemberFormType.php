<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\WorkspaceRole;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<array{email?: string, role?: WorkspaceRole}>
 */
final class AddMemberFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var bool $allowOwnerRole */
        $allowOwnerRole = $options['allow_owner_role'];

        $choices = $allowOwnerRole
            ? [WorkspaceRole::MEMBER, WorkspaceRole::MANAGER, WorkspaceRole::OWNER]
            : [WorkspaceRole::MEMBER, WorkspaceRole::MANAGER];

        $builder
            ->add('email', EmailType::class, [
                'label' => 'Member email',
                'constraints' => [
                    new Assert\NotBlank(message: 'Please enter the member email address.'),
                    new Assert\Email(message: 'Please enter a valid email address.'),
                ],
                'attr' => [
                    'placeholder' => 'colleague@example.com',
                ],
            ])
            ->add('role', EnumType::class, [
                'class' => WorkspaceRole::class,
                'choices' => $choices,
                'choice_label' => static fn (WorkspaceRole $role): string => $role->label(),
                'label' => 'Role',
                'data' => WorkspaceRole::MEMBER,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'allow_owner_role' => false,
        ]);
        $resolver->setAllowedTypes('allow_owner_role', 'bool');
    }
}
