<?php

declare(strict_types=1);

namespace CustomContact\EventListener;

use CustomContact\CustomContact;
use CustomContact\Model\CustomContactQuery;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Thelia\Core\Event\TheliaEvents;
use Thelia\Core\Event\Translation\TranslationEvent;
use Thelia\Core\Translation\Translator;

/**
 * Offers the texts typed by the admin (form titles, field labels, success messages) to the back-office
 * translation screen of the module, next to the texts found in its files.
 */
class TranslationEventListener implements EventSubscriberInterface
{
    public function getTranslatableStrings(TranslationEvent $event): void
    {
        if (CustomContact::DOMAIN_NAME !== $event->getDomain()) {
            return;
        }

        $strings = $event->getTranslatableStrings();

        foreach (CustomContactQuery::create()->find() as $form) {
            $fields = json_decode((string) $form->getFieldConfiguration(), true);

            foreach (\is_array($fields) ? $fields : [] as $field) {
                $this->addString($strings, $event, (string) ($field['label'] ?? ''), 'Fields');
            }

            $this->addString($strings, $event, (string) $form->getTitle(), 'Form titles');
            $this->addString($strings, $event, (string) $form->getSuccessMessage(), 'Form success message');
        }

        $event->setTranslatableStrings($strings);
        $event->setTranslatableStringCount(\count($strings));
    }

    /**
     * @param array<string, array<string, mixed>> $strings
     */
    private function addString(array &$strings, TranslationEvent $event, string $text, string $origin): void
    {
        $hash = md5($text);

        if ('' === $text || isset($strings[$hash])) {
            return;
        }

        $translator = Translator::getInstance();
        $domain = $event->getDomain();
        $locale = $event->getLocale();

        $strings[$hash] = [
            'files' => [$origin],
            'text' => $text,
            'translation' => $translator->trans($text, [], $domain, $locale, false, false),
            'custom_fallback' => $translator->trans(
                \sprintf(Translator::GLOBAL_FALLBACK_KEY, $domain, $text),
                [],
                Translator::GLOBAL_FALLBACK_DOMAIN,
                $locale,
                false,
                false
            ),
            'global_fallback' => $translator->trans($text, [], Translator::GLOBAL_FALLBACK_DOMAIN, $locale, false, false),
            'dollar' => false,
        ];
    }

    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            TheliaEvents::TRANSLATION_GET_STRINGS => ['getTranslatableStrings', 0],
        ];
    }
}
