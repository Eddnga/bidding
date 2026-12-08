<?php

// Icon Auctioneers case system settings.
// Workflow timelines follow the Auctioneers Rules, 1997 (rules 12 and 15).
// Have the firm's advocate confirm every timeline and template before go-live.
//
// Each step: key, label, docs it generates, the step its due date counts from,
// days after that step, and flags:
//   auto  = the system completes it when the date passes (redemption periods)
//   gap   = earliest lawful completion, in days after the "from" step
//   field = an agent can confirm it from the field app
//   sale  = completing it records the buyer and hammer price

return [

    'firm' => [
        'name' => 'Icon Auctioneers',
        'tagline' => 'Licensed Auctioneers (Class B) · Nairobi · Mombasa · Nakuru · Kisumu',
        'email' => 'info@iconauctions.co.ke',
        'phone' => '+254 722 488 446',
        'reg_prefix' => 'ICN',
    ],

    'flows' => [
        'movable' => [
            ['key' => 'reg', 'label' => 'Instruction recorded in register', 'docs' => ['register'], 'from' => null, 'days' => 0, 'stage' => 'Registered'],
            ['key' => 'proc', 'label' => 'Goods proclaimed & 7-day notice served', 'docs' => ['proclamation', 'notice7'], 'from' => 'reg', 'days' => 2, 'field' => true, 'stage' => 'Notice served'],
            ['key' => 'exp', 'label' => '7-day redemption period ends', 'docs' => [], 'from' => 'proc', 'days' => 7, 'auto' => true, 'stage' => 'Redemption period'],
            ['key' => 'remove', 'label' => 'Goods removed to yard', 'docs' => [], 'from' => 'exp', 'days' => 1, 'field' => true, 'stage' => 'Removal'],
            ['key' => 'advert', 'label' => 'Sale advertised', 'docs' => ['advert'], 'from' => 'remove', 'days' => 7, 'stage' => 'Advertised'],
            ['key' => 'sale', 'label' => 'Auction held', 'docs' => [], 'from' => 'advert', 'days' => 14, 'sale' => true, 'stage' => 'Sale'],
            ['key' => 'report', 'label' => 'Sale report & certificate of sale issued', 'docs' => ['salereport', 'cert'], 'from' => 'sale', 'days' => 2, 'stage' => 'Reporting'],
            ['key' => 'remit', 'label' => 'Proceeds remitted with itemised account', 'docs' => ['account'], 'from' => 'sale', 'days' => 15, 'stage' => 'Remittance'],
        ],
        'immovable' => [
            ['key' => 'reg', 'label' => 'Instruction recorded in register', 'docs' => ['register'], 'from' => null, 'days' => 0, 'stage' => 'Registered'],
            ['key' => 'notif', 'label' => 'Notification of sale with valuation prepared', 'docs' => ['notification'], 'from' => 'reg', 'days' => 3, 'stage' => 'Notice served'],
            ['key' => 'n45', 'label' => '45-day redemption notice served', 'docs' => ['notice45'], 'from' => 'notif', 'days' => 2, 'field' => true, 'stage' => 'Notice served'],
            ['key' => 'exp', 'label' => '45-day redemption period ends', 'docs' => [], 'from' => 'n45', 'days' => 45, 'auto' => true, 'stage' => 'Redemption period'],
            ['key' => 'advert', 'label' => 'Sale advertised in newspaper', 'docs' => ['advert'], 'from' => 'exp', 'days' => 3, 'stage' => 'Advertised'],
            ['key' => 'sale', 'label' => 'Auction held', 'docs' => [], 'from' => 'advert', 'days' => 14, 'gap' => 14, 'sale' => true, 'stage' => 'Sale'],
            ['key' => 'report', 'label' => 'Sale report & certificate of sale issued', 'docs' => ['salereport', 'cert'], 'from' => 'sale', 'days' => 2, 'stage' => 'Reporting'],
            ['key' => 'remit', 'label' => 'Proceeds remitted with itemised account', 'docs' => ['account'], 'from' => 'sale', 'days' => 15, 'stage' => 'Remittance'],
        ],
    ],

    'stages' => ['Registered', 'Notice served', 'Redemption period', 'Removal', 'Advertised', 'Sale', 'Reporting', 'Remittance'],

    'documents' => [
        'register' => 'Register entry',
        'proclamation' => 'Proclamation (Sale Form 2)',
        'notice7' => '7-day notification of sale (Sale Form 3)',
        'notification' => 'Notification of sale with valuation',
        'notice45' => '45-day redemption notice',
        'advert' => 'Auction advertisement',
        'salereport' => 'Report of sale',
        'cert' => 'Certificate of sale',
        'account' => 'Itemised account of proceeds',
        'receipt' => 'Official receipt',
        'feenote' => 'Fee note',
    ],

    'roles' => ['admin' => 'Administrator', 'office' => 'Office staff', 'agent' => 'Field agent'],

    'payment_methods' => ['M-Pesa', 'Bank transfer', 'Cheque', 'Cash'],
];
