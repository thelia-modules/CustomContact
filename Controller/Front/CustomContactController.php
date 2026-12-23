<?php

declare(strict_types=1);

namespace CustomContact\Controller\Front;

use CustomContact\CustomContact as CustomContactModule;
use CustomContact\Event\CustomContactEvent;
use CustomContact\Model\CustomContact;
use CustomContact\Model\CustomContactQuery;
use CustomContact\Service\AttachmentValidator;
use CustomContact\Service\SubmissionSanitizer;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Controller\Front\BaseFrontController;
use Thelia\Core\Translation\Translator;
use Thelia\Tools\URL;

#[Route('/custom_contact/{code}', name: 'front_custom_contact_', requirements: ['code' => '[A-Za-z0-9_-]+'])]
class CustomContactController extends BaseFrontController
{
    #[Route('', name: 'view', methods: ['GET'])]
    public function viewAction(string $code, SubmissionSanitizer $sanitizer): Response
    {
        return $this->renderForm($this->findForm($code), $sanitizer);
    }

    #[Route('', name: 'send', methods: ['POST'])]
    public function sendCustomContact(
        EventDispatcherInterface $dispatcher,
        SubmissionSanitizer $sanitizer,
        AttachmentValidator $attachmentValidator,
        Request $request,
        string $code,
    ): Response {
        $successUrl = URL::getInstance()->absoluteUrl('/custom_contact/'.$code.'/success');
        $postedFields = $request->request->all();

        // A bot is told it succeeded, and nothing is sent.
        if ($sanitizer->isBot($postedFields)) {
            return new RedirectResponse($successUrl);
        }

        $customContact = $this->findForm($code);

        // PHP empties both bags when the body is over post_max_size.
        $overflow = [] === $postedFields && [] === $request->files->all() && $request->server->getInt('CONTENT_LENGTH') > 0;
        $refusal = $overflow ? AttachmentValidator::SIZE : $attachmentValidator->validate($request->files->all());

        if (null !== $refusal) {
            return $this->renderForm($customContact, $sanitizer, $postedFields, $this->refusalMessage($refusal), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $fields = $this->fieldsOf($customContact);
        $missing = $sanitizer->missing($fields, $postedFields, $request->files->all());

        if ([] !== $missing) {
            $message = Translator::getInstance()->trans(
                'Please fill in the required fields: %fields',
                ['%fields' => implode(', ', array_map($this->translate(...), $missing))],
                CustomContactModule::DOMAIN_NAME.'.fo.flexy'
            );

            return $this->renderForm($customContact, $sanitizer, $postedFields, $message, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $dispatcher->dispatch(
            new CustomContactEvent(
                $customContact,
                $sanitizer->serialise($postedFields, $fields),
                $request->files->all()
            ),
            CustomContactEvent::SUBMIT
        );

        if ($customContact->getReturnUrl()) {
            return new RedirectResponse(URL::getInstance()->absoluteUrl($customContact->getReturnUrl()));
        }

        return new RedirectResponse($successUrl);
    }

    #[Route('/success', name: 'success', methods: ['GET'])]
    public function success(string $code): Response
    {
        return $this->render('custom_contact/success', [
            'code' => $code,
            'successMessage' => $this->translate((string) $this->findForm($code)->getSuccessMessage()),
        ]);
    }

    /** @param array<array-key, mixed> $postedFields what to give back to the visitor after a refusal */
    private function renderForm(
        CustomContact $customContact,
        SubmissionSanitizer $sanitizer,
        array $postedFields = [],
        ?string $error = null,
        int $status = Response::HTTP_OK,
    ): Response {
        $fields = $this->fieldsOf($customContact);

        return $this->render('custom_contact/form', [
            'title' => $this->translate((string) $customContact->getTitle()),
            'fields' => $fields,
            'labels' => array_map(fn (array $field): string => $this->translate((string) ($field['label'] ?? $field['name'] ?? '')), $fields),
            'values' => array_map(static fn (array $field): array => $sanitizer->values($field, $postedFields), $fields),
            'code' => $customContact->getCode(),
            'error' => $error,
        ], $status);
    }

    /** A text typed by the admin, as translated on the translation screen of the module. */
    private function translate(string $text): string
    {
        return '' === $text ? '' : Translator::getInstance()->trans($text, [], CustomContactModule::DOMAIN_NAME);
    }

    /** @return list<array<string, mixed>> */
    private function fieldsOf(CustomContact $customContact): array
    {
        $fields = json_decode((string) $customContact->getFieldConfiguration(), true);

        return \is_array($fields) ? array_values(array_filter($fields, is_array(...))) : [];
    }

    private function refusalMessage(string $refusal): string
    {
        $message = match ($refusal) {
            AttachmentValidator::TYPE => 'Only PDF, JPG and PNG files are accepted.',
            AttachmentValidator::SIZE => 'The files are too large: %size MB at most per file, %total MB in total.',
            AttachmentValidator::COUNT => 'Too many files: %count at most.',
            AttachmentValidator::TOTAL => 'The files are too large together: %total MB at most.',
            default => 'A file could not be sent, please try again.',
        };

        return Translator::getInstance()->trans(
            $message,
            [
                '%size' => AttachmentValidator::MAX_SIZE / 1024 / 1024,
                '%count' => AttachmentValidator::MAX_FILES,
                '%total' => AttachmentValidator::MAX_TOTAL_SIZE / 1024 / 1024,
            ],
            CustomContactModule::DOMAIN_NAME.'.fo.flexy'
        );
    }

    private function findForm(string $code): CustomContact
    {
        return CustomContactQuery::create()->findOneByCode($code)
            ?? throw new NotFoundHttpException();
    }
}
