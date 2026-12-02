<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

class FormRowBindAttributesTest extends HelperTestCase
{
    public function testRendersOnlyBindAttributesAndBlanksInvalidValues(): void
    {
        $markup = $this->helper('formRow')->createBindAttributesString([
            'class' => 'ignored',
            'x-bind:title' => "\xB1\x31",
            'X-Bind:Disabled' => 'model.locked',
        ]);

        self::assertSame('x-bind:title="" x-bind:disabled="model.locked"', $markup);
    }
}
