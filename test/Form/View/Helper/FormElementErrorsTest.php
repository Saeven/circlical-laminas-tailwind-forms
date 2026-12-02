<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\Form;
use Circlical\TailwindForms\Form\View\Helper\FormElementErrors;
use Circlical\TailwindFormsTest\Bootstrap;
use Laminas\Form\Element;
use Laminas\Validator\GpsPoint;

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

    public function testEscapesMessagesThatEchoTheSubmittedValue(): void
    {
        $element = new Element\Text('location');
        $element->setAttribute('id', 'location');
        $element->setMessages(['outOfBounds' => '<img src=x onerror=alert(1)> is out of Bounds.']);

        $markup = $this->helper->render($element);

        self::assertStringNotContainsString('<img', $markup);
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; is out of Bounds.', $markup);
    }

    public function testEscapesMessagesAfterTranslation(): void
    {
        $this->helper->setTranslator($this->translator());
        $element = new Element\Text('location');
        $element->setMessages(['outOfBounds' => '<script>alert(1)</script>']);

        $markup = $this->helper->render($element);

        self::assertStringContainsString('translated:&lt;script&gt;alert(1)&lt;/script&gt;', $markup);
    }

    public function testRendersAFailedGpsPointSubmissionSafely(): void
    {
        $form = Bootstrap::getServiceManager()->get('FormElementManager')->get(Form::class, ['theme' => 'default']);
        $form->add(['name' => 'location', 'type' => Element\Text::class, 'attributes' => ['id' => 'location']]);
        $form->getInputFilter()->add([
            'name' => 'location',
            'validators' => [['name' => GpsPoint::class]],
        ]);
        $form->setData(['location' => '<img src=x onerror=alert(1)>']);

        self::assertFalse($form->isValid());
        $markup = $this->helper->render($form->get('location'));

        self::assertStringNotContainsString('<img', $markup);
        self::assertStringContainsString('&lt;img', $markup);
    }
}
