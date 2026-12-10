<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use TYPO3\CMS\Backend\RecordList\DatabaseRecordList;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The records of the tests in this folder. The live records come from fixtures, everything in a workspace is done by
 * the DataHandler, the way an editor does it.
 *
 * The topics, the records a relation points to:
 *
 * uid  live                            in the workspace
 * 1    Match                           nothing happens
 * 2    Renamed (live title)            is renamed to "Renamed (workspace title)"
 * 3    Deleted in the workspace        is deleted
 * 4    Renamed elsewhere (live title)  nothing happens. In `OTHER_WORKSPACE` it is renamed to "Renamed elsewhere (other title)"
 * -    does not exist                  "New in the workspace" is created
 * -    does not exist                  nothing happens. In `OTHER_WORKSPACE` "New elsewhere" is created, on `EMPTY_PAGE`
 *
 * The page `EMPTY_PAGE` has no live records.
 *
 * The records of the table `TABLE` on the page `LISTED_PAGE`. Each is called after what happens to it in `WORKSPACE`,
 * its `name` never changes. A record either "matches" or not, in every field alike: with the title "match", the
 * topic 1 (as `topic` and in the list `topics`) and the category 1, or with the title "other" and no relation at all.
 *
 * uid  name               live            in the workspace
 * 1    unchanged          matches         nothing happens
 * 2    unchanged-other    does not match  nothing happens
 * 3    changed-to-match   does not match  is edited, matches after that
 * 4    changed-to-other   matches         is edited, does not match after that
 * 5    deleted            does not match  is edited and matches, then it is deleted
 * 6    moved-away         matches         is moved to `OTHER_PAGE`
 * 7    moved-here         does not match  is moved here from `OTHER_PAGE`, then edited: it matches
 * 8    changed-elsewhere  matches         nothing happens. In `OTHER_WORKSPACE` it is edited and does not match there
 * -    new                does not exist  is created, matches
 * -    new-elsewhere      does not exist  nothing happens. In `OTHER_WORKSPACE` it is created, matches
 *
 * The records of the same table on the page `PARENTS_PAGE`. They only differ in their child records:
 *
 * uid  name                     live                       in the workspace
 * 10   no-child                 no child                   nothing happens
 * 11   child-unchanged          one child                  nothing happens
 * 12   child-added              no child                   gets a child
 * 13   child-deleted            one child                  the child is deleted
 * 14   parent-changed           one child                  the record is edited, the child gets a version with it
 * 15   parent-moved             one child, on `ROOT_PAGE`  is moved here, the child moves with it
 * 16   child-deleted-elsewhere  one child                  nothing happens. In `OTHER_WORKSPACE` the child is deleted
 *
 * The website users of `ROOT_PAGE`, a table without versions. Their images are file references, which have versions:
 * with-image has one, without-image has none, the one of image-deleted is deleted in the workspace.
 */
abstract class AbstractWorkspaceTestCase extends FunctionalTestCase
{
    protected const TABLE = 'tx_testworkspaces_record';
    protected const LIVE = 0;
    protected const WORKSPACE = 1;
    protected const OTHER_WORKSPACE = 2;
    protected const ROOT_PAGE = 1;
    protected const EMPTY_PAGE = 2;
    protected const LISTED_PAGE = 3;
    protected const OTHER_PAGE = 4;
    protected const PARENTS_PAGE = 5;

    private const MATCHING = ['title' => 'match', 'topic' => 1, 'topics' => '1', 'categories' => '1'];
    private const NOT_MATCHING = ['title' => 'other', 'topic' => 0, 'topics' => '', 'categories' => ''];

    protected array $coreExtensionsToLoad = ['workspaces'];

    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_workspaces',
    ];

    protected BackendUserAuthentication $backendUser;

    protected function setUp(): void
    {
        parent::setUp();
        // The records are only created for the first test of a test case, the others start from a copy of its database
        $this->withDatabaseSnapshot(function (): void {
            $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
            foreach ([
                'sys_workspace', 'pages', 'tx_testworkspaces_topic', 'sys_category', 'tx_testworkspaces_record',
                'sys_category_record_mm', 'tx_testworkspaces_child', 'fe_users', 'sys_file', 'sys_file_reference',
            ] as $table) {
                $this->importCSVDataSet(__DIR__ . '/../Fixtures/Workspaces/' . $table . '.csv');
            }
            $this->logIn();
            $this->changeRecordsInTheWorkspace();
            $this->changeRecordsInTheOtherWorkspace();
        });
        $this->logIn();
        $this->switchToWorkspace(self::LIVE);
    }

    private function logIn(): void
    {
        $this->backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->backendUser);
    }

    protected function switchToWorkspace(int $workspaceId): void
    {
        $this->backendUser->setWorkspace($workspaceId);
        self::assertSame($workspaceId, $this->backendUser->workspace);
        $this->get(Context::class)->setAspect('workspace', new WorkspaceAspect($workspaceId));
    }

    private function changeRecordsInTheWorkspace(): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        $this->process(
            ['tx_testworkspaces_topic' => [2 => ['title' => 'Renamed (workspace title)'], 'NEW1' => ['pid' => self::ROOT_PAGE, 'title' => 'New in the workspace']]],
            ['tx_testworkspaces_topic' => [3 => ['delete' => true]]]
        );

        // changed-to-match and changed-to-other
        $this->process([self::TABLE => [3 => self::MATCHING, 4 => self::NOT_MATCHING]]);
        // deleted
        $this->process([self::TABLE => [5 => self::MATCHING]]);
        $this->process([], [self::TABLE => [5 => ['delete' => true]]]);
        // moved-away and moved-here
        $this->process([], [self::TABLE => [6 => ['move' => self::OTHER_PAGE], 7 => ['move' => self::LISTED_PAGE]]]);
        $this->process([self::TABLE => [7 => self::MATCHING]]);
        $this->process([self::TABLE => ['NEW1' => ['pid' => self::LISTED_PAGE, 'name' => 'new'] + self::MATCHING]]);

        // child-added
        $this->process([
            self::TABLE => [12 => ['children' => 'NEW1']],
            'tx_testworkspaces_child' => ['NEW1' => ['pid' => self::PARENTS_PAGE, 'title' => 'child of child-added']],
        ]);
        // child-deleted
        $this->process([], ['tx_testworkspaces_child' => [2 => ['delete' => true]]]);
        // parent-changed and parent-moved
        $this->process([self::TABLE => [14 => ['title' => 'changed']]], [self::TABLE => [15 => ['move' => self::PARENTS_PAGE]]]);
        // The image of the website user image-deleted
        $this->process([], ['sys_file_reference' => [2 => ['delete' => true]]]);
    }

    private function changeRecordsInTheOtherWorkspace(): void
    {
        $this->switchToWorkspace(self::OTHER_WORKSPACE);

        $this->process(['tx_testworkspaces_topic' => [
            4 => ['title' => 'Renamed elsewhere (other title)'],
            'NEW1' => ['pid' => self::EMPTY_PAGE, 'title' => 'New elsewhere'],
        ]]);

        // changed-elsewhere and new-elsewhere
        $this->process([self::TABLE => [8 => self::NOT_MATCHING, 'NEW1' => ['pid' => self::LISTED_PAGE, 'name' => 'new-elsewhere'] + self::MATCHING]]);
        // child-deleted-elsewhere
        $this->process([], ['tx_testworkspaces_child' => [5 => ['delete' => true]]]);
    }

    /**
     * Runs the DataHandler as the backend user in the current workspace. It must not refuse anything, or the records
     * are not in the state the tests rely on.
     */
    private function process(array $dataMap, array $commandMap = []): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, $commandMap);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        self::assertSame([], $dataHandler->errorLog);
    }

    /**
     * A rule tree with one rule.
     */
    protected static function rule(string $field, string $operator, string $value = ''): array
    {
        return ['condition' => 'AND', 'not' => false, 'rules' => [['field' => $field, 'operator' => $operator, 'value' => $value]]];
    }

    /**
     * The records the record list shows on a page, by their name.
     *
     * @return string[]
     */
    protected function listedNames(int $pageId, ?array $filter = null): array
    {
        return $this->listedValues(self::TABLE, 'name', $pageId, $filter);
    }

    /**
     * @return string[] the values of a column of the records the record list shows on a page, sorted
     */
    protected function listedValues(string $table, string $column, int $pageId, ?array $filter = null): array
    {
        $values = array_map('strval', array_column($this->listedRows($table, $pageId, $filter), $column));
        sort($values);

        return $values;
    }

    /**
     * The rows of the query of the record list, each of them overlaid with its version in the workspace like
     * `DatabaseRecordList::getTable()` does it.
     *
     * @return list<array<string, mixed>>
     */
    protected function listedRows(string $table, int $pageId, ?array $filter = null): array
    {
        $rows = [];
        $result = $this->createRecordListQuery($table, $pageId, $filter)->executeQuery();
        while ($row = $result->fetchAssociative()) {
            BackendUtility::workspaceOL($table, $row, $this->backendUser->workspace, true);
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * The number the record list shows in the heading of the table and uses for its pagination.
     */
    protected function countedRows(string $table, int $pageId, ?array $filter = null): int
    {
        return (int)$this->createRecordListQuery($table, $pageId, $filter, false)->count('*')->resetOrderBy()->executeQuery()->fetchOne();
    }

    /**
     * The query of the record list for the single table view of a table, with the listeners of this extension.
     */
    protected function createRecordListQuery(string $table, int $pageId, ?array $filter, bool $addSorting = true): QueryBuilder
    {
        if ($filter === null) {
            unset($this->backendUser->uc['recordlist_filter'][$table]);
        } else {
            $this->backendUser->uc['recordlist_filter'][$table] = $filter;
        }
        $request = (new ServerRequest('https://example.com/typo3/module/content/records', 'GET'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withQueryParams(['id' => $pageId, 'table' => $table]);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $recordList = GeneralUtility::makeInstance(DatabaseRecordList::class);
        $recordList->setRequest($request);
        $recordList->start($pageId, $table, 1, '', 0, 100);

        return $recordList->getQueryBuilder($table, ['*'], $addSorting, 0, 100);
    }
}
