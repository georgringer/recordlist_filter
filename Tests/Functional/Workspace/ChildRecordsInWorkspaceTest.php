<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Inline records and files are rows of another table that point to their record. A rule counts them as the workspace
 * has them. The records of `PARENTS_PAGE`, their child records and the website users are described in the parent class.
 */
final class ChildRecordsInWorkspaceTest extends AbstractWorkspaceTestCase
{
    // The records of the page that have a child record and those that have none, as each workspace shows them
    private const LIVE_WITH_CHILD = ['child-deleted', 'child-deleted-elsewhere', 'child-unchanged', 'parent-changed'];
    private const LIVE_WITHOUT_CHILD = ['child-added', 'no-child'];
    private const WORKSPACE_WITH_CHILD = ['child-added', 'child-deleted-elsewhere', 'child-unchanged', 'parent-changed', 'parent-moved'];
    private const WORKSPACE_WITHOUT_CHILD = ['child-deleted', 'no-child'];
    private const OTHER_WORKSPACE_WITH_CHILD = ['child-deleted', 'child-unchanged', 'parent-changed'];
    private const OTHER_WORKSPACE_WITHOUT_CHILD = ['child-added', 'child-deleted-elsewhere', 'no-child'];

    public static function ruleProvider(): \Generator
    {
        yield 'is not empty' => ['is_not_empty', '', true];
        yield 'is empty' => ['is_empty', '', false];
        // The child that moved with parent-moved has two rows, the live one and the one in the workspace: it is one child
        yield 'count equal one' => ['count_equal', '1', true];
    }

    #[Test]
    #[DataProvider('ruleProvider')]
    public function liveChildRecordsCountWhateverWorkspacesHold(string $operator, string $value, bool $findsRecordsWithChild): void
    {
        self::assertSame(
            $findsRecordsWithChild ? self::LIVE_WITH_CHILD : self::LIVE_WITHOUT_CHILD,
            $this->listedNames(self::PARENTS_PAGE, self::rule('children', $operator, $value))
        );
    }

    #[Test]
    #[DataProvider('ruleProvider')]
    public function inAWorkspaceChildRecordsCountAsTheWorkspaceHasThem(string $operator, string $value, bool $findsRecordsWithChild): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame(
            $findsRecordsWithChild ? self::WORKSPACE_WITH_CHILD : self::WORKSPACE_WITHOUT_CHILD,
            $this->listedNames(self::PARENTS_PAGE, self::rule('children', $operator, $value))
        );
    }

    #[Test]
    #[DataProvider('ruleProvider')]
    public function childRecordsAreNotAffectedByWhatAnotherWorkspaceHolds(string $operator, string $value, bool $findsRecordsWithChild): void
    {
        $this->switchToWorkspace(self::OTHER_WORKSPACE);

        self::assertSame(
            $findsRecordsWithChild ? self::OTHER_WORKSPACE_WITH_CHILD : self::OTHER_WORKSPACE_WITHOUT_CHILD,
            $this->listedNames(self::PARENTS_PAGE, self::rule('children', $operator, $value))
        );
    }

    #[Test]
    public function theFilesOfATableWithoutVersionsCountAsTheWorkspaceHasThem(): void
    {
        $filter = self::rule('image', 'is_not_empty');

        self::assertSame(['image-deleted', 'with-image'], $this->listedValues('fe_users', 'username', self::ROOT_PAGE, $filter));

        $this->switchToWorkspace(self::WORKSPACE);

        self::assertSame(['with-image'], $this->listedValues('fe_users', 'username', self::ROOT_PAGE, $filter));
        self::assertSame(['with-image'], $this->listedValues('fe_users', 'username', self::ROOT_PAGE, self::rule('image', 'count_equal', '1')));
    }
}
