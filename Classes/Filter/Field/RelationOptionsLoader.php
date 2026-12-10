<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

use GeorgRinger\RecordlistFilter\Filter\WorkspaceOverlay;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The records a relation field can point to, as the options of its value select. Records that form a
 * tree (categories) come in tree order with their depth, all others sorted by label. In a workspace they
 * are the records as that workspace has them: with the title of their version, without those deleted there.
 */
final readonly class RelationOptionsLoader
{
    private const MAX_OPTIONS = 200;

    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private ConnectionPool $connectionPool,
        private WorkspaceOverlay $workspaceOverlay,
    ) {}

    /**
     * @param string|null $parentField column of the table that holds the parent record, for records in a tree
     * @return array<string, array{label: string, level: int}> by uid, in the order to show them
     */
    public function load(string $table, ?string $parentField = null): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $queryBuilder->select('*')->from($table)->setMaxResults(self::MAX_OPTIONS);
        $queryBuilder->andWhere($this->workspaceOverlay->buildRecordsRestriction($queryBuilder, $table));
        $schema = $this->schemaFactory->get($table);
        if ($schema->hasCapability(TcaSchemaCapability::Language)) {
            $languageField = $schema->getCapability(TcaSchemaCapability::Language)->getLanguageField()->getName();
            $queryBuilder->andWhere($queryBuilder->expr()->in($languageField, [0, -1]));
        }
        $labels = [];
        $parents = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            // A version stands in for its live record, relations point to the uid of that one
            if ((int)($row['t3ver_oid'] ?? 0) > 0) {
                $row['uid'] = $row['t3ver_oid'];
            }
            $uid = (string)$row['uid'];
            $labels[$uid] = BackendUtility::getRecordTitle($table, $row) . ' [' . $row['uid'] . ']';
            $parents[$uid] = $parentField !== null ? (string)(int)($row[$parentField] ?? 0) : '0';
        }
        if ($parentField === null) {
            asort($labels, SORT_NATURAL | SORT_FLAG_CASE);
            return array_map(static fn(string $label): array => ['label' => $label, 'level' => 0], $labels);
        }
        return $this->arrangeAsTree($labels, $parents);
    }

    /**
     * Roots are the records without a parent or whose parent is not among the loaded ones. Uids are
     * handled as strings throughout, array keys that look like integers are turned into integers by PHP.
     *
     * @param array<string, string> $labels
     * @param array<string, string> $parents
     * @return array<string, array{label: string, level: int}>
     */
    private function arrangeAsTree(array $labels, array $parents): array
    {
        $children = [];
        foreach ($labels as $uid => $label) {
            $uid = (string)$uid;
            $parent = $parents[$uid] !== $uid && isset($labels[$parents[$uid]]) ? $parents[$uid] : '0';
            $children[$parent][] = $uid;
        }
        $sortByLabel = static fn(string $a, string $b): int => strnatcasecmp($labels[$a], $labels[$b]);
        foreach ($children as &$siblings) {
            usort($siblings, $sortByLabel);
        }
        unset($siblings);

        $ordered = [];
        $visit = function (string $uid, int $level) use (&$visit, &$ordered, $children, $labels): void {
            if (isset($ordered[$uid])) {
                return;
            }
            $ordered[$uid] = ['label' => $labels[$uid], 'level' => $level];
            foreach ($children[$uid] ?? [] as $child) {
                $visit($child, $level + 1);
            }
        };
        foreach ($children['0'] ?? [] as $root) {
            $visit($root, 0);
        }
        // Records in a cycle of parents are not reachable from a root, they are listed at the end.
        $rest = array_diff_key($labels, $ordered);
        uasort($rest, strnatcasecmp(...));
        foreach (array_keys($rest) as $uid) {
            $visit((string)$uid, 0);
        }
        return $ordered;
    }
}
