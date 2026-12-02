<?php

namespace Circlical\TailwindFormsTest\Form\View\Helper;

use Circlical\TailwindForms\Form\Element\Toggle;
use Circlical\TailwindForms\Form\Form;
use Circlical\TailwindFormsTest\Bootstrap;
use Laminas\Form\Element;

class FormRowEscapingTest extends HelperTestCase
{
    private const HOSTILE_NAME = 'x"onmouseover="alert(1)\'<b>';

    private function form(): Form
    {
        $form = Bootstrap::getServiceManager()->get('FormElementManager')->get(Form::class, ['theme' => 'default']);
        $form->setGenerateAlpineMarkup(true);

        return $form;
    }

    public function testEscapesHostileNamesInToggleRows(): void
    {
        $form = $this->form();
        $form->add([
            'name' => self::HOSTILE_NAME,
            'type' => Toggle::class,
            'options' => ['label' => 'Toggle', 'help-block' => 'Help'],
        ]);

        $markup = $this->helper('formRow')->render($form->get(self::HOSTILE_NAME));

        self::assertStringNotContainsString('"onmouseover', $markup);
        self::assertStringNotContainsString('<b>', $markup);
        self::assertStringContainsString('name="x&quot;onmouseover=&quot;alert(1)&#039;&lt;b&gt;"', $markup);
        // The single quote is escaped for the JS string before being HTML-escaped
        self::assertStringContainsString('x-model.number="data[&#039;x&quot;onmouseover=&quot;alert(1)\&#039;&lt;b&gt;&#039;]"', $markup);
        self::assertStringContainsString('<span id="x&quot;onmouseover=&quot;alert(1)&#039;&lt;b&gt;-description"', $markup);
    }

    public function testEscapesHostileNamesInAlpineErrorBlocks(): void
    {
        $form = $this->form();
        $form->add(['name' => self::HOSTILE_NAME, 'type' => Element\Text::class]);

        $markup = $this->helper('formRow')->render($form->get(self::HOSTILE_NAME));

        self::assertStringNotContainsString('"onmouseover', $markup);
        self::assertStringContainsString('<div id="x&quot;onmouseover=&quot;alert(1)&#039;&lt;b&gt;-errors">', $markup);
        self::assertStringContainsString('x-for="(error) in errors[&#039;x&quot;onmouseover=&quot;alert(1)\&#039;&lt;b&gt;&#039;]"', $markup);
    }

    public function testEscapesJsStrings(): void
    {
        self::assertSame("o\\'neil\\\\path", Form::escapeJsString("o'neil\\path"));
    }
}
