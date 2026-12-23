<?php

// Sample data for the demo. All of it is made up.
// The phone numbers use ranges Australia keeps free for fiction.
return [
    'customers' => [
        // name, phone, street, suburb
        ['Marlow Whitcombe', '0491 570 006', '14 Lorikeet Street', 'Adamstown'],
        ['Priya Raghunath', '0491 570 156', '3/82 Harbour Lane', 'Wickham'],
        ['Tide & Table Cafe', '(02) 5550 1177', '9 Breakwater Parade', 'Newcastle East'],
        ['Owen Dabrowski', '0491 570 157', '27 Cooks Hill Road', 'Cooks Hill'],
        ['Saltbush Physio', '(02) 5550 0163', '118 Beaumont Row', 'Hamilton'],
        ['Hana Yoshikawa', '0491 570 158', '5 Fernleigh Close', 'Kotara'],
        ['Corrigan Family Trust', '0491 570 159', '40 Ridgeline Drive', 'Charlestown'],
        ['Little Gumnut Childcare', '(02) 5550 0191', '66 Station Street', 'Waratah'],
        ['Desmond Achterberg', '0491 570 110', '12 Pelican Court', 'Belmont'],
        ['Mei-Lin Forsyth', '0491 570 313', '31 Quarry Street', 'Merewether'],
        ['Rosella Body Corporate', '(02) 5550 0128', '200 Hunter Terrace', 'Newcastle West'],
        ['Tobias Nkemelu', '0491 570 737', '8 Wattlebird Way', 'Fletcher'],
    ],

    'enquiries' => [
        // customer, title, details, source, hours ago
        [5, 'Kitchen downlights flicker', 'Four of the eight flicker when the oven is on. Started last weekend.', 'phone', 3],
        [7, 'Test and tag, 60 items', 'Needs doing before we reopen in January. After 6 pm suits best.', 'website', 20],
        [11, 'EV charger in the garage', 'Single phase, 7 kW. Switchboard is on the other side of the house, about 18 m away.', 'website', 27],
        [8, 'Power to a garden shed', 'Two outlets and a light. Trench is already dug.', 'referral', 52],
    ],

    'quotes' => [
        [
            'customer' => 9, 'title' => 'Ceiling fans, three bedrooms', 'status' => 'accepted', 'sent' => 24, 'decided' => 20,
            'job' => ['day' => 0, 'at' => '07:30', 'crew' => 'Jono', 'notes' => 'Side gate. Dog is friendly.'],
            'lines' => [['Supply 1300 mm ceiling fan, white', 3, 'each', 289], ['Install and balance, existing wiring', 3, 'each', 165]],
        ],
        [
            'customer' => 4, 'title' => 'Treatment room power and data', 'status' => 'accepted', 'sent' => 19, 'decided' => 16,
            'job' => ['day' => 1, 'at' => '08:00', 'crew' => 'Jono, Asha'],
            'lines' => [['Double outlet, supply and fit', 6, 'each', 118.5], ['Cat 6 data point, tested', 4, 'each', 142], ['Patch panel tidy-up', 2.5, 'hour', 110]],
        ],
        [
            'customer' => 3, 'title' => 'Outdoor lights on a sensor', 'status' => 'declined', 'sent' => 21, 'decided' => 15,
            'lines' => [['Twin floodlight with sensor', 2, 'each', 134], ['Install, single storey', 3, 'hour', 110]],
        ],
        [
            'customer' => 6, 'title' => 'Smoke alarms, whole house', 'status' => 'accepted', 'sent' => 15, 'decided' => 12,
            'job' => ['day' => 2, 'at' => '10:30', 'crew' => 'Asha'],
            'lines' => [['Interconnected photoelectric alarm', 5, 'each', 148], ['Install, test and certificate', 1, 'job', 320]],
        ],
        [
            'customer' => 0, 'title' => 'Hot water circuit repair', 'status' => 'sent', 'sent' => 34,
            'lines' => [['Find fault and replace isolator', 2, 'hour', 110], ['Weatherproof isolator', 1, 'each', 64.9]],
        ],
        [
            'customer' => 2, 'title' => 'Coffee machine circuit, 32 amp', 'status' => 'accepted', 'sent' => 11, 'decided' => 9,
            'job' => ['day' => 3, 'at' => '06:00', 'crew' => 'Jono, Asha', 'notes' => 'Finish before the cafe opens at 9.'],
            'lines' => [['Dedicated 32 amp circuit, 14 m run', 1, 'job', 890], ['Isolation switch at the bench', 1, 'each', 96]],
        ],
        [
            'customer' => 10, 'title' => 'Car park lighting, level 1', 'status' => 'sent', 'sent' => 27,
            'notes' => 'Price allows for two night shifts so the car park stays open.',
            'lines' => [['LED batten, weatherproof, 1200 mm', 24, 'each', 112], ['Remove old fittings and recycle', 24, 'each', 18.5], ['Install, two people, night rate', 16, 'hour', 165], ['Emergency exit light, tested', 4, 'each', 186, true]],
        ],
        [
            'customer' => 1, 'title' => 'Apartment safety switch upgrade', 'status' => 'accepted', 'sent' => 8, 'decided' => 6,
            'job' => ['day' => 4, 'at' => '13:00', 'crew' => 'Asha'],
            'lines' => [['Combined safety switch, supply and fit', 4, 'each', 126], ['Test every circuit and label the board', 1, 'job', 180]],
        ],
        [
            'customer' => 11, 'title' => 'Switchboard replacement', 'status' => 'accepted', 'sent' => 6, 'decided' => 1,
            'job' => [],
            'notes' => 'Power will be off for about five hours.',
            'lines' => [['New 24-pole switchboard', 1, 'each', 465], ['Safety switches, one per circuit', 9, 'each', 84], ['Labour, two people', 6.5, 'hour', 195], ['Surge protection', 1, 'each', 238, true]],
        ],
        [
            'customer' => 7, 'title' => 'Playroom light replacement', 'status' => 'accepted', 'sent' => 5, 'decided' => 0,
            'job' => [],
            'lines' => [['LED panel, 600 x 600, low glare', 8, 'each', 129], ['Install outside opening hours', 5, 'hour', 140]],
        ],
        [
            'customer' => 9, 'title' => 'Heated towel rail and mirror light', 'status' => 'sent', 'sent' => 4,
            'lines' => [['Hard-wire towel rail, supplied by you', 1, 'each', 210], ['Mirror light, supply and fit', 1, 'each', 245], ['Seven-day timer', 1, 'each', 98, true]],
        ],
        [
            'customer' => 6, 'title' => 'Pool pump timer and outlet', 'status' => 'sent', 'sent' => 2,
            'lines' => [['Weatherproof outlet, 15 amp', 1, 'each', 188], ['Digital timer in enclosure', 1, 'each', 156], ['Labour', 1.75, 'hour', 110]],
        ],
        [
            'customer' => 3, 'title' => 'Verandah lights and switch', 'status' => 'draft',
            'lines' => [['Bulkhead light, coastal grade', 4, 'each', 92.4], ['Two-way switching', 1, 'job', 230]],
        ],
        [
            'customer' => 2, 'title' => 'Kitchen exhaust fan wiring', 'status' => 'draft',
            'lines' => [['Three-phase supply to rooftop fan', 1, 'job', 1480], ['Speed controller', 1, 'each', 395]],
        ],
    ],
];
