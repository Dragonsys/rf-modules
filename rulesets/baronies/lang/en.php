<?php

declare(strict_types=1);

/**
 * Ashen Baronies' wording. It overrides lines of RealmForge's lang/engine/en.php in the voice of the wasteland and
 * names every item of the ruleset ('name.<key>'). All of it is written new for this game.
 */
return [
    // what a day brings
    'event.explored' => 'Your work gangs cleared {acres} acres of ash into {land_type}.',
    'event.produced' => 'The barony brought in {amount} {target}.',
    'event.taxes' => 'The settlements paid {amount} {resource} in tithes.',
    'event.fed' => 'Your people and troops ate {amount} rations.',
    'event.famine' => 'Hunger: you were {short} rations short and {lost} people did not see the morning.',
    'event.population' => 'Your people grew by {change} (shelter for {capacity}).',
    'event.decay' => '{amount} {resource} rotted in the stores.',
    'event.unrest_worse' => 'Support for your rule slips: your people are now {level}.',
    'event.unrest_better' => 'Support for your rule returns: your people are now {level}.',
    'news.founded' => 'A new banner rises over the ash: the barony of {empire}.',
    'news.famine' => 'Hunger: you were {short} rations short and {lost} people did not see the morning.',
    'news.unrest_worse' => 'Support for your rule slipped: your people are now {level}.',
    'news.unrest_better' => 'Support for your rule returned: your people are now {level}.',

    // stores
    'name.gold' => 'Gold',
    'name.food' => 'Rations',
    // regions
    'name.farmland' => 'Farmland',
    'name.mines' => 'Mines',
    'name.towns' => 'Settlements',
    'name.barracks' => 'Barracks',
    'name.labs' => 'Labs',
    'name.fortified' => 'Fortified zones',
    // troops and spies
    'name.infantry' => 'Infantry',
    'name.armour' => 'Armour',
    'name.aircraft' => 'Aircraft',
    'name.missile' => 'Missiles',
    'name.spy' => 'Spies',
    // what a turn is spent on
    'action.harvest' => 'Work the fields',
    'action.levy' => 'Levy the settlements',
    'action.drill' => 'Drill recruits',
    'action.reclaim' => 'Reclaim the ash',
    // attacks and espionage
    'name.assault' => 'Assault',
    'name.raid' => 'Raid',
    'name.scout' => 'Scout',
    'name.demoralize' => 'Sow dread',
    'name.poison' => 'Poison the rations',
    'name.pilfer' => 'Rob the vaults',
    // treaties
    'name.truce' => 'Truce',
    'name.route' => 'Trade route',
    // popular support
    'level.loyal' => 'Loyal',
    'level.uneasy' => 'Uneasy',
    'level.restive' => 'Restive',
    'level.rebellious' => 'Rebellious',
    // honours
    'hall.honour.widest' => 'Widest barony',
    'hall.honour.mightiest' => 'Mightiest army',
    'hall.honour.most_people' => 'Most people',
];
