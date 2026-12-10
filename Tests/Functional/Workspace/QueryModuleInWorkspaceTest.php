<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use GeorgRinger\RecordlistFilter\Query\QueryService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Module\ModuleProvider;

/**
 * The query module searches the live records of all pages. The records are described in the parent class.
 */
final class QueryModuleInWorkspaceTest extends AbstractWorkspaceTestCase
{
    private const MODULE = 'system_database_recordlist_query';

    #[Test]
    public function theModuleCanOnlyBeReachedInTheLiveWorkspace(): void
    {
        $moduleProvider = $this->get(ModuleProvider::class);

        self::assertTrue($moduleProvider->accessGranted(self::MODULE, $this->backendUser));

        $this->switchToWorkspace(self::WORKSPACE);

        // The core redirects a request for a module that is not granted to another module
        self::assertFalse($moduleProvider->accessGranted(self::MODULE, $this->backendUser));
    }

    public static function ruleProvider(): \Generator
    {
        // The live records that match, by uid
        yield 'text' => ['title', 'equal', 'match', ['1', '4', '6', '8']];
        yield 'related records in an MM table' => ['categories', 'has', '1', ['1', '4', '6', '8']];
        // The live records that have a child record
        yield 'child records' => ['children', 'is_not_empty', '', ['11', '13', '14', '15', '16']];
    }

    /**
     * @param string[] $expectedUids
     */
    #[Test]
    #[DataProvider('ruleProvider')]
    public function theModuleFindsTheLiveRecordsWhateverWorkspacesHold(string $field, string $operator, string $value, array $expectedUids): void
    {
        $result = $this->get(QueryService::class)->search(self::TABLE, self::rule($field, $operator, $value), [], 1);

        self::assertSame($expectedUids, array_column($result->rows, 'uid'));
        self::assertSame(count($expectedUids), $result->total);
    }

    #[Test]
    public function withoutRulesTheModuleFindsEveryLiveRecordAndNoVersion(): void
    {
        $result = $this->get(QueryService::class)->search(self::TABLE, ['rules' => []], [], 1);

        self::assertSame([1, 2, 3, 4, 5, 6, 7, 8, 10, 11, 12, 13, 14, 15, 16], array_map('intval', array_column($result->rows, 'uid')));
    }
}
