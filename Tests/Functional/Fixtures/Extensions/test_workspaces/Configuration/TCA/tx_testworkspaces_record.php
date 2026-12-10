<?php

return [
    'ctrl' => [
        'title' => 'Workspace record',
        'label' => 'name',
        'delete' => 'deleted',
        'versioningWS' => true,
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => [
        '1' => ['showitem' => 'name, title, topic, topics, categories, children'],
    ],
    'columns' => [
        'name' => ['label' => 'Name', 'config' => ['type' => 'input']],
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'topic' => [
            'label' => 'Topic',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'tx_testworkspaces_topic',
                'items' => [['label' => '', 'value' => 0]],
            ],
        ],
        'topics' => [
            'label' => 'Topics',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'tx_testworkspaces_topic',
            ],
        ],
        'categories' => ['label' => 'Categories', 'config' => ['type' => 'category']],
        'children' => [
            'label' => 'Children',
            'config' => ['type' => 'inline', 'foreign_table' => 'tx_testworkspaces_child', 'foreign_field' => 'parent'],
        ],
    ],
];
