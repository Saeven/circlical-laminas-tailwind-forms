<?php

namespace Circlical\TailwindFormsTest;

use Circlical\TailwindForms\ThemeManager;
use Laminas\Form\Element;
use PHPUnit\Framework\TestCase;

class ThemeManagerTest extends TestCase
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

    public function testSupportsOnlyConfiguredElementClasses(): void
    {
        ThemeManager::setSupportedElements([Element\Text::class]);

        self::assertTrue(ThemeManager::isSupported(new Element\Text('name')));
        self::assertFalse(ThemeManager::isSupported(new Element\Email('email')));
    }
}
