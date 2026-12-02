<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindFormsTest\Bootstrap;
use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\View\Renderer\PhpRenderer;
use PHPUnit\Framework\TestCase;

abstract class HelperTestCase extends TestCase
{
    /**
     * @return mixed
     */
    protected function helper(string $name)
    {
        $helperManager = Bootstrap::getServiceManager()->get('ViewHelperManager');
        $renderer = new PhpRenderer();
        $renderer->setHelperPluginManager($helperManager);

        return $helperManager->build($name)->setView($renderer);
    }

    protected function translator(): TranslatorInterface
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('translate')->willReturnCallback(static function (string $message): string {
            return 'translated:' . $message;
        });

        return $translator;
    }
}
