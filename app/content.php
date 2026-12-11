<?php
declare(strict_types=1);

function sample_prompts(): array
{
    return [
        [
            'label' => 'A day with taste',
            'text' => 'Plan this like Roadtrippers, but open in Google Maps.',
        ],
        [
            'label' => 'The corridor',
            'text' => "Keep the exact corridor; don't let Google reroute me.",
        ],
        [
            'label' => 'Many stops',
            'text' => 'Plan my 12 stops and end at home.',
        ],
        [
            'label' => 'The file',
            'text' => 'Give me a GPX with all my stops included.',
        ],
    ];
}

function trip_examples(): array
{
    return [
        ['Bathroom stops every 90 minutes.', 'A rhythm for a long day, not a list of pins.'],
        ['Find a kid-friendly lunch stop.', 'Search along the route for the kind of place you mean.'],
        ["Keep the exact corridor; don't let Google reroute me.", 'Hold the roads when the path itself is the instruction.'],
        ['Truck route, 12-foot height.', 'A limit the plan should respect before you are under a bridge.'],
        ['Plan my 12 stops and end at home.', 'Order a full day, then finish where you started.'],
        ['Give me a GPX with all my stops included.', 'Take the path with you when an app would redraw it.'],
    ];
}

function navigators(): array
{
    return [
        [
            'name' => 'Google Maps',
            'summary' => 'A familiar default when the drive is straightforward.',
            'limit' => 'Mobile links may cap the handoff at three waypoints. The product says so before you leave.',
        ],
        [
            'name' => 'Apple Maps',
            'summary' => 'A clean handoff when the destination and how you travel are the brief.',
            'limit' => 'Best read as a destination handoff, not as a guarantee that every bend of the plan survives.',
        ],
        [
            'name' => 'Waze',
            'summary' => 'Use it when you want Waze for a single destination.',
            'limit' => 'Waze has no multi-stop handoff. A day with many stops needs a different app.',
        ],
        [
            'name' => 'HERE WeGo',
            'summary' => 'The practical choice when the day has many stops and their order matters.',
            'limit' => 'HERE WeGo can carry up to 100 stops, which makes it the handoff for a full itinerary.',
        ],
        [
            'name' => 'Organic Maps',
            'summary' => 'An offline-friendly handoff through that app’s own route links.',
            'limit' => 'Check the device when the trip depends on several stops or a specific travel mode.',
        ],
        [
            'name' => 'A route file',
            'summary' => 'Export the path when you do not want another app to recalculate it.',
            'limit' => 'A GPX keeps the corridor and the stops. It is a file of the plan, not a live traffic engine.',
        ],
    ];
}

function kept_things(): array
{
    return [
        [
            'title' => 'Preferences',
            'text' => 'Some requests belong to every drive. Some belong to Tuesday. RoadMuse can keep both, and it can tell you when a preference still needs a closer look.',
        ],
        [
            'title' => 'Places',
            'text' => 'Save the addresses you use — home, the yard, the turn you always take — and bring them back without retyping the day.',
        ],
        [
            'title' => 'Earlier trips',
            'text' => 'A plan you already made stays available, so the next version starts from the last one instead of a blank page.',
        ],
    ];
}

function press_boilerplate(): string
{
    return 'RoadMuse is an AI route planner. You describe a trip in ordinary language — the stops, the limits, the roads you want to keep — and RoadMuse turns that into a route you can review. When the plan is right, you open it in the navigator you already use, or export the path. The product is at roadmuse.ai. This website is the public introduction.';
}
