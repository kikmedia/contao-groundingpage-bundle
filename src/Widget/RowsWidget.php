<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Widget;

use Contao\Image;
use Contao\StringUtil;
use Contao\System;
use Contao\Widget;
use Kikmedia\GroundingPageBundle\Rows\RowsNormalizer;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Util\PlainText;

class RowsWidget extends Widget
{
    private const COMMANDS = ['up' => 'down.svg', 'down' => 'down.svg', 'copy' => 'copy.svg', 'delete' => 'delete.svg'];

    private const FLAGS = ['default', 'group'];

    protected $blnSubmitInput = true;

    protected $strTemplate = 'be_widget';

    public function validate(): void
    {
        $posted = $this->getPost($this->strName);

        if (!\is_array($posted)) {
            $this->blnSubmitInput = false;

            return;
        }

        $result = System::getContainer()
            ->get(RowsNormalizer::class)
            ->normalise((array) $this->validator($posted), $this->rowType(), PlainText::isInputEncoded());

        foreach ($result->errors as $error) {
            $this->addError($GLOBALS['TL_LANG']['ERR']['groundingPageRows'][$error]);
        }

        $this->varValue = $result->rows;
    }

    public function generate(): string
    {
        $GLOBALS['TL_JAVASCRIPT']['grounding_page_rows'] = 'bundles/groundingpage/rows.js';
        $GLOBALS['TL_CSS']['grounding_page_rows'] = 'bundles/groundingpage/rows.css';

        $type = $this->rowType();
        $picker = RowType::Source === $type ? $this->pickerUrl() : null;
        $rows = array_values(array_filter(StringUtil::deserialize($this->varValue, true), \is_array(...))) ?: [[]];
        $html = '';

        foreach ($rows as $index => $row) {
            $html .= $this->row($type, $index, $row, $picker);
        }

        return sprintf(
            '<div id="ctrl_%s" class="gp-rows" data-gp-rows data-gp-name="%s">%s<button type="button" class="tl_submit gp-add" data-gp-command="add">%s</button></div>',
            $this->strId,
            $this->strName,
            $html,
            $this->text('add')
        );
    }

    private function rowType(): RowType
    {
        return RowType::from((string) ($this->arrConfiguration['rowType'] ?? 'fact'));
    }

    private function row(RowType $type, int $index, array $row, string|null $picker): string
    {
        $label = (string) ($row['label'] ?? '');
        $value = (string) ($row['value'] ?? '');

        $control = match ($type) {
            RowType::Faq => sprintf('<textarea %s class="tl_textarea" rows="5" cols="80">%s</textarea>', $this->attributes($index, 'value'), self::specialcharsValue($value)),
            RowType::Fact => $this->input($index, 'value', $value),
            RowType::Source => $this->linkInput($index, $value, $picker),
        };

        $html = $this->field($index, 'label', $this->text($type->value . '_label'), $this->input($index, 'label', $label))
            . $this->field($index, 'value', $this->text($type->value . '_value'), $control)
            . $this->field($index, 'anchor', $this->text('anchor'), $this->input($index, 'anchor', (string) ($row['anchor'] ?? ''), $this->text('anchor_hint')));

        foreach (self::FLAGS as $flag) {
            if (!empty($row[$flag])) {
                $html .= sprintf('<input type="hidden" %s value="1">', $this->attributes($index, $flag));
            }
        }

        $commands = '';

        foreach (self::COMMANDS as $command => $icon) {
            $commands .= sprintf(
                '<button type="button" data-gp-command="%s" title="%s">%s</button>',
                $command,
                $this->text($command),
                Image::getHtml($icon, $this->text($command))
            );
        }

        return sprintf('<div class="gp-row" data-gp-row>%s<div class="gp-commands">%s</div></div>', $html, $commands);
    }

    private function field(int $index, string $key, string $label, string $control): string
    {
        return sprintf(
            '<div class="gp-field gp-field-%s"><label for="ctrl_%s_%d_%s" data-gp-for="%s">%s</label>%s</div>',
            $key,
            $this->strId,
            $index,
            $key,
            $key,
            $label,
            $control
        );
    }

    private function input(int $index, string $key, string $value, string $placeholder = ''): string
    {
        return sprintf(
            '<input type="text" %s class="tl_text" value="%s"%s>',
            $this->attributes($index, $key),
            self::specialcharsValue($value),
            '' === $placeholder ? '' : sprintf(' placeholder="%s"', $placeholder)
        );
    }

    private function linkInput(int $index, string $value, string|null $picker): string
    {
        $input = $this->input($index, 'value', $value);

        if (null === $picker) {
            return $input;
        }

        return sprintf(
            '<div class="gp-link">%s<a href="%s" title="%s" data-gp-picker data-gp-title="%s">%s</a></div>',
            $input,
            StringUtil::specialchars($picker),
            $this->text('picker'),
            $this->text('picker'),
            Image::getHtml('pickpage.svg', $this->text('picker'))
        );
    }

    private function attributes(int $index, string $key): string
    {
        return sprintf('name="%s[%d][%s]" id="ctrl_%s_%d_%s" data-gp-key="%s"', $this->strName, $index, $key, $this->strId, $index, $key, $key);
    }

    private function pickerUrl(): string|null
    {
        $builder = System::getContainer()->get('contao.picker.builder');

        return $builder->supportsContext('link') ? $builder->getUrl('link') : null;
    }

    private function text(string $key): string
    {
        return StringUtil::specialchars($GLOBALS['TL_LANG']['MSC']['groundingPageRows'][$key]);
    }
}
