<?php

namespace Circlical\TailwindFormsTest;

use Circlical\TailwindForms\Module;
use Circlical\TailwindForms\ThemeManager;
use Laminas\EventManager\Event;
use Laminas\Form\Element;
use Laminas\Mvc\MvcEvent;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    private array $supportedElements;

    protected function setUp(): void
    {
        $this->supportedElements = Bootstrap::getServiceManager()->get('config')['circlical']['tailwindcss']['supported_form_elements'];
    }

    protected function tearDown(): void
    {
        ThemeManager::setSupportedElements($this->supportedElements);
    }

    public function testProvidesModuleConfiguration(): void
    {
        $config = (new Module())->getConfig();

        self::assertArrayHasKey('view_helpers', $config);
        self::assertArrayHasKey('supported_form_elements', $config['circlical']['tailwindcss']);
        self::assertArrayHasKey('default', $config['circlical']['tailwindcss']['form_themes']);
    }

    public function testBootstrapIgnoresNonMvcEvents(): void
    {
        ThemeManager::setSupportedElements([]);

        (new Module())->onBootstrap(new Event());

        self::assertFalse(ThemeManager::isSupported(new Element\Text('email')));
    }

    public function testBootstrapRegistersSupportedElements(): void
    {
        ThemeManager::setSupportedElements([]);
        $event = new MvcEvent();
        $event->setApplication(Bootstrap::getServiceManager()->get('Application'));

        (new Module())->onBootstrap($event);

        self::assertTrue(ThemeManager::isSupported(new Element\Text('email')));
    }

    public function testLegacyModuleFileLoadsTheModule(): void
    {
        require_once __DIR__ . '/../Module.php';

        self::assertTrue(class_exists(Module::class));
    }
}
