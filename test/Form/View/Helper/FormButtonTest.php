<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\View\Helper\FormButton;
use Laminas\Form\Element;
use Laminas\Form\Exception\DomainException;
use Laminas\Form\Exception\InvalidArgumentException;

class FormButtonTest extends HelperTestCase
{
    private FormButton $helper;

    protected function setUp(): void
    {
        $this->helper = $this->helper('formButton');
    }

    public function testOpensBareTag(): void
    {
        self::assertSame('<button>', $this->helper->openTag());
    }

    public function testOpensTagFromAttributes(): void
    {
        self::assertSame('<button class="btn">', $this->helper->openTag(['class' => 'btn']));
    }

    public function testOpensTagFromElement(): void
    {
        $element = new Element\Button('save');
        $element->setAttribute('class', 'btn');

        $markup = $this->helper->openTag($element);

        self::assertStringStartsWith('<button ', $markup);
        self::assertStringContainsString('name="save"', $markup);
        self::assertStringContainsString('type="button"', $markup);
        self::assertStringContainsString('class="btn"', $markup);
    }

    public function testRejectsInvalidArguments(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->helper->openTag('button');
    }

    public function testRequiresAnElementName(): void
    {
        $this->expectException(DomainException::class);
        $this->helper->openTag(new Element\Button());
    }
}
