<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\View\Helper\FormCheckbox;
use DomainException;
use InvalidArgumentException;
use Laminas\Form\Element;

class FormCheckboxTest extends HelperTestCase
{
    private FormCheckbox $helper;

    protected function setUp(): void
    {
        $this->helper = $this->helper('formCheckbox');
    }

    public function testRendersCheckedState(): void
    {
        $element = new Element\Checkbox('subscribe');
        $element->setChecked(true);

        $markup = $this->helper->render($element);

        self::assertStringContainsString('checked="checked"', $markup);
        self::assertStringContainsString('value="1"', $markup);
    }

    public function testRendersUncheckedState(): void
    {
        self::assertStringNotContainsString('checked', $this->helper->render(new Element\Checkbox('subscribe')));
    }

    public function testRejectsNonCheckboxElements(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->helper->render(new Element\Text('subscribe'));
    }

    public function testRequiresAnElementName(): void
    {
        $this->expectException(DomainException::class);
        $this->helper->render(new Element\Checkbox());
    }
}
