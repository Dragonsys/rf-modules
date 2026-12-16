<?php

declare(strict_types=1);

/**
 * Ashen Baronies' wording. It overrides lines of RealmForge's lang/engine/en.php in the voice of the wasteland and
 * names every item of the ruleset ('name.<key>'). All of it is written new for this game.
 */
return [
    // the names of the colour themes players choose from
    'theme.ember' => 'Ember',
    'theme.charter' => 'Charter',

    // names for the things and pages the engine names (RealmForge 0.4)
    'term.empire' => 'barony',
    'term.empires' => 'baronies',
    'term.land' => 'regions',
    'term.acre' => 'region',
    'term.acres' => 'regions',
    'term.alliance' => 'compact',
    'term.alliances' => 'compacts',
    'page.found' => 'Claim your barony',
    'page.war' => 'Warfront',
    'page.diplomacy' => 'Treaties',
    'page.market' => 'Region market',
    'page.messages' => 'Dispatches',
    'page.rankings' => 'Barons\' standing',
    'page.news' => 'Ash news',
    'page.hall_of_fame' => 'Hall of Barons',
    // treaty lines: each treaty's name already says what it is, so it isn't followed by the word for a treaty
    'news.treaty_offered' => '{empire} proposes the {type}.',
    'news.treaty_signed' => '{first} and {second} signed the {type}.',
    'news.treaty_broken' => '{empire} ended the {type} with {other}.',
    'news.treaty_accepted' => '{empire} accepted the {type}; it is now in force.',
    'news.treaty_declined' => '{empire} turned down the {type}.',
    'done.propose_treaty' => 'You proposed the {type} to {target}.',
    'error.treaty_peace' => 'Your {type} with {name} forbids hostile acts. End it first.',
    'error.treaty_limit' => '{name} already has the {type} with {max} others, the most allowed.',
    'error.treaty_requires' => 'The {type} with {name} needs the {needs} in force first; it then takes its place.',
    // what a day brings
    'event.explored' => 'Your work gangs cleared {acres} {term.acre:acres} of ash into {land_type}.',
    'event.produced' => 'The barony brought in {amount} {target}.',
    'event.taxes' => 'The settlements paid {amount} {resource} in tithes this year.',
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
    'name.tech' => 'Tech points',
    // regions
    'name.coast' => 'Salt coasts',
    'name.ridge' => 'Ore ridges',
    'name.desert' => 'Sun flats',
    'name.farm' => 'Farmland',
    'name.river' => 'River valleys',
    'name.foundry' => 'Foundries',
    'name.city' => 'Cities',
    'name.lab' => 'Labs',
    // troops and spies
    'name.infantry' => 'Infantry',
    'name.jet' => 'Jets',
    'name.turret' => 'Turrets',
    'name.tank' => 'Tanks',
    'name.spy' => 'Spies',
    // what a turn is spent on
    'action.arm_infantry' => 'Foundries: infantry',
    'action.arm_jets' => 'Foundries: jets',
    'action.arm_turrets' => 'Foundries: turrets',
    'action.arm_tanks' => 'Foundries: tanks',
    // attacks and espionage
    'name.assault' => 'Assault',
    'name.strike' => 'Lightning strike',
    'name.siege' => 'Siege',
    'name.scout' => 'Scout',
    'name.unrest' => 'Stir unrest',
    'name.desertion' => 'Buy deserters',
    'name.dread' => 'Sow dread',
    'name.sabotage' => 'Sabotage the stores',
    // treaties
    'name.toll' => 'Toll pact',
    'name.guarded' => 'Guarded trade',
    'name.open' => 'Open roads',
    'name.watch' => 'Watch pact',
    'name.works' => 'Works pact',
    'name.shield' => 'Shield pact',
    // popular support
    'level.loyal' => 'Loyal',
    'level.uneasy' => 'Uneasy',
    'level.rioting' => 'Rioting',
    'level.civil_war' => 'In civil war',
    // honours
    'hall.honour.widest' => 'Widest barony',
    'hall.honour.mightiest' => 'Mightiest army',
    'hall.honour.most_people' => 'Most people',
    // the barony's own rules in the Bonuses in force panel; a region reads "Regions (Ore ridges)"
    'rule.region' => 'Regions',
    'rule.tech' => 'Tech level',
    'rule.tax' => 'The tithe',

    // falling and starting over
    'reason.overrun' => 'it was overrun, with no army left to hold its regions',
    'reason.abdicated' => 'its baron gave up the seat',
    'status.dead' => 'In ashes',
    // the Round page's Falling section (RealmForge 0.4); "the day after" is defeat.restart.cooldown_hours, 24
    'round.note.defeat' => 'A barony with no army left that loses a battle is overrun: every region goes to the attacker, and the barony lies in ashes.',
    'round.fmt.abdicate' => 'A baron may give up the seat, and the barony then lies in ashes.',
    'round.fmt.restart_wait' => 'A fresh barony may be founded {times} a round, the day after the old one fell.',
];
