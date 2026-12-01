<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Membership;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Form\AddMemberFormType;
use App\Form\WorkspaceFormType;
use App\Repository\MembershipRepository;
use App\Security\Voter\WorkspaceVoter;
use App\Service\WorkspaceContext;
use App\Service\WorkspaceService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class WorkspaceController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
        private readonly WorkspaceService $workspaceService,
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    #[Route('/workspace/settings', name: 'app_workspace_settings', methods: ['GET', 'POST'])]
    public function settings(Request $request): Response
    {
        $workspace = $this->workspaceContext->getActiveWorkspace();
        if ($workspace === null) {
            return $this->render('workspace/settings.html.twig', [
                'workspace' => null,
                'membership' => null,
                'memberships' => [],
                'settingsForm' => null,
                'addMemberForm' => null,
                'availableRoles' => [],
            ]);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        /** @var User $user */
        $user = $this->getUser();
        $membership = $this->membershipRepository->findOneByUserAndWorkspace($user, $workspace);
        $canManageSettings = $this->isGranted(WorkspaceVoter::MANAGE_SETTINGS, $workspace);
        $canManageMembers = $this->isGranted(WorkspaceVoter::MANAGE_MEMBERS, $workspace);

        $settingsForm = null;
        if ($canManageSettings) {
            $settingsForm = $this->createForm(WorkspaceFormType::class, $workspace);
            $settingsForm->handleRequest($request);

            if ($settingsForm->isSubmitted() && $settingsForm->isValid()) {
                $this->workspaceService->updateWorkspace($workspace);
                $this->addFlash('success', 'Workspace settings have been updated.');

                return $this->redirectToRoute('app_workspace_settings');
            }
        }

        $addMemberForm = null;
        if ($canManageMembers) {
            $addMemberForm = $this->createForm(AddMemberFormType::class, null, [
                'action' => $this->generateUrl('app_workspace_member_add', ['id' => $workspace->getId()]),
                'allow_owner_role' => $canManageSettings,
            ]);
        }

        $availableRoles = $canManageSettings
            ? WorkspaceRole::cases()
            : [WorkspaceRole::MANAGER, WorkspaceRole::MEMBER];

        return $this->render('workspace/settings.html.twig', [
            'workspace' => $workspace,
            'membership' => $membership,
            'memberships' => $this->membershipRepository->findByWorkspace($workspace),
            'settingsForm' => $settingsForm,
            'addMemberForm' => $addMemberForm,
            'availableRoles' => $availableRoles,
        ]);
    }

    #[Route('/workspaces/new', name: 'app_workspace_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $workspace = new Workspace();
        $form = $this->createForm(WorkspaceFormType::class, $workspace);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $this->workspaceService->createWorkspace($workspace, $user);
            $this->workspaceContext->setActiveWorkspace($workspace);

            $this->addFlash('success', sprintf('Workspace "%s" has been created.', $workspace->getName()));

            return $this->redirectToRoute('app_project_index');
        }

        return $this->render('workspace/create.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/workspaces/{id}/switch', name: 'app_workspace_switch', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function switchWorkspace(Workspace $workspace, Request $request): Response
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        if (!$this->isCsrfTokenValid('workspace_switch', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->workspaceContext->setActiveWorkspace($workspace);
        $this->addFlash('info', sprintf('Switched to workspace "%s".', $workspace->getName()));

        return $this->redirectToRoute('app_project_index');
    }

    #[Route('/workspaces/{id}/delete', name: 'app_workspace_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Workspace $workspace, Request $request): Response
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE_SETTINGS, $workspace);

        if (!$this->isCsrfTokenValid('workspace_delete_'.$workspace->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = $workspace->getName();
        $this->workspaceService->deleteWorkspace($workspace);
        $this->workspaceContext->clearActiveWorkspace();

        $this->addFlash('success', sprintf('Workspace "%s" has been deleted.', $name));

        return $this->redirectToRoute('app_workspace_settings');
    }

    #[Route('/workspaces/{id}/members', name: 'app_workspace_member_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addMember(Workspace $workspace, Request $request): Response
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE_MEMBERS, $workspace);

        $canAssignOwner = $this->isGranted(WorkspaceVoter::MANAGE_SETTINGS, $workspace);
        $form = $this->createForm(AddMemberFormType::class, null, [
            'allow_owner_role' => $canAssignOwner,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{email: string, role: WorkspaceRole} $data */
            $data = $form->getData();
            /** @var User $actor */
            $actor = $this->getUser();

            try {
                $membership = $this->workspaceService->addMemberByEmail(
                    $workspace,
                    $data['email'],
                    $data['role'],
                    $actor,
                );
                $this->addFlash(
                    'success',
                    sprintf('%s has been added as %s.', $membership->getUser()->getFullName(), $membership->getRole()->label()),
                );
            } catch (\DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        } else {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }
        }

        return $this->redirectToRoute('app_workspace_settings');
    }

    #[Route(
        '/workspaces/{id}/members/{membershipId}/role',
        name: 'app_workspace_member_role',
        requirements: ['id' => '\d+', 'membershipId' => '\d+'],
        methods: ['POST'],
    )]
    public function updateMemberRole(
        Workspace $workspace,
        #[MapEntity(id: 'membershipId')] Membership $membership,
        Request $request,
    ): Response {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE_MEMBERS, $workspace);

        if ($membership->getWorkspace()->getId() !== $workspace->getId()) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('member_role_'.$membership->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $role = WorkspaceRole::tryFrom($request->request->getString('role'));
        if ($role === null) {
            $this->addFlash('error', 'Invalid role selected.');

            return $this->redirectToRoute('app_workspace_settings');
        }

        /** @var User $actor */
        $actor = $this->getUser();

        try {
            $this->workspaceService->updateMemberRole($membership, $role, $actor);
            $this->addFlash(
                'success',
                sprintf('Updated role for %s to %s.', $membership->getUser()->getFullName(), $role->label()),
            );
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_workspace_settings');
    }

    #[Route(
        '/workspaces/{id}/members/{membershipId}/remove',
        name: 'app_workspace_member_remove',
        requirements: ['id' => '\d+', 'membershipId' => '\d+'],
        methods: ['POST'],
    )]
    public function removeMember(
        Workspace $workspace,
        #[MapEntity(id: 'membershipId')] Membership $membership,
        Request $request,
    ): Response {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE_MEMBERS, $workspace);

        if ($membership->getWorkspace()->getId() !== $workspace->getId()) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('member_remove_'.$membership->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        /** @var User $actor */
        $actor = $this->getUser();
        $removedUserName = $membership->getUser()->getFullName();

        try {
            $this->workspaceService->removeMember($membership, $actor);
            $this->addFlash('success', sprintf('%s has been removed from the workspace.', $removedUserName));
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_workspace_settings');
    }
}
