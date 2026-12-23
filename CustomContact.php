<?php

declare(strict_types=1);

namespace CustomContact;

use Propel\Runtime\Connection\ConnectionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;
use Symfony\Component\Finder\Finder;
use Thelia\Core\Install\Database;
use Thelia\Core\Translation\Translator;
use Thelia\Model\LangQuery;
use Thelia\Model\Message;
use Thelia\Model\MessageQuery;
use Thelia\Module\BaseModule;

class CustomContact extends BaseModule
{
    public const DOMAIN_NAME = 'customcontact';

    public const MAIL_CUSTOM_CONTACT = 'mail_custom_contact';

    public function preActivation(?ConnectionInterface $con = null): bool
    {
        if (!$this->getConfigValue('is_initialized', '')) {
            $database = new Database($con);

            $database->insertSql(null, [__DIR__.'/Config/TheliaMain.sql']);

            $this->setConfigValue('is_initialized', '1');
        }

        return true;
    }

    /**
     * The text of the message is its template: `templates/email/default/custom_contact.html.twig` and `.txt.twig`
     * (the row keeps the names `custom_contact.html` and `custom_contact.txt`, the Twig parser maps them).
     */
    public function postActivation(?ConnectionInterface $con = null): void
    {
        if (null !== MessageQuery::create()->findOneByName(self::MAIL_CUSTOM_CONTACT)) {
            return;
        }

        $message = new Message();
        $message
            ->setName(self::MAIL_CUSTOM_CONTACT)
            ->setHtmlTemplateFileName('custom_contact.html')
            ->setHtmlLayoutFileName('')
            ->setTextTemplateFileName('custom_contact.txt')
            ->setTextLayoutFileName('')
            ->setSecured(0);

        foreach (LangQuery::create()->find() as $language) {
            $locale = $language->getLocale();

            $message->setLocale($locale);
            $message->setTitle($this->trans('Custom Contact message', $locale));
            $message->setSubject($this->trans('Contact to {$store_name}', $locale));
        }

        $message->save();
    }

    private function trans(string $id, string $locale): string
    {
        return Translator::getInstance()->trans($id, [], self::DOMAIN_NAME, $locale);
    }

    public static function configureServices(ServicesConfigurator $servicesConfigurator): void
    {
        $servicesConfigurator->load(self::getModuleCode().'\\', __DIR__)
            ->exclude([
                __DIR__.'/I18n',
                __DIR__.'/Config',
                __DIR__.'/Tests',
                __DIR__.'/templates',
                __FILE__,
            ])
            ->autowire(true)
            ->autoconfigure(true);
    }

    /**
     * Executes the files of Config/update/ named with a version above the installed one (ex: 2.0.0.sql).
     */
    public function update(mixed $currentVersion, mixed $newVersion, ?ConnectionInterface $con = null): void
    {
        $finder = Finder::create()
            ->name('*.sql')
            ->depth(0)
            ->sortByName()
            ->in(__DIR__.DS.'Config'.DS.'update');

        $database = new Database($con);

        foreach ($finder as $file) {
            if (version_compare((string) $currentVersion, $file->getBasename('.sql'), '<')) {
                $database->insertSql(null, [$file->getPathname()]);
            }
        }
    }
}
