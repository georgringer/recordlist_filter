<?php

return [
    'ctrl' => [
        'title' => 'Topic',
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
    ],
];
