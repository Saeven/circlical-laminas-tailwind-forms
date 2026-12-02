<?php

namespace Circlical\TailwindFormsTest\Form;

use Circlical\TailwindForms\Form\Form;
use PHPUnit\Framework\TestCase;

class FormTest extends TestCase
{
    public function testReportsAlpineMarkupGeneration(): void
    {
        $form = new Form();
        self::assertFalse($form->doesGenerateAlpineMarkup());

        $form->setGenerateAlpineMarkup(true);
        self::assertTrue($form->doesGenerateAlpineMarkup());
    }
}
