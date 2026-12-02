<?php

namespace Circlical\TailwindFormsTest\Factory;

use Circlical\TailwindForms\Factory\ThemedFormDelegatorFactory;
use Circlical\TailwindForms\Form\ThemedFormElementManager;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;

class ThemedFormDelegatorFactoryTest extends TestCase
{
    public function testReplacesTheFormElementManager(): void
    {
        $container = new ServiceManager(['services' => ['config' => []]]);
        $container->setAllowOverride(true);

        $manager = (new ThemedFormDelegatorFactory())(
            $container,
            'FormElementManager',
            static function (): void {
                self::fail('The original FormElementManager should not be created');
            }
        );

        self::assertInstanceOf(ThemedFormElementManager::class, $manager);
        self::assertInstanceOf(ThemedFormElementManager::class, $container->get('FormElementManager'));
        self::assertInstanceOf(ThemedFormElementManager::class, $container->get(ThemedFormElementManager::class));
    }
}
