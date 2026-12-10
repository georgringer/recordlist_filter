<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use GeorgRinger\RecordlistFilter\Filter\Field\RelationOptionsLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * The records offered as the value of a relation are those the editor can relate to: live the live records, in a
 * workspace the records as that workspace shows them. The topics are described in the parent class.
 */
final class RelationOptionsInWorkspaceTest extends AbstractWorkspaceTestCase
{
    public static function workspaceProvider(): \Generator
    {
        yield 'live' => [self::LIVE, [
            3 => 'Deleted in the workspace [3]',
            1 => 'Match [1]',
            2 => 'Renamed (live title) [2]',
            4 => 'Renamed elsewhere (live title) [4]',
        ]];
        // The renamed topic has its new title, still under the uid of the live record. The topic that is deleted
        // there is gone, the new one is offered.
        yield 'in the workspace' => [self::WORKSPACE, [
            1 => 'Match [1]',
            6 => 'New in the workspace [6]',
            2 => 'Renamed (workspace title) [2]',
            4 => 'Renamed elsewhere (live title) [4]',
        ]];
        yield 'in the other workspace' => [self::OTHER_WORKSPACE, [
            3 => 'Deleted in the workspace [3]',
            1 => 'Match [1]',
            9 => 'New elsewhere [9]',
            2 => 'Renamed (live title) [2]',
            4 => 'Renamed elsewhere (other title) [4]',
        ]];
    }

    /**
     * @param array<int, string> $expectedTopics
     */
    #[Test]
    #[DataProvider('workspaceProvider')]
    public function theOptionsAreTheRecordsOfTheWorkspace(int $workspaceId, array $expectedTopics): void
    {
        $this->switchToWorkspace($workspaceId);

        $options = $this->get(RelationOptionsLoader::class)->load('tx_testworkspaces_topic');

        self::assertSame($expectedTopics, array_map(static fn(array $option): string => $option['label'], $options));
    }

    #[Test]
    public function inAWorkspaceATableWithoutVersionsOffersItsRecords(): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        $options = $this->get(RelationOptionsLoader::class)->load('sys_workspace');

        self::assertSame(['Other workspace [2]', 'Workspace [1]'], array_column($options, 'label'));
    }
}
