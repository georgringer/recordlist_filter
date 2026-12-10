<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * The filter of the record list has to find the records by what the list shows: in the live workspace the live
 * records, whatever workspaces hold, in a workspace the records as that workspace overlays them. The records of
 * `LISTED_PAGE` and what happens to them are described in the parent class.
 */
final class RecordListInWorkspaceTest extends AbstractWorkspaceTestCase
{
    // The records of the listed page that match and those that do not, as each workspace shows them
    private const LIVE_MATCHING = ['changed-elsewhere', 'changed-to-other', 'moved-away', 'unchanged'];
    private const LIVE_OTHER = ['changed-to-match', 'deleted', 'unchanged-other'];
    private const WORKSPACE_MATCHING = ['changed-elsewhere', 'changed-to-match', 'deleted', 'moved-here', 'new', 'unchanged'];
    private const WORKSPACE_OTHER = ['changed-to-other', 'unchanged-other'];
    private const OTHER_WORKSPACE_MATCHING = ['changed-to-other', 'moved-away', 'new-elsewhere', 'unchanged'];
    private const OTHER_WORKSPACE_OTHER = ['changed-elsewhere', 'changed-to-match', 'deleted', 'unchanged-other'];

    /**
     * A rule of each kind. It either finds the records that match or those that do not.
     */
    public static function ruleProvider(): \Generator
    {
        yield 'text' => ['title', 'equal', 'match', true];
        // A relation to one record is a column with its uid
        yield 'one related record' => ['topic', 'has', '1', true];
        yield 'no related record' => ['topic', 'is_empty', '', false];
        // A relation to several records can be a column with a list of uids
        yield 'a list of related records' => ['topics', 'has', '1', true];
        yield 'a list of related records that is not empty' => ['topics', 'is_not_empty', '', true];
        yield 'a list of related records, counted' => ['topics', 'count_equal', '1', true];
        // Categories are rows of an MM table. A version has rows of its own there, under its own uid
        yield 'related records in an MM table' => ['categories', 'has', '1', true];
        yield 'no related records in an MM table' => ['categories', 'is_empty', '', false];
        yield 'related records in an MM table, not empty' => ['categories', 'is_not_empty', '', true];
        yield 'related records in an MM table, counted' => ['categories', 'count_equal', '1', true];
    }

    #[Test]
    #[DataProvider('ruleProvider')]
    public function liveARuleFindsTheLiveRecordsWhateverWorkspacesHold(string $field, string $operator, string $value, bool $findsMatching): void
    {
        self::assertSame(
            $findsMatching ? self::LIVE_MATCHING : self::LIVE_OTHER,
            $this->listedNames(self::LISTED_PAGE, self::rule($field, $operator, $value))
        );
    }

    #[Test]
    #[DataProvider('ruleProvider')]
    public function inAWorkspaceARuleFindsTheRecordsAsTheWorkspaceShowsThem(string $field, string $operator, string $value, bool $findsMatching): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame(
            $findsMatching ? self::WORKSPACE_MATCHING : self::WORKSPACE_OTHER,
            $this->listedNames(self::LISTED_PAGE, self::rule($field, $operator, $value))
        );
    }

    /**
     * The same rules in the other workspace. Everything that happens in `WORKSPACE` is none of its business.
     */
    #[Test]
    #[DataProvider('ruleProvider')]
    public function aWorkspaceIsNotAffectedByWhatAnotherWorkspaceHolds(string $field, string $operator, string $value, bool $findsMatching): void
    {
        $this->switchToWorkspace(self::OTHER_WORKSPACE);

        self::assertSame(
            $findsMatching ? self::OTHER_WORKSPACE_MATCHING : self::OTHER_WORKSPACE_OTHER,
            $this->listedNames(self::LISTED_PAGE, self::rule($field, $operator, $value))
        );
    }

    public static function groupProvider(): \Generator
    {
        $matches = ['field' => 'title', 'operator' => 'equal', 'value' => 'match'];
        $hasNoTopic = ['field' => 'topic', 'operator' => 'is_empty', 'value' => ''];
        $hasNoCategory = ['field' => 'categories', 'operator' => 'is_empty', 'value' => ''];
        yield 'a negated rule' => [
            ['condition' => 'AND', 'not' => true, 'rules' => [$matches]],
            self::WORKSPACE_OTHER,
        ];
        yield 'rules of several kinds combined with or' => [
            ['condition' => 'OR', 'not' => false, 'rules' => [$hasNoTopic, $hasNoCategory]],
            self::WORKSPACE_OTHER,
        ];
        yield 'a negated group inside a group' => [
            ['condition' => 'AND', 'not' => false, 'rules' => [
                $matches,
                ['condition' => 'OR', 'not' => true, 'rules' => [$hasNoTopic, $hasNoCategory]],
            ]],
            self::WORKSPACE_MATCHING,
        ];
        yield 'a group that every record passes' => [
            ['condition' => 'OR', 'not' => false, 'rules' => [$matches, $hasNoCategory]],
            ['changed-elsewhere', 'changed-to-match', 'changed-to-other', 'deleted', 'moved-here', 'new', 'unchanged', 'unchanged-other'],
        ];
        // The live row of moved-away is a row of the query, but no record of the list: it must not pass either
        yield 'a negated group that every record passes' => [
            ['condition' => 'OR', 'not' => true, 'rules' => [$matches, $hasNoCategory]],
            [],
        ];
    }

    /**
     * @param string[] $expectedNames
     */
    #[Test]
    #[DataProvider('groupProvider')]
    public function inAWorkspaceAGroupIsDecidedByTheRecordThatIsShown(array $filter, array $expectedNames): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame($expectedNames, $this->listedNames(self::LISTED_PAGE, $filter));
        self::assertSame(count($expectedNames), $this->countedRows(self::TABLE, self::LISTED_PAGE, $filter));
    }

    #[Test]
    public function inAWorkspaceTheListCountsTheRecordsItShows(): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        // moved-away matches, live and where it moved to. Its live row is a row of the query of this page, but the
        // list does not show it: with a filter it is not counted
        self::assertSame(count(self::WORKSPACE_MATCHING), $this->countedRows(self::TABLE, self::LISTED_PAGE, self::rule('title', 'equal', 'match')));
    }

    #[Test]
    public function aMovedRecordIsFoundOnThePageTheWorkspaceShowsItOn(): void
    {
        $filter = self::rule('title', 'equal', 'match');

        // Live the other page holds moved-here, which does not match before it is edited in the workspace
        self::assertSame([], $this->listedNames(self::OTHER_PAGE, $filter));

        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame(['moved-away'], $this->listedNames(self::OTHER_PAGE, $filter));
        self::assertSame(1, $this->countedRows(self::TABLE, self::OTHER_PAGE, $filter));
    }

    /**
     * The uid is the one value the list does not take from the version: it shows a changed and a deleted record
     * under the uid of the live record, a new and a moved record under the uid of their row in the workspace.
     */
    #[Test]
    public function inAWorkspaceARuleOnTheUidFindsEachRecordByTheUidTheListShows(): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        $rows = $this->listedRows(self::TABLE, self::LISTED_PAGE);
        self::assertCount(8, $rows);
        foreach ($rows as $row) {
            self::assertSame([$row['name']], $this->listedNames(self::LISTED_PAGE, self::rule('uid', 'equal', (string)$row['uid'])));
        }
    }

    /**
     * The fixtures hold the uids 1 to 16, every row the DataHandler creates in a workspace has a higher one.
     */
    public static function uidProvider(): \Generator
    {
        yield 'not equal' => ['not_equal', '3', ['changed-elsewhere', 'changed-to-other', 'deleted', 'moved-here', 'new', 'unchanged', 'unchanged-other']];
        yield 'less' => ['less', '4', ['changed-to-match', 'unchanged', 'unchanged-other']];
        yield 'greater' => ['greater', '16', ['moved-here', 'new']];
        yield 'no number, the rule is ignored' => ['equal', 'three', ['changed-elsewhere', 'changed-to-match', 'changed-to-other', 'deleted', 'moved-here', 'new', 'unchanged', 'unchanged-other']];
    }

    /**
     * @param string[] $expectedNames
     */
    #[Test]
    #[DataProvider('uidProvider')]
    public function inAWorkspaceARuleOnTheUidComparesTheUidTheListShows(string $operator, string $value, array $expectedNames): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame($expectedNames, $this->listedNames(self::LISTED_PAGE, self::rule('uid', $operator, $value)));
    }

    /**
     * The DataHandler removes the rows of a workspace for good, the core does not expect one that is deleted softly.
     * It still leaves such a row out when it looks for the version of a record, so the list shows the live record.
     * The test flags the rows itself, there is no other way to get them.
     */
    #[Test]
    public function aRowOfTheWorkspaceThatIsFlaggedAsDeletedIsNoVersion(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable(self::TABLE)->update(self::TABLE, ['deleted' => 1], ['t3ver_wsid' => self::WORKSPACE]);
        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame(self::LIVE_MATCHING, $this->listedNames(self::LISTED_PAGE, self::rule('title', 'equal', 'match')));
        self::assertSame(self::LIVE_OTHER, $this->listedNames(self::LISTED_PAGE, self::rule('title', 'not_equal', 'match')));
    }

    #[Test]
    public function liveTheQueryDoesNotDependOnTheRowsOfWorkspaces(): void
    {
        $trees = [
            self::rule('title', 'equal', 'match'),
            self::rule('uid', 'greater', '3'),
            self::rule('topic', 'has', '1'),
            // The topic that is created in the workspace is no record to ask for live
            self::rule('topics', 'has', '6'),
            self::rule('categories', 'count_equal', '1'),
            self::rule('children', 'count_equal', '1'),
            ['condition' => 'OR', 'not' => true, 'rules' => [
                ['field' => 'title', 'operator' => 'equal', 'value' => 'match'],
                ['condition' => 'AND', 'not' => false, 'rules' => [
                    ['field' => 'categories', 'operator' => 'is_empty', 'value' => ''],
                    ['field' => 'children', 'operator' => 'is_not_empty', 'value' => ''],
                ]],
            ]],
        ];
        $describeQueries = fn(): array => array_map(function (array $tree): array {
            $queryBuilder = $this->createRecordListQuery(self::TABLE, self::LISTED_PAGE, $tree);

            return [$queryBuilder->getSQL(), $queryBuilder->getParameters()];
        }, $trees);

        $withRowsOfWorkspaces = $describeQueries();
        foreach ([self::TABLE, 'tx_testworkspaces_child', 'tx_testworkspaces_topic'] as $table) {
            $this->get(ConnectionPool::class)->getConnectionForTable($table)->executeStatement('DELETE FROM ' . $table . ' WHERE t3ver_wsid > 0');
        }

        self::assertSame($describeQueries(), $withRowsOfWorkspaces);
    }
}
