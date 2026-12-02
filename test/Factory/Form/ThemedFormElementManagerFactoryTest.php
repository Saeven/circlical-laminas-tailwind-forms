<?php

namespace Circlical\TailwindFormsTest\Factory\Form;

use Circlical\TailwindForms\Factory\Form\ThemedFormElementManagerFactory;
use Circlical\TailwindForms\Form\Form;
use Circlical\TailwindForms\Form\ThemedFormElementManager;
use Laminas\Form\Element;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;
use stdClass;

class ThemedFormElementManagerFactoryTest extends TestCase
{
    private function invoke(ServiceManager $container): ThemedFormElementManager
    {
        return (new ThemedFormElementManagerFactory())($container, ThemedFormElementManager::class);
    }

    public function testReturnsManagerWhenServiceListenerIsPresent(): void
    {
        $container = new ServiceManager([
            'services' => [
                'ServiceListener' => new stdClass(),
                'config' => ['form_elements' => ['aliases' => ['custom' => Element\Text::class]]],
            ],
        ]);

        $manager = $this->invoke($container);

        // The ServiceListener injects configuration in MVC apps, so the factory must not
        self::assertFalse($manager->has('custom'));
    }

    public function testReturnsManagerWithoutConfigService(): void
    {
        self::assertInstanceOf(ThemedFormElementManager::class, $this->invoke(new ServiceManager()));
    }

    public function testReturnsManagerWhenFormElementConfigIsMissing(): void
    {
        $container = new ServiceManager(['services' => ['config' => ['form_elements' => 'invalid']]]);

        self::assertFalse($this->invoke($container)->has('custom'));
    }

    public function testConfiguresFormElements(): void
    {
        $container = new ServiceManager([
            'services' => [
                'config' => ['form_elements' => ['aliases' => ['custom' => Element\Text::class]]],
            ],
        ]);

        $manager = $this->invoke($container);

        self::assertTrue($manager->has('custom'));
        self::assertInstanceOf(Element\Text::class, $manager->get('custom'));
    }

    public function testInjectsConfiguredThemeIntoForms(): void
    {
        $container = new ServiceManager([
            'services' => [
                'config' => [
                    'circlical' => [
                        'tailwindcss' => [
                            'form_themes' => [
                                'default' => [Form::ELEMENT_LABEL_CLASS => 'default-label'],
                                'alternate' => [Form::ELEMENT_LABEL_CLASS => 'alternate-label'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $manager = $this->invoke($container);
        $default = $manager->get(Form::class);
        $alternate = $manager->get(Form::class, ['theme' => 'alternate']);
        $unknown = $manager->get(Form::class, ['theme' => 'unknown']);

        self::assertSame('default-label', $this->labelClass($default));
        self::assertSame('alternate-label', $this->labelClass($alternate));
        self::assertSame('default-label', $this->labelClass($unknown));
    }

    private function labelClass(Form $form): string
    {
        $form->add(new Element\Text('name'));

        return $form->get('name')->getLabelAttributes()['class'];
    }
}
