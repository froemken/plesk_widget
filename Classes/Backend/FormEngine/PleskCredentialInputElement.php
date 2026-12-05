<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Backend\FormEngine;

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Core\Utility\StringUtility;

final class PleskCredentialInputElement extends AbstractFormElement
{
    /**
     * @return array<string, mixed>
     */
    public function render(): array
    {
        $parameterArray = $this->data['parameterArray'];
        $config = $parameterArray['fieldConf']['config'] ?? [];
        $fieldId = StringUtility::getUniqueId('formengine-input-');
        $fieldInformationResult = $this->renderFieldInformation();
        $resultArray = $this->mergeChildReturnIntoExistingResult(
            $this->initializeResultArray(),
            $fieldInformationResult,
            false,
        );

        $attributes = $this->buildInputAttributes(
            $fieldId,
            (string)$parameterArray['itemFormElName'],
            $config,
        );
        $width = $this->formMaxWidth(
            MathUtility::forceIntegerInRange(
                (int)($config['size'] ?? $this->defaultInputWidth),
                $this->minimumInputWidth,
                $this->maxInputWidth,
            ),
        );

        $resultArray['html'] = $this->renderHtml(
            $this->renderLabel($fieldId),
            $fieldInformationResult['html'],
            $width,
            $attributes,
        );

        return $resultArray;
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, string>
     */
    private function buildInputAttributes(string $fieldId, string $itemName, array $config): array
    {
        $isPassword = (bool)($config['parameters']['isPassword'] ?? false);
        $attributes = [
            'type' => $isPassword ? 'password' : 'text',
            'id' => $fieldId,
            'name' => $itemName,
            'value' => '',
            'class' => 'form-control',
            'autocomplete' => $isPassword ? 'new-password' : 'off',
            'spellcheck' => 'false',
        ];

        $maxLength = (int)($config['max'] ?? 0);
        if ($maxLength > 0) {
            $attributes['maxlength'] = (string)$maxLength;
        }

        if (is_string($config['placeholder'] ?? null) && trim($config['placeholder']) !== '') {
            $attributes['placeholder'] = trim($config['placeholder']);
        }

        return $attributes;
    }

    /**
     * @param array<string, string> $attributes
     */
    private function renderHtml(
        string $renderedLabel,
        string $fieldInformationHtml,
        int $width,
        array $attributes,
    ): string {
        $html = [
            $renderedLabel,
            '<div class="formengine-field-item t3js-formengine-field-item">',
            $fieldInformationHtml,
            '<div class="form-wizards-wrap">',
            '<div class="form-wizards-item-element">',
            '<div class="form-control-wrap" style="max-width: ' . $width . 'px">',
            '<input ' . GeneralUtility::implodeAttributes($attributes, true) . '>',
            '</div>',
            '</div>',
            '</div>',
            '</div>',
        ];

        return implode(LF, $html);
    }
}
