<?php

declare(strict_types=1);

namespace CustomContact\Form;

use CustomContact\CustomContact;
use CustomContact\Model\CustomContactQuery;
use CustomContact\Service\RecipientResolver;
use Propel\Runtime\ActiveQuery\Criteria;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Thelia\Core\Translation\Translator;
use Thelia\Form\BaseForm;

class CustomContactForm extends BaseForm
{
    protected function buildForm(): void
    {
        $codeHelp = $this->trans('Only letters, digits, - and _ are allowed');

        $this->formBuilder
            ->add('id', HiddenType::class, [
                'label' => $this->trans('The form ID'),
            ])
            ->add('title', TextType::class, [
                'required' => true,
                'constraints' => [new NotBlank()],
                'label' => $this->trans('Title'),
            ])
            ->add('code', TextType::class, [
                'required' => true,
                'constraints' => [
                    new NotBlank(),
                    new Regex('/^[A-Za-z0-9_-]+$/', $codeHelp),
                    new Callback($this->checkUnicity(...)),
                ],
                'label' => $this->trans('Code'),
                'label_attr' => ['help' => $codeHelp],
            ])
            ->add('field_configuration', TextareaType::class, [
                'required' => true,
                'constraints' => [new Callback($this->checkFieldConfiguration(...))],
                'label' => $this->trans('Field configuration'),
            ])
            ->add('receiver_email', TextType::class, [
                'required' => true,
                'constraints' => [new NotBlank(), new Callback($this->checkReceiverEmails(...))],
                'label' => $this->trans('Receiver emails'),
                'label_attr' => [
                    'help' => $this->trans('One or several email addresses, separated by commas'),
                ],
            ])
            ->add('return_url', TextType::class, [
                'required' => false,
                'label' => $this->trans('Return url'),
            ])
            ->add('success_message', TextareaType::class, [
                'required' => false,
                'label' => $this->trans('Success message'),
            ]);
    }

    public function checkUnicity(?string $value, ExecutionContextInterface $context): void
    {
        $data = $context->getRoot()->getData();
        $formId = (int) ($data['id'] ?? 0);

        $count = CustomContactQuery::create()
            ->filterByCode($value)
            ->filterById($formId, Criteria::NOT_EQUAL)
            ->count();

        if ($count > 0) {
            $context->addViolation($this->trans(
                'A form with code %code already exists, please use another code.',
                ['%code' => $value]
            ));
        }
    }

    public function checkReceiverEmails(?string $value, ExecutionContextInterface $context): void
    {
        foreach (RecipientResolver::split((string) $value) as $email) {
            $this->checkAddress($email, $context);
        }
    }

    public function checkFieldConfiguration(?string $value, ExecutionContextInterface $context): void
    {
        $fields = json_decode((string) $value, true);

        if (!\is_array($fields)) {
            $context->addViolation($this->trans('The field configuration is not a valid list of fields'));

            return;
        }

        foreach ($fields as $field) {
            if ('select-contact' !== ($field['type'] ?? null)) {
                continue;
            }

            foreach ($field['Liste email contact'] ?? [] as $contact) {
                $email = trim((string) ($contact['email'] ?? ''));

                if ('' !== $email) {
                    $this->checkAddress($email, $context);
                }
            }
        }
    }

    private function checkAddress(string $email, ExecutionContextInterface $context): void
    {
        if (!RecipientResolver::isAddress($email)) {
            $context->addViolation($this->trans('"%email" is not a valid email address', ['%email' => $email]));
        }
    }

    /** @param array<string, mixed> $parameters */
    private function trans(string $id, array $parameters = []): string
    {
        return Translator::getInstance()->trans($id, $parameters, CustomContact::DOMAIN_NAME);
    }
}
