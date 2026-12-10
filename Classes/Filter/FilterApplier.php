<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\Handler\FieldHandlerRegistry;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Turns a rule tree {condition, not, rules[]} into a WHERE expression. Only the fields and operators the
 * current user is offered are accepted, everything else in the tree is ignored.
 */
final readonly class FilterApplier
{
    public function __construct(
        private FieldCatalog $fieldCatalog,
        private FieldHandlerRegistry $handlers,
        private WorkspaceOverlay $workspaceOverlay,
    ) {}

    /**
     * A filter always applies in the single table view of its table. In the list of all tables
     * (no requested table) it only applies if it was saved with the `overview` flag.
     */
    public function appliesTo(array $group, string $table, string $requestedTable): bool
    {
        return $requestedTable === $table || ($requestedTable === '' && !empty($group['overview']));
    }

    /**
     * In a workspace the rule tree is decided by the version of a record wherever it has one, see WorkspaceOverlay.
     */
    public function apply(QueryBuilder $queryBuilder, string $table, array $group): void
    {
        $count = 0;
        $expression = $this->buildGroup($queryBuilder, $table, $this->fieldCatalog->getFields($table), $group, 1, $count);
        if ($expression !== null) {
            $queryBuilder->andWhere($this->workspaceOverlay->decideByShownRow($queryBuilder, $table, $expression));
        }
    }

    /**
     * @param array<string, Field> $fields
     */
    private function buildGroup(QueryBuilder $queryBuilder, string $table, array $fields, array $group, int $depth, int &$count): ?string
    {
        if ($depth > FilterNormalizer::MAX_DEPTH || !is_array($group['rules'] ?? null)) {
            return null;
        }
        $parts = [];
        foreach ($group['rules'] as $child) {
            if (!is_array($child) || ++$count > FilterNormalizer::MAX_RULES) {
                continue;
            }
            $part = isset($child['rules'])
                ? $this->buildGroup($queryBuilder, $table, $fields, $child, $depth + 1, $count)
                : $this->buildRule($queryBuilder, $table, $fields, $child);
            if ($part !== null) {
                $parts[] = $part;
            }
        }
        if ($parts === []) {
            return null;
        }
        $expression = (string)(($group['condition'] ?? 'AND') === 'OR'
            ? CompositeExpression::or(...$parts)
            : CompositeExpression::and(...$parts));
        return !empty($group['not']) ? 'NOT (' . $expression . ')' : $expression;
    }

    /**
     * @param array<string, Field> $fields
     */
    private function buildRule(QueryBuilder $queryBuilder, string $table, array $fields, array $rule): ?string
    {
        $field = $fields[$rule['field'] ?? ''] ?? null;
        $operator = $rule['operator'] ?? '';
        if ($field === null || !in_array($operator, $field->operators(), true)) {
            return null;
        }
        return $this->handlers->get($field->handler)?->build($queryBuilder, $table, $field, $operator, (string)($rule['value'] ?? ''));
    }
}
