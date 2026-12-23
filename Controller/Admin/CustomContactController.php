<?php

declare(strict_types=1);

namespace CustomContact\Controller\Admin;

use CustomContact\CustomContact as CustomContactModule;
use CustomContact\Form\CustomContactForm;
use CustomContact\Model\CustomContact;
use CustomContact\Model\CustomContactQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\HttpFoundation\Session\Session;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Translation\Translator;
use Thelia\Form\BaseForm;
use Thelia\Form\Exception\FormValidationException;
use Thelia\Tools\TokenProvider;
use Thelia\Tools\URL;

#[Route('/admin/custom_contact', name: 'custom_contact')]
class CustomContactController extends BaseAdminController
{
    #[Route('', name: '_create_view', methods: ['GET'])]
    public function createView(): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'CustomContact', AccessManager::VIEW)) {
            return $response;
        }

        return $this->renderForm(new CustomContact(), $this->createForm(CustomContactForm::getName(), data: [
            'field_configuration' => '[]',
        ]));
    }

    #[Route('/{id}', name: '_update_view', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function updateView(int $id): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'CustomContact', AccessManager::VIEW)) {
            return $response;
        }

        $customContact = CustomContactQuery::create()->findPk($id);

        if (null === $customContact) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return $this->renderForm($customContact, $this->createForm(CustomContactForm::getName(), data: [
            'id' => $customContact->getId(),
            'title' => $customContact->getTitle(),
            'code' => $customContact->getCode(),
            'field_configuration' => $customContact->getFieldConfiguration() ?: '[]',
            'receiver_email' => $customContact->getEmail(),
            'return_url' => $customContact->getReturnUrl(),
            'success_message' => $customContact->getSuccessMessage(),
        ]));
    }

    #[Route('', name: '_create_action', methods: ['POST'])]
    public function createAction(): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'CustomContact', AccessManager::CREATE)) {
            return $response;
        }

        return $this->saveCustomContact(new CustomContact());
    }

    #[Route('/{id}', name: '_update_action', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateAction(int $id): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'CustomContact', AccessManager::UPDATE)) {
            return $response;
        }

        $customContact = CustomContactQuery::create()->findPk($id);

        if (null === $customContact) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return $this->saveCustomContact($customContact);
    }

    #[Route('/{id}/delete', name: '_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteCustomContact(int $id, Request $request, TokenProvider $tokenProvider): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'CustomContact', AccessManager::DELETE)) {
            return $response;
        }

        $tokenProvider->checkRequestToken($request);

        $customContact = CustomContactQuery::create()->findPk($id);

        if (null !== $customContact) {
            $customContact->delete();

            $this->adminLogAppend('custom_contact', AccessManager::DELETE, \sprintf('Custom contact form %d deleted', $id), $id);
            $this->flash('success', 'Form deleted');
        }

        return $this->generateRedirect($this->moduleUrl());
    }

    private function saveCustomContact(CustomContact $customContact): Response
    {
        $form = $this->createForm(CustomContactForm::getName());

        try {
            $data = $this->validateForm($form, 'POST')->getData();

            $customContact
                ->setTitle($data['title'])
                ->setCode($data['code'])
                ->setFieldConfiguration($data['field_configuration'])
                ->setEmail($data['receiver_email'])
                ->setReturnUrl($data['return_url'] ?? '')
                ->setSuccessMessage($data['success_message'] ?? '')
                ->save();

            $this->adminLogAppend('custom_contact', AccessManager::UPDATE, \sprintf('Custom contact form %d saved', $customContact->getId()), $customContact->getId());
            $this->flash('success', 'Form saved');

            return $this->generateRedirect($this->moduleUrl());
        } catch (FormValidationException $exception) {
            $errorMessage = $this->createStandardFormValidationErrorMessage($exception);
        } catch (\Exception $exception) {
            $errorMessage = $exception->getMessage();
        }

        $form->setErrorMessage($errorMessage);

        return $this->renderForm($customContact, $form);
    }

    private function renderForm(CustomContact $customContact, BaseForm $form): Response
    {
        $translator = Translator::getInstance();

        return $this->render('CustomContact/form', [
            'pageTitle' => $customContact->isNew()
                ? $translator->trans('Add a new form', [], CustomContactModule::DOMAIN_NAME)
                : $translator->trans('Update ', [], CustomContactModule::DOMAIN_NAME).' "'.$customContact->getTitle().'"',
            'form' => $form->createView()->getView(),
            'form_error_message' => $form->hasError() ? $form->getErrorMessage() : null,
            'save_url' => URL::getInstance()->absoluteUrl('/admin/custom_contact'.($customContact->isNew() ? '' : '/'.$customContact->getId())),
            'module_url' => $this->moduleUrl(),
        ]);
    }

    private function flash(string $type, string $message): void
    {
        /** @var Session $session */
        $session = $this->getSession();
        $session->getFlashBag()->add($type, Translator::getInstance()->trans($message, [], CustomContactModule::DOMAIN_NAME));
    }

    private function moduleUrl(): string
    {
        return URL::getInstance()->absoluteUrl('/admin/module/CustomContact');
    }
}
