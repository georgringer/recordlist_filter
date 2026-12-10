<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * In the list of all tables a filter that leaves no record gets a notice, if the table has records on the page at
 * all. Whether it has records is asked for the workspace the list is shown in. The only topic of `EMPTY_PAGE` is the
 * one that is created in `OTHER_WORKSPACE`, see the parent class.
 */
final class OverviewInWorkspaceTest extends AbstractWorkspaceTestCase
{
    private const TOPICS = 'tx_testworkspaces_topic';

    public static function pageProvider(): \Generator
    {
        yield 'live, a page that only has a record of a workspace' => [self::LIVE, self::EMPTY_PAGE, false];
        yield 'in a workspace, a page that only has a record of another workspace' => [self::WORKSPACE, self::EMPTY_PAGE, false];
        yield 'in a workspace, a page that only has a record of this workspace' => [self::OTHER_WORKSPACE, self::EMPTY_PAGE, true];
        yield 'in a workspace, a page with live records' => [self::WORKSPACE, self::ROOT_PAGE, true];
    }

    #[Test]
    #[DataProvider('pageProvider')]
    public function aTableHasRecordsOnAPageIfTheWorkspaceListsSome(int $workspaceId, int $pageId, bool $expected): void
    {
        $this->switchToWorkspace($workspaceId);

        self::assertSame($expected, $this->get(TableInfo::class)->hasRecordsOnPage(self::TOPICS, $pageId));
        // The record list is what this is about: it renders the table if its query counts at least one row
        self::assertSame($expected, $this->countedRows(self::TOPICS, $pageId) > 0);
    }
}
