<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\Form;
use Circlical\TailwindForms\Form\View\Helper\FormElementErrors;
use Laminas\Form\Element;

class FormElementErrorsTest extends HelperTestCase
{
    private FormElementErrors $helper;

    protected function setUp(): void
    {
        $this->helper = $this->helper('formElementErrors');
    }

    private function elementWithErrors(): Element\Text
    {
        $element = new Element\Text('email');
        $element->setAttribute('id', 'email');
        $element->setOption(Form::ELEMENT_ERROR_CLASS, 'error');
        $element->setMessages(['isEmpty' => 'Value is required', 'nested' => ['tooShort' => 'Too short']]);

        return $element;
    }

    public function testRendersNothingWithoutMessages(): void
    {
        self::assertSame('', $this->helper->render(new Element\Text('email')));
    }

    public function testRendersFlattenedMessages(): void
    {
        $element = $this->elementWithErrors();

        $markup = $this->helper->render($element);

        self::assertSame(
            "<div id=\"email-error\">\n        <p class=\"error\">Value is required</p>\n        <p class=\"error\">Too short</p>\n    </div>",
            $markup
        );
        self::assertSame('true', $element->getAttribute('aria-invalid'));
        self::assertSame('email-error', $element->getAttribute('aria-describedby'));
    }

    public function testTranslatesMessages(): void
    {
        $this->helper->setTranslator($this->translator());

        $markup = $this->helper->render($this->elementWithErrors());

        self::assertStringContainsString('<p class="error">translated:Value is required</p>', $markup);
        self::assertStringContainsString('<p class="error">translated:Too short</p>', $markup);
    }
}
