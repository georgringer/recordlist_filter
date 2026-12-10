<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

use GeorgRinger\RecordlistFilter\Filter\Handler\DateHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\FieldContext;
use GeorgRinger\RecordlistFilter\Filter\Handler\FieldHandlerRegistry;
use GeorgRinger\RecordlistFilter\Filter\Handler\NumberHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\UidHandler;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * The fields of a table the current user may filter by, in the form the editor and the query builders use.
 */
final readonly class FieldCatalog
{
    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private FieldAccess $access,
        private FormLayout $formLayout,
        private FieldHandlerRegistry $handlers,
    ) {}

    /**
     * @return array<string, Field> by field name
     */
    public function getFields(string $table): array
    {
        if (!$this->schemaFactory->has($table)) {
            return [];
        }
        $schema = $this->schemaFactory->get($table);
        $systemFieldNames = $this->getSystemFieldNames($schema);
        $layout = $this->formLayout->getFieldTabs($schema);
        $fields = [];
        foreach ($this->access->getUsableFields($table, $schema, $layout) as $name => $schemaField) {
            $field = $this->createField($schemaField, in_array($name, $systemFieldNames, true), $this->translate($layout[$name] ?? null));
            if ($field !== null) {
                $fields[$name] = $field;
            }
        }
        foreach ($this->getFieldsWithoutColumn($schema, $systemFieldNames) as $name => $field) {
            $fields[$name] ??= $field;
        }
        return $this->sort($fields, array_keys($layout));
    }

    private function createField(FieldTypeInterface $field, bool $system, ?string $tab): ?Field
    {
        $handler = $this->handlers->forSchemaField($field);
        if ($handler === null) {
            return null;
        }
        $label = $this->getLanguageService()->sL($field->getLabel()) ?: $field->getName();
        return $handler->describe($field, new FieldContext($label, $system, $tab));
    }

    /**
     * The fields every record has without a TCA column: its uid and pid, and the timestamps of `ctrl`.
     *
     * @param array<string, string> $systemFieldNames
     * @return array<string, Field>
     */
    private function getFieldsWithoutColumn(TcaSchema $schema, array $systemFieldNames): array
    {
        $languageService = $this->getLanguageService();
        $fields = [
            'uid' => new Field('uid', $languageService->sL('recordlist_filter.messages:system.uid'), true, FieldType::Number, UidHandler::class),
            'pid' => new Field('pid', $languageService->sL('recordlist_filter.messages:system.pid'), true, FieldType::Number, NumberHandler::class),
        ];
        foreach ($systemFieldNames as $labelKey => $name) {
            if (!$schema->hasField($name) && $name !== '') {
                $label = $languageService->sL('recordlist_filter.messages:system.' . $labelKey) . ' (' . $name . ')';
                $fields[$name] = new Field($name, $label, true, FieldType::Date, DateHandler::class, dateFormat: 'datetime');
            }
        }
        return $fields;
    }

    /**
     * Fields controlled by `ctrl` (timestamps, enable columns, edit lock), keyed by the key of their
     * label (`system.<key>`).
     *
     * @return array<string, string>
     */
    private function getSystemFieldNames(TcaSchema $schema): array
    {
        $capabilities = [
            'created' => TcaSchemaCapability::CreatedAt,
            'lastModified' => TcaSchemaCapability::UpdatedAt,
            'disabled' => TcaSchemaCapability::RestrictionDisabledField,
            'startTime' => TcaSchemaCapability::RestrictionStartTime,
            'endTime' => TcaSchemaCapability::RestrictionEndTime,
            'editLock' => TcaSchemaCapability::EditLock,
        ];
        $names = [];
        foreach ($capabilities as $label => $capability) {
            if ($schema->hasCapability($capability)) {
                $names[$label] = $schema->getCapability($capability)->getFieldName();
            }
        }
        return $names;
    }

    /**
     * The fields of the form in the order of the form, then the system fields by label. Fields without a
     * place in a form (no `showitem` to go by) are sorted by label.
     *
     * @param array<string, Field> $fields
     * @param string[] $formOrder
     * @return array<string, Field>
     */
    private function sort(array $fields, array $formOrder): array
    {
        $positions = array_flip($formOrder);
        uasort($fields, static function (Field $a, Field $b) use ($positions): int {
            if ($a->system !== $b->system) {
                return $a->system <=> $b->system;
            }
            if (!$a->system && isset($positions[$a->id], $positions[$b->id])) {
                return $positions[$a->id] <=> $positions[$b->id];
            }
            return strnatcasecmp($a->label, $b->label);
        });
        return $fields;
    }

    private function translate(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }
        $translated = $this->getLanguageService()->sL($label);
        return $translated !== '' ? $translated : null;
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
