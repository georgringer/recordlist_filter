<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Versioning\VersionState;

/**
 * The other tests of this folder rely on what the DataHandler made of the records in the workspaces. This is what
 * they rely on, see the parent class for the story of each record.
 */
final class ScenarioTest extends AbstractWorkspaceTestCase
{
    #[Test]
    public function theWorkspacesHoldTheRecordsInTheExpectedStates(): void
    {
        self::assertSame([
            'changed-to-match: changed in workspace 1',
            'changed-to-other: changed in workspace 1',
            'deleted: deleted in workspace 1',
            'moved-away: moved in workspace 1',
            'moved-here: moved in workspace 1',
            'new: new in workspace 1',
            'child-added: changed in workspace 1',
            'parent-changed: changed in workspace 1',
            'parent-moved: moved in workspace 1',
            'changed-elsewhere: changed in workspace 2',
            'new-elsewhere: new in workspace 2',
        ], $this->describeRowsOfWorkspaces(self::TABLE, 'name'));
    }

    #[Test]
    public function theWorkspacesHoldTheChildRecordsInTheExpectedStates(): void
    {
        self::assertSame([
            'child of child-added: new in workspace 1',
            'child of child-deleted: deleted in workspace 1',
            'child of parent-changed: changed in workspace 1',
            'child of parent-moved: moved in workspace 1',
            'child of child-deleted-elsewhere: deleted in workspace 2',
        ], $this->describeRowsOfWorkspaces('tx_testworkspaces_child', 'title'));
        // The image of the website user image-deleted
        self::assertSame(['fe_users: deleted in workspace 1'], $this->describeRowsOfWorkspaces('sys_file_reference', 'tablenames'));
    }

    #[Test]
    public function theWorkspacesHoldTheTopicsInTheExpectedStates(): void
    {
        self::assertSame([
            'Renamed (workspace title): changed in workspace 1',
            'New in the workspace: new in workspace 1',
            'Deleted in the workspace: deleted in workspace 1',
            'Renamed elsewhere (other title): changed in workspace 2',
            'New elsewhere: new in workspace 2',
        ], $this->describeRowsOfWorkspaces('tx_testworkspaces_topic', 'title'));
    }

    #[Test]
    public function withoutAFilterTheRecordListShowsWhatTheWorkspacesHold(): void
    {
        self::assertSame(
            ['changed-elsewhere', 'changed-to-match', 'changed-to-other', 'deleted', 'moved-away', 'unchanged', 'unchanged-other'],
            $this->listedNames(self::LISTED_PAGE)
        );
        self::assertSame(['moved-here'], $this->listedNames(self::OTHER_PAGE));

        $this->switchToWorkspace(self::WORKSPACE);

        // A record that is deleted in the workspace stays in the list, the list marks it as deleted
        self::assertSame(
            ['changed-elsewhere', 'changed-to-match', 'changed-to-other', 'deleted', 'moved-here', 'new', 'unchanged', 'unchanged-other'],
            $this->listedNames(self::LISTED_PAGE)
        );
        self::assertSame(['moved-away'], $this->listedNames(self::OTHER_PAGE));
        self::assertSame(
            ['child-added', 'child-deleted', 'child-deleted-elsewhere', 'child-unchanged', 'no-child', 'parent-changed', 'parent-moved'],
            $this->listedNames(self::PARENTS_PAGE)
        );

        $this->switchToWorkspace(self::OTHER_WORKSPACE);

        self::assertSame(
            ['changed-elsewhere', 'changed-to-match', 'changed-to-other', 'deleted', 'moved-away', 'new-elsewhere', 'unchanged', 'unchanged-other'],
            $this->listedNames(self::LISTED_PAGE)
        );
    }

    /**
     * @return string[] the rows of a table that belong to a workspace, in the order they were created
     */
    private function describeRowsOfWorkspaces(string $table, string $labelColumn): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('*')->from($table)->where($queryBuilder->expr()->gt('t3ver_wsid', 0))->orderBy('uid')->executeQuery()->fetchAllAssociative();

        return array_map(static fn(array $row): string => sprintf(
            '%s: %s in workspace %d',
            $row[$labelColumn],
            match (VersionState::from((int)$row['t3ver_state'])) {
                VersionState::DEFAULT_STATE => 'changed',
                VersionState::NEW_PLACEHOLDER => 'new',
                VersionState::DELETE_PLACEHOLDER => 'deleted',
                VersionState::MOVE_POINTER => 'moved',
            },
            $row['t3ver_wsid']
        ), $rows);
    }
}
