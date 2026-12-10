<?php

return [
    'ctrl' => [
        'title' => 'Workspace child',
        'label' => 'title',
        'delete' => 'deleted',
        'versioningWS' => true,
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => [
        '1' => ['showitem' => 'title'],
    ],
    'columns' => [
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'parent' => ['config' => ['type' => 'passthrough']],
    ],
];
