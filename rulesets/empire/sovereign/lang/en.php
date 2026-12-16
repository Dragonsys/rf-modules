<?php

declare(strict_types=1);

/**
 * Sovereign Stars' wording. It overrides lines of RealmForge's lang/engine/en.php in the voice of a star empire and
 * names every item of the ruleset by kind ('land_type.<key>', 'unit.<key>' and so on). All of it is written new for
 * this game; a turn is a year, people are counted in millions and food in megatons.
 */
return [
    // the names of the colour themes players choose from
    'theme.deepspace' => 'Deep space',
    'theme.bridge' => 'Bridge',

    // names for the things and pages the engine names (RealmForge 0.4)
    'term.land' => 'planets',
    'term.acre' => 'planet',
    'term.acres' => 'planets',
    'term.alliance' => 'coalition',
    'term.alliances' => 'coalitions',
    'term.treaty' => 'accord',
    'term.treaties' => 'accords',
    'page.war' => 'Fleet command',
    'page.diplomacy' => 'Accords',
    'page.market' => 'Exchange',
    'page.offers' => 'Passing freighters',
    'page.messages' => 'Transmissions',
    'page.rankings' => 'Galactic standings',
    'page.news' => 'Galactic news',
    'page.hall_of_fame' => 'Hall of Sovereigns',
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
    // what a year brings
    'event.produced' => 'Your worlds yielded {amount} {target} this year.',
    'event.earnings' => 'Visitors and trade on your worlds brought in {amount} credits.',
    'event.taxes' => 'Your treasury collected {amount} {resource} in taxes.',
    'event.upkeep' => 'Keeping the empire running cost {amount} {resource}.',
    'event.unpaid' => 'The treasury fell {short} {resource} short of the year\'s bills.',
    'event.fed' => 'Your people and troops ate {amount} megatons of food.',
    'event.famine' => 'Famine: the stores were {short} megatons short, and {lost} million people starved.',
    'event.people' => 'Population: {born} million born, {came} million arrived, {died} million died and {left} million left ({change} million in all).',
    'event.civil_war' => 'Civil war: rebels seized {planets} {term.acre:planets}, and {people} million people were lost.',
    'event.unrest_worse' => 'Order slips across your worlds: the empire is now in {level}.',
    'event.unrest_better' => 'Order returns to your worlds: the empire is now in {level}.',
    'news.founded' => 'A new power rises among the stars: {empire}.',
    'news.famine' => 'Famine: the stores were {short} megatons short, and {lost} million people starved.',
    'news.unpaid' => 'The treasury could not meet {short} {resource} of the year\'s bills.',
    'news.unrest_worse' => 'Order slipped across your worlds: the empire is now in {level}.',
    'news.unrest_better' => 'Order returned to your worlds: the empire is now in {level}.',
    'news.daily_prize' => 'Your empire led the galaxy today (place {rank}) and receives the Sovereign\'s Purse.',
    'news.module.lottery.won' => 'The Stellar Draw came up {numbers}. Your ticket ({ticket}) matched {matches} and paid {prize} {resource}.',
    'news.module.lottery.lost' => 'The Stellar Draw came up {numbers}. Your ticket ({ticket}) matched {matches} and paid nothing.',
    'news.module.lottery.jackpot' => '{empire} won the Stellar Draw jackpot of {prize} {resource} with {numbers}.',

    // stores
    'resource.credits' => 'Credits',
    'resource.food' => 'Food',
    'resource.command' => 'Flagship (% built)',

    // planets
    'name.planet' => 'Planet',
    'land_type.ore' => 'Mining world',
    'land_type.tourism' => 'Resort world',
    'land_type.petroleum' => 'Fuel world',
    'land_type.food' => 'Farm world',
    'land_type.urban' => 'City world',
    'land_type.education' => 'Academy world',
    'land_type.research' => 'Laboratory world',
    'land_type.government' => 'Capitol world',
    'land_type.supply' => 'Shipyard world',
    'land_type.antipollution' => 'Scrubber world',

    // craft
    'unit.soldier' => 'Marines',
    'unit.fighter' => 'Strikecraft',
    'unit.station' => 'Orbital forts',
    'unit.general' => 'Commanders',
    'unit.carrier' => 'Tenders',
    'unit.heavy' => 'Battlecruisers',
    'unit.light' => 'Frigates',
    'unit.agent' => 'Operatives',

    // a year's shipyard order
    'action.supplysoldier' => 'Shipyards: marines',
    'action.supplyfighter' => 'Shipyards: strikecraft',
    'action.supplystation' => 'Shipyards: orbital forts',
    'action.supplygeneral' => 'Shipyards: commanders',
    'action.supplycarrier' => 'Shipyards: tenders',
    'action.supplyheavy' => 'Shipyards: battlecruisers',

    // war and covert work
    'attack_type.invasion' => 'Invasion',
    'attack_type.ambush' => 'Raid by marines',
    'op.spy' => 'Gather intelligence',
    'op.insurgents' => 'Arm the rebels',
    'op.dissension' => 'Sow desertion',
    'op.demoralize' => 'Break their spirit',
    'op.bombing' => 'Burn the food stores',
    'op.hostages' => 'Seize hostages',

    // treaties
    'treaty.neutrality' => 'Non-aggression accord',
    'treaty.freetrade' => 'Open lanes accord',
    'treaty.minor' => 'Mutual aid pact',
    'treaty.total' => 'Full defence pact',
    'treaty.armed' => 'Marine defence pact',
    'treaty.cruiser' => 'Battlecruiser screen',

    // the ladder
    'level.peaceful' => 'calm',
    'level.mild' => 'murmurs of dissent',
    'level.riots' => 'scattered riots',
    'level.demonstrations' => 'mass protests',
    'level.conflict' => 'open factional strife',
    'level.violence' => 'armed uprisings',
    'level.revolution' => 'revolution',
    'level.coup' => 'a military junta',

    // honours
    'hall.honour.planets' => 'Widest dominion',
    'hall.honour.weapons' => 'Mightiest fleet',
    'hall.honour.people' => 'Most populous',
    // passing freighters (RealmForge 0.4's offers)
    'offer.grain_freighter' => 'A grain freighter',
    'offer.grain_freighter.desc' => 'A bulk freighter has dropped out of the void above your capitol with holds full of grain. Its captain will sell 100 megatons at half the market price before the ship moves on.',
    'offer.food_hauler' => 'A food hauler',
    'offer.food_hauler.desc' => 'A hauler bound for the famine worlds is buying food. Its captain pays nearly twice what the market would for 100 megatons from your stores.',
    'offer.merchant_convoy' => 'A merchant convoy',
    'offer.merchant_convoy.desc' => 'A merchant convoy asks leave to trade on your worlds. Grant it a charter, and the trade it brings lifts your tax and the credits of your worlds by 5% for a day.',
    // the empire's own rules in the Bonuses in force panel
    'rule.inflation' => 'Size of the empire',
    'rule.research' => 'Laboratory worlds',
];
