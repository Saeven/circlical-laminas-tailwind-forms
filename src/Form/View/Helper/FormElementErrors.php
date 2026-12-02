<?php

declare(strict_types=1);

namespace Circlical\TailwindForms\Form\View\Helper;

use Circlical\TailwindForms\Form\Form;
use Laminas\Form\ElementInterface;

use function array_map;
use function array_walk_recursive;
use function implode;
use function sprintf;

class FormElementErrors extends \Laminas\Form\View\Helper\FormElementErrors
{
    protected static string $errorTemplate = "<div %s>%s\n    </div>";

    /**
     * @inheritDoc
     */
    public function render(ElementInterface $element, array $attributes = []): string
    {
        $messages = $element->getMessages();
        if (!$messages) {
            return '';
        }

        $messages = $this->flattenMessages($messages);
        $errorBlockId = $element->getAttribute('id') . '-error';
        $element->setAttributes([
            'aria-invalid' => 'true',
            'aria-describedby' => $errorBlockId,
        ]);

        // Messages can echo the submitted value (e.g. %value%), so they are escaped after translation
        $escapeHtml = $this->getEscapeHtmlHelper();
        $errorClass = $escapeHtml((string) ($element->getOption(Form::ELEMENT_ERROR_CLASS) ?? ''));

        return sprintf(
            static::$errorTemplate,
            $this->createAttributesString([
                'id' => $errorBlockId,
            ]),
            implode('', array_map(static function ($message) use ($errorClass, $escapeHtml) {
                return sprintf("\n        <p class=\"%s\">%s</p>", $errorClass, $escapeHtml((string) $message));
            }, $messages))
        );
    }

    private function flattenMessages(array $messages): array
    {
        return $this->translateErrorMessages && $this->getTranslator()
            ? $this->flattenMessagesWithTranslator($messages)
            : $this->flattenMessagesWithoutTranslator($messages);
    }

    private function flattenMessagesWithoutTranslator(array $messages): array
    {
        $messagesToPrint = [];
        array_walk_recursive($messages, static function ($item) use (&$messagesToPrint) {
            $messagesToPrint[] = $item;
        });

        return $messagesToPrint;
    }

    private function flattenMessagesWithTranslator(array $messages): array
    {
        $translator = $this->getTranslator();
        $textDomain = $this->getTranslatorTextDomain();
        $messagesToPrint = [];
        $messageCallback = static function ($item) use (&$messagesToPrint, $translator, $textDomain) {
            $messagesToPrint[] = $translator->translate($item, $textDomain);
        };
        array_walk_recursive($messages, $messageCallback);

        return $messagesToPrint;
    }
}
