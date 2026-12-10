<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * What the record list and the editor need to know about a table, besides its fields.
 */
final readonly class TableInfo
{
    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private ConnectionPool $connectionPool,
    ) {}

    public function exists(string $table): bool
    {
        return $this->schemaFactory->has($table);
    }

    public function getLabel(string $table): string
    {
        $title = $this->exists($table)
            ? $this->schemaFactory->get($table)->getTitle($this->getLanguageService()->sL(...))
            : '';
        return $title !== '' ? $title : $table;
    }

    /**
     * Whether the table has records on the page, ignoring any filter. The record list renders no
     * table at all if the filter leaves nothing, this tells that apart from a table without records.
     * The rows are restricted like those of the record list: versions and the records of other
     * workspaces are no records of the page.
     */
    public function hasRecordsOnPage(string $table, int $pageId): bool
    {
        if (!$this->exists($table)) {
            return false;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
            ->add(GeneralUtility::makeInstance(WorkspaceRestriction::class, (int)($GLOBALS['BE_USER']->workspace ?? 0)));
        return (int)$queryBuilder->count('uid')->from($table)
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pageId, ParameterType::INTEGER)))
            ->executeQuery()->fetchOne() > 0;
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
