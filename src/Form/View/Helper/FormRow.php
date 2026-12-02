<?php

declare(strict_types=1);

namespace Circlical\TailwindForms\Form\View\Helper;

use Circlical\TailwindForms\Form\Element\Toggle;
use Circlical\TailwindForms\Form\Form;
use Circlical\TailwindForms\ThemeManager;
use Laminas\Escaper\Exception\RuntimeException as EscaperException;
use Laminas\Form\Element\Button;
use Laminas\Form\Element\Checkbox;
use Laminas\Form\Element\Color;
use Laminas\Form\Element\Radio;
use Laminas\Form\ElementInterface;
use Laminas\Stdlib\ArrayUtils;

use function implode;
use function preg_replace;
use function sprintf;
use function stripos;
use function strtolower;
use function strtr;

class FormRow extends \Laminas\Form\View\Helper\FormRow
{
    protected static string $alpineErrorTemplate = <<<ALPINE_ERROR_TEMPLATE
<div id="{{NAME}}-errors">
    <template x-for="(error) in {{ERROR_MODEL}}['{{NAME_JS}}']">
        <p class="{{ERROR-CLASS}}" x-text="error"></p>
    </template>
</div>
ALPINE_ERROR_TEMPLATE;

    protected static string $standardElementTemplate = <<<STANDARD_ELEMENT_TEMPLATE
<div>
    {{LABEL}}
    <div class="default-form-row">
        {{ELEMENT}}
    </div>
    {{HELP-BLOCK}}
    {{ERRORS}}
</div>
STANDARD_ELEMENT_TEMPLATE;

    protected static string $checkboxElementTemplate = <<<CHECKBOX_ELEMENT_TEMPLATE
<div>
    <div class="default-form-row">
        <div class="relative flex items-start">
            <div class="flex items-center h-5">
                {{ELEMENT}}
            </div>
            <div class="ml-3 text-sm">
                {{LABEL}}
                {{HELP-BLOCK}}
            </div>
        </div>
    </div>
    {{ERRORS}}
</div>
CHECKBOX_ELEMENT_TEMPLATE;

    protected static string $toggleElementTemplate = <<<TOGGLE_ELEMENT_TEMPLATE
<div>
    <div class="flex items-center">
        <button
            name="{{NAME}}"
            id="{{ID}}"
            {{BIND}}
            x-model.number="{{MODEL}}" x-on:click="{{MODEL}} = !{{MODEL}} | 0"
            type="button" class="{{TOGGLE_CLASS}}" role="switch" :aria-checked="{{MODEL}}">
            <span aria-hidden="true" class="toggle-control"></span>
        </button>
        <div class="ml-3">
            {{LABEL}}
            {{HELP-BLOCK}}
        </div>
    </div>
    {{ERRORS}}
</div>
TOGGLE_ELEMENT_TEMPLATE;

    protected static string $radioElementTemplate = <<<RADIO_ELEMENT_TEMPLATE
<div>
    {{LABEL}}
    {{HELP-BLOCK}}
    <fieldset class="default-form-fieldset">
        <legend class="sr-only">{{HELP_BLOCK_TEXT}}</legend>
        <div class="space-y-4">
{{ELEMENT}}        
        </div>
    </fieldset>
    {{ERRORS}}
</div>
RADIO_ELEMENT_TEMPLATE;

    protected static string $colorElementTemplate = <<<COLOR_ELEMENT_TEMPLATE
<div>
  <div class="flex items-center">
    <div class="p-1">
      {{ELEMENT}}
    </div>

    <div class="ml-2">
    {{LABEL}}
    {{HELP-BLOCK}}
    </div>
  </div>
  {{ERRORS}}
</div>
COLOR_ELEMENT_TEMPLATE;

    /**
     * @inheritDoc
     */
    public function render(ElementInterface $element, $labelPosition = null): string
    {
        if (!ThemeManager::isSupported($element)) {
            return parent::render($element, $labelPosition);
        }

        $elementHelper = $this->getElementHelper();
        $elementErrorsHelper = $this->getElementErrorsHelper();
        $escape = $this->getEscapeHtmlHelper();
        $elementErrors = null;
        $label = '';
        $helpBlock = '';
        $name = (string) $element->getName();

        // Could move this into a custom helper to 'conform', but there's no need I don't think,
        // since element errors are always bound to structure under Alpine
        if ($element->getOption(Form::OPTION_ADD_ALPINEJS_MARKUP)) {
            if (!$element instanceof Button) {
                $elementErrors = strtr(static::$alpineErrorTemplate, [
                    '{{NAME}}' => $escape($name),
                    '{{NAME_JS}}' => $escape(Form::escapeJsString($name)),
                    '{{ERROR-CLASS}}' => $escape((string) ($element->getOption(Form::ELEMENT_ERROR_CLASS) ?? '')),
                    '{{ERROR_MODEL}}' => $escape((string) $element->getOption(Form::OPTION_ERROR_MODEL_NAME)),
                ]);
            }
        } elseif ($this->renderErrors) {
            $elementErrors = $elementErrorsHelper->render($element);
        }

        $selectedTemplate = static::$standardElementTemplate;
        $extraTemplateParameters = [];

        if ($element instanceof Button) {
            // these aren't the droids you are looking for
        } elseif ($element instanceof Toggle) {
            $selectedTemplate = static::$toggleElementTemplate;
            $label = $this->renderLabel($element);
            $element->setAttribute('aria-describedby', $name . '-description');
            $extraTemplateParameters['{{TOGGLE_CLASS}}'] = $escape((string) $element->getAttribute('class'));
            $extraTemplateParameters['{{NAME}}'] = $escape($name);
            $extraTemplateParameters['{{ID}}'] = $escape((string) ($element->getAttribute('id') ?? $name));
            $extraTemplateParameters['{{MODEL}}'] = $escape((string) $element->getAttribute('x-model'));
            $helpBlock = $this->renderHelpBlock($element, 'span', true);
        } elseif ($element instanceof Radio) {
            // Note that radio extends checkbox
            $selectedTemplate = static::$radioElementTemplate;
            $label = $this->renderLabel($element);
            $extraTemplateParameters['{{HELP_BLOCK_TEXT}}'] = $element->getOption(Form::OPTION_RADIO_LEGEND) ?? '';
            $helpBlock = $this->renderHelpBlock($element, 'p', true);
        } elseif ($element instanceof Checkbox) {
            // checkbox gets handled a bit differently, because the element helpers don't
            // get any notion of label helpers which carry into translation and so forth.
            // It's an expensive chain to recreate, so we reassemble the object herein instead.
            $selectedTemplate = static::$checkboxElementTemplate;
            $label = $this->renderLabel($element);
            $element->setAttribute('aria-describedby', $name . '-description');
            $helpBlock = $this->renderHelpBlock($element, 'p', true);
        } elseif ($element instanceof Color) {
            $selectedTemplate = static::$colorElementTemplate;
            $label = $this->renderLabel($element);
            $element->setAttribute('aria-describedby', $name . '-description');
            $helpBlock = $this->renderHelpBlock($element, 'span', true);
        } else {
            $label = $this->renderLabel($element);
            $helpBlock = $this->renderHelpBlock($element, 'p', false);
        }

        $rendered = strtr(
            $selectedTemplate,
            ArrayUtils::merge(
                [
                    '{{LABEL}}' => $label,
                    '{{ELEMENT}}' => $elementHelper->render($element),
                    '{{BIND}}' => $this->createBindAttributesString($element->getAttributes()),
                    '{{HELP-BLOCK}}' => $helpBlock,
                    '{{ERRORS}}' => $elementErrors,
                ],
                $extraTemplateParameters
            )
        );

        return preg_replace('/^\h*\v+/m', '', $rendered);
    }

    /**
     * Help block text is developer-authored and may contain HTML; only the generated id and class are escaped.
     */
    private function renderHelpBlock(ElementInterface $element, string $tag, bool $withId): string
    {
        $helpBlockText = $element->getOption(Form::OPTION_HELP_BLOCK);
        if (!$helpBlockText) {
            return '';
        }

        $escape = $this->getEscapeHtmlHelper();
        $id = $withId ? sprintf(' id="%s-description"', $escape((string) $element->getName())) : '';

        return sprintf(
            '<%1$s%2$s class="%3$s">%4$s</%1$s>',
            $tag,
            $id,
            $escape((string) $element->getOption(Form::ELEMENT_HELP_BLOCK_CLASS)),
            $helpBlockText
        );
    }

    protected function renderLabel(ElementInterface $element): ?string
    {
        $type = $element->getAttribute('type');
        $escapeHtmlHelper = $this->getEscapeHtmlHelper();
        $labelHelper = $this->getLabelHelper();

        $label = $element->getLabel();
        if (isset($label) && '' !== $label && $type !== 'hidden') {
            if (!$element->getLabelOption('disable_html_escape')) {
                $label = $escapeHtmlHelper($label);
            }
            $label = $labelHelper->openTag($element) . $label . $labelHelper->closeTag();
        }

        return $label;
    }

    public function createBindAttributesString(array $attributes): string
    {
        $bindAttributes = [];
        foreach ($attributes as $attribute => $value) {
            if (stripos($attribute, 'x-bind') === 0) {
                $bindAttributes[$attribute] = $value;
            }
        }

        $attributes = $this->prepareAttributes($bindAttributes);
        $escape = $this->getEscapeHtmlHelper();
        $escapeAttr = $this->getEscapeHtmlAttrHelper();
        $doctypeHelper = $this->getDoctypeHelper();
        $strings = [];

        foreach ($attributes as $key => $value) {
            $key = strtolower($key);

            try {
                $strings[] = sprintf('%s="%s"', $escape($key), $escapeAttr($value));
            } catch (EscaperException $x) {
                // If an escaper exception happens, escape only the key, and use a blank value.
                $strings[] = sprintf('%s=""', $escape($key));
            }
        }

        return implode(" ", $strings);
    }
}
