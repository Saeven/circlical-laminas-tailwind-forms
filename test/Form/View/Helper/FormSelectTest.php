<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\View\Helper\FormSelect;
use Laminas\Form\Element;
use Laminas\Form\Exception\DomainException;
use Laminas\Form\Exception\InvalidArgumentException;

class FormSelectTest extends HelperTestCase
{
    private FormSelect $helper;

    protected function setUp(): void
    {
        $this->helper = $this->helper('formSelect');
    }

    public function testRendersMultipleSelectWithHiddenElement(): void
    {
        $element = new Element\Select('tags', [
            'use_hidden_element' => true,
            'unselected_value' => 'none',
        ]);
        $element->setAttribute('multiple', true);
        $element->setValueOptions(['a' => 'A', 'b' => 'B']);

        $markup = $this->helper->render($element);

        self::assertMatchesRegularExpression('/^<input [^>]*type="hidden"[^>]*value="none"/', $markup);
        self::assertStringContainsString('name="tags&#x5B;&#x5D;"', $markup);
        self::assertStringContainsString('<option value="b">B</option>', $markup);
    }

    public function testRejectsNonSelectElements(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->helper->render(new Element\Text('tags'));
    }

    public function testRequiresAnElementName(): void
    {
        $this->expectException(DomainException::class);
        $this->helper->render(new Element\Select());
    }
}
