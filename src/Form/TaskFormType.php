<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Repository\UserRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Task>
 */
final class TaskFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Workspace $workspace */
        $workspace = $options['workspace'];

        $builder
            ->add('title', TextType::class, [
                'label' => 'Task title',
                'attr' => [
                    'placeholder' => 'e.g. Implement authentication flow',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Add details, acceptance criteria, or context...',
                ],
            ])
            ->add('status', EnumType::class, [
                'class' => TaskStatus::class,
                'choice_label' => static fn (TaskStatus $status): string => $status->label(),
                'label' => 'Status',
            ])
            ->add('priority', EnumType::class, [
                'class' => TaskPriority::class,
                'choice_label' => static fn (TaskPriority $priority): string => $priority->label(),
                'label' => 'Priority',
            ])
            ->add('assignee', EntityType::class, [
                'class' => User::class,
                'label' => 'Assignee',
                'required' => false,
                'placeholder' => 'Unassigned',
                'choice_label' => static fn (User $user): string => sprintf('%s (%s)', $user->getFullName(), $user->getEmail()),
                'query_builder' => static fn (UserRepository $userRepository): QueryBuilder => $userRepository
                    ->createQueryBuilder('u')
                    ->innerJoin('u.memberships', 'm')
                    ->andWhere('m.workspace = :workspace')
                    ->setParameter('workspace', $workspace)
                    ->orderBy('u.fullName', 'ASC'),
            ])
            ->add('dueDate', DateType::class, [
                'label' => 'Due date',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
        ]);
        $resolver->setRequired('workspace');
        $resolver->setAllowedTypes('workspace', Workspace::class);
    }
}
