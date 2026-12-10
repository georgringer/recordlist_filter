<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use GeorgRinger\RecordlistFilter\Filter\WorkspaceOverlay;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;

/**
 * Where no row can have a version, the queries have to stay as they are without workspaces: nothing is added to
 * the expression of a filter, a row is known by its own uid, and the rows are restricted like the core does it.
 */
final class WorkspaceOverlayTest extends AbstractWorkspaceTestCase
{
    public static function withoutVersionsProvider(): \Generator
    {
        yield 'in the live workspace' => [self::LIVE, self::TABLE];
        yield 'in a workspace, for a table without versions' => [self::WORKSPACE, 'fe_users'];
    }

    #[Test]
    #[DataProvider('withoutVersionsProvider')]
    public function theSqlIsThePlainOneWhereNoRowHasAVersion(int $workspaceId, string $table): void
    {
        $this->switchToWorkspace($workspaceId);
        $overlay = $this->get(WorkspaceOverlay::class);
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable($table);

        self::assertSame('title = 1', $overlay->decideByShownRow($queryBuilder, $table, 'title = 1'));
        self::assertNull($overlay->getShownUid($queryBuilder, $table));
        self::assertSame($queryBuilder->quoteIdentifier($table . '.uid'), $overlay->getLiveUid($queryBuilder, $table));
        self::assertSame(
            (string)(new WorkspaceRestriction($workspaceId))->buildExpression([$table => $table], $queryBuilder->expr()),
            (string)$overlay->buildRecordsRestriction($queryBuilder, $table)
        );
    }
}
