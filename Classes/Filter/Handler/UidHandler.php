<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\WorkspaceOverlay;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * The uid of a record, compared as a number. It is the one value the record list does not take from the version of
 * a record in a workspace: a changed record keeps the uid of its live record. So a comparison cannot use the column
 * of the row there, it asks for the uid the list shows.
 */
final readonly class UidHandler implements FieldHandler
{
    private const COMPARISONS = [
        'equal' => ExpressionBuilder::EQ,
        'not_equal' => ExpressionBuilder::NEQ,
        'less' => ExpressionBuilder::LT,
        'greater' => ExpressionBuilder::GT,
    ];

    public function __construct(
        private NumberHandler $numberHandler,
        private WorkspaceOverlay $workspaceOverlay,
    ) {}

    /**
     * The uid is no column of the schema, the field catalog adds it on its own.
     */
    public function supports(FieldTypeInterface $field): bool
    {
        return false;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        return null;
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $shownUid = $this->workspaceOverlay->getShownUid($queryBuilder, $table);
        if ($shownUid === null || !isset(self::COMPARISONS[$operator])) {
            return $this->numberHandler->build($queryBuilder, $table, $field, $operator, $value);
        }
        if (!is_numeric($value)) {
            return null;
        }
        $number = $value + 0;
        return $queryBuilder->expr()->comparison(
            $shownUid,
            self::COMPARISONS[$operator],
            $queryBuilder->createNamedParameter($number, is_int($number) ? ParameterType::INTEGER : ParameterType::STRING)
        );
    }
}
