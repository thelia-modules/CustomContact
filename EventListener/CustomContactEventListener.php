<?php

declare(strict_types=1);

namespace CustomContact\EventListener;

use CustomContact\CustomContact;
use CustomContact\Event\CustomContactEvent;
use CustomContact\Service\RecipientResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Thelia\Mailer\MailerFactory;
use Thelia\Model\ConfigQuery;

class CustomContactEventListener implements EventSubscriberInterface
{
    public function __construct(
        protected MailerFactory $mailer,
        private readonly RecipientResolver $recipientResolver,
    ) {
    }

    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            CustomContactEvent::SUBMIT => ['sendCustomerContact', 128],
        ];
    }

    public function sendCustomerContact(CustomContactEvent $event): void
    {
        $customContact = $event->getCustomContact();

        $fields = json_decode((string) $customContact->getFieldConfiguration(), true, 512, \JSON_THROW_ON_ERROR);

        $destinationEmails = $this->recipientResolver->resolve($fields, $event->getFields(), (string) $customContact->getEmail());

        if ([] === $destinationEmails) {
            $destinationEmails = [ConfigQuery::getStoreEmail()];
        }

        foreach ($destinationEmails as $emailAddress) {
            $this->sendEmail($emailAddress, (string) $customContact->getTitle(), $event);
        }
    }

    protected function sendEmail(string $email, string $title, CustomContactEvent $event): void
    {
        $emailService = $this->mailer->createEmailMessage(
            CustomContact::MAIL_CUSTOM_CONTACT,
            [ConfigQuery::getStoreEmail() => $title],
            [$email => ConfigQuery::getStoreName()],
            [
                'form_title' => $title,
                'store_name' => ConfigQuery::getStoreName(),
                'fields' => $event->getFields(),
            ]
        );

        // A field posts one file or a list, at any depth in a forged request.
        $files = $event->getFileFields();
        array_walk_recursive($files, static function (mixed $file) use ($emailService): void {
            if ($file instanceof UploadedFile) {
                $emailService->attach($file->getContent(), $file->getClientOriginalName());
            }
        });

        $emailService->subject($title);

        $this->mailer->send($emailService);
    }
}
