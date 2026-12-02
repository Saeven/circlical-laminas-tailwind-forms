<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\View\Helper\FormRadio;
use InvalidArgumentException;
use Laminas\Form\Element;

class FormRadioTest extends HelperTestCase
{
    private FormRadio $helper;

    protected function setUp(): void
    {
        $this->helper = $this->helper('formRadio');
    }

    private function element(): Element\Radio
    {
        $element = new Element\Radio('plan');
        $element->setAttribute('id', 'plan');
        $element->setValueOptions([
            'free' => 'Free',
            'pro' => '<b>Pro</b>',
            [
                'value' => 'team',
                'label' => 'Team',
                'selected' => true,
                'disabled' => true,
                'label_attributes' => ['data-label' => 'team'],
                'attributes' => ['data-option' => 'team'],
            ],
        ]);

        return $element;
    }

    public function testRendersEveryOptionSpecification(): void
    {
        $element = $this->element();
        $element->setValue('pro');

        $markup = $this->helper->render($element);

        self::assertSame(3, substr_count($markup, '<input '));
        self::assertStringNotContainsString('id="plan"', $markup);
        self::assertMatchesRegularExpression('/<input [^>]*value="pro"[^>]*checked="checked"/', $markup);
        self::assertMatchesRegularExpression('/<input [^>]*data-option="team"[^>]*>/', $markup);
        self::assertMatchesRegularExpression('/<input [^>]*value="team"[^>]*disabled="disabled"/', $markup);
        self::assertStringContainsString('data-label="team"', $markup);
        self::assertStringContainsString('for="plan-opt-free"', $markup);
        self::assertStringContainsString('&lt;b&gt;Pro&lt;/b&gt;', $markup);
        self::assertStringContainsString('class="label-class-not-set"', $markup);
        self::assertStringContainsString('<div class="default-radio-group">', $markup);
    }

    public function testMergesOptionLabelAttributesWithElementLabelAttributes(): void
    {
        $element = $this->element();
        $element->setLabelAttributes(['data-global' => 'yes']);

        $markup = $this->helper->render($element);

        self::assertMatchesRegularExpression('/<label [^>]*data-global="yes"[^>]*data-label="team"/', $markup);
    }

    public function testCanDisableLabelEscaping(): void
    {
        $element = $this->element();
        $element->setLabelOption('disable_html_escape', true);

        self::assertStringContainsString('<b>Pro</b>', $this->helper->render($element));
    }

    public function testRendersHiddenElement(): void
    {
        $element = $this->element();
        $element->setUseHiddenElement(true);
        $element->setUncheckedValue('none');

        $markup = $this->helper->render($element);

        self::assertMatchesRegularExpression('/^<input [^>]*type="hidden"[^>]*value="none"/', $markup);
    }

    public function testTranslatesLabels(): void
    {
        $this->helper->setTranslator($this->translator());

        self::assertStringContainsString('translated:Free', $this->helper->render($this->element()));
    }

    public function testRejectsNonMultiCheckboxElements(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->helper->render(new Element\Text('plan'));
    }
}
