<?php

// Clearer wording for multi-page selection: ticking the header box selects
// this page, then this link selects every matching record on every page.
return [

    'selection_indicator' => [

        'actions' => [

            'select_all' => [
                'label' => 'Select all :count across every page',
            ],

            'deselect_all' => [
                'label' => 'Clear selection',
            ],

        ],

    ],

];
