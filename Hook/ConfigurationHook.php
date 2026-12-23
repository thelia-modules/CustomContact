<?php

declare(strict_types=1);

namespace CustomContact\Hook;

use CustomContact\Model\CustomContactQuery;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Tools\TokenProvider;
use Thelia\Tools\URL;

/**
 * Renders the list of forms inside the core module configuration page.
 */
class ConfigurationHook extends BaseHook
{
    public function __construct(
        private readonly TokenProvider $tokenProvider,
        ?EventDispatcherInterface $dispatcher = null,
        ?ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    /** @return array<string, list<array<string, string>>> */
    public static function getSubscribedHooks(): array
    {
        return [
            'module.configuration' => [['type' => 'back', 'method' => 'onModuleConfiguration']],
        ];
    }

    public function onModuleConfiguration(HookRenderEvent $event): void
    {
        $forms = [];

        foreach (CustomContactQuery::create()->orderById()->find() as $form) {
            $forms[] = [
                'id' => $form->getId(),
                'title' => $form->getTitle(),
                'code' => $form->getCode(),
                'email' => $form->getEmail(),
            ];
        }

        $event->add($this->render('CustomContact/module-configuration.html.twig', [
            'forms' => $forms,
            'create_url' => URL::getInstance()->absoluteUrl('/admin/custom_contact'),
            'delete_token' => $this->tokenProvider->assignToken(),
        ]));
    }
}
