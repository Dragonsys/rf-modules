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
    'event.discovery_warships' => 'Your laboratories finished a design, and {amount} new frigates left the slips.',
    'event.discovery_harvest' => 'Your laboratories bred a hardier grain: the harvest came in {amount} megatons richer.',
    'event.discovery_trade_secret' => 'Your laboratories sold a process to the merchant houses for {amount} credits.',
    'event.discovery_mothership' => 'Your laboratories solved the problem of the great hull: a mothership, the only one you will ever hold, joins the fleet.',
    'event.shared_tax' => 'The overseer took {amount} {resource} on top of this year\'s bills.',
    'news.shared_tax_payout' => 'The overseer paid back your share of the fund: {amount} {resource}.',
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
    'resource.deposits' => 'Bank deposits',
    'resource.nova_bomb' => 'Nova bombs',
    'resource.toxin_bomb' => 'Toxin bombs',
    'resource.psionic_bomb' => 'Mind bombs',
    'name.population' => 'People',
    'name.heavy' => 'Battlecruisers',
    'pool.overseer' => 'Overseer\'s fund',
    'account.savings' => 'Counting-house savings',
    'holding.note' => 'Treasury note',
    'holding.bond' => 'Sovereign bond',
    'holding.long_bond' => 'Long bond',
    // what the empire sets
    'setting.shipyard_mix' => 'Shipyard output',
    'setting.draft' => 'Draft rate',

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
    'land_type.ruin' => 'Ruined world',

    // craft
    'unit.soldier' => 'Marines',
    'unit.fighter' => 'Strikecraft',
    'unit.station' => 'Orbital forts',
    'unit.general' => 'Commanders',
    'unit.carrier' => 'Tenders',
    'unit.heavy' => 'Battlecruisers',
    'unit.light' => 'Frigates',
    'unit.mothership' => 'Mothership',
    'unit.agent' => 'Operatives',

    // the shipyards' split is the empire's own setting; ruins are cleared with credits
    'action.reclaim' => 'Reclaim ruined worlds',

    // war and covert work
    'attack_type.invasion' => 'Invasion',
    'attack_type.ambush' => 'Raid by marines',
    'attack_type.hunt' => 'Hunt a pirate band',
    'attack_type.nova' => 'Nova strike',
    'attack_type.toxin' => 'Toxin strike',
    'attack_type.psionic' => 'Mind strike',
    'op.spy' => 'Gather intelligence',
    'op.treaties' => 'Read their accords',
    'op.insurgents' => 'Arm the rebels',
    'op.dissension' => 'Sow desertion',
    'op.demoralize' => 'Break their spirit',
    'op.bribe' => 'Bribe their staff',
    'op.bombing' => 'Burn the food stores',
    'op.hostages' => 'Seize hostages',
    'op.scout_pirates' => 'Spy on a pirate band',

    // the nine pirate bands, weakest first
    'camp.dustjackals' => 'The Dust Jackals',
    'camp.riftcutters' => 'The Rift Cutters',
    'camp.blackcomet' => 'The Black Comet Gang',
    'camp.ironhalo' => 'The Iron Halo',
    'camp.scrapkings' => 'The Scrap Kings',
    'camp.voidwolves' => 'The Void Wolves',
    'camp.hollowcrown' => 'The Hollow Crown',
    'camp.emberfleet' => 'The Ember Fleet',
    'camp.redmoon' => 'The Redmoon Syndicate',

    // treaties
    'treaty.neutrality' => 'Non-aggression accord',
    'treaty.freetrade' => 'Open lanes accord',
    'treaty.minor' => 'Mutual aid pact',
    'treaty.total' => 'Full defence pact',
    'treaty.armed' => 'Marine defence pact',
    'treaty.cruiser' => 'Battlecruiser screen',
    'treaty.charter' => 'Chosen pact',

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
    // the daily titles
    'title.paramount' => 'Paramount sovereign',
    'title.widest' => 'Most planets held',
    'title.richest' => 'Greatest fortune',
    // passing freighters (RealmForge 0.4's offers)
    'offer.grain_freighter' => 'A grain freighter',
    'offer.grain_freighter.desc' => 'A bulk freighter has dropped out of the void above your capitol with holds full of grain. Its captain will sell 100 megatons at half the market price before the ship moves on.',
    'offer.food_hauler' => 'A food hauler',
    'offer.food_hauler.desc' => 'A hauler bound for the famine worlds is buying food. Its captain pays nearly twice what the market would for 100 megatons from your stores.',
    'offer.merchant_convoy' => 'A merchant convoy',
    'offer.merchant_convoy.desc' => 'A merchant convoy asks leave to trade on your worlds. Grant it a charter, and the trade it brings lifts your tax and the credits of your worlds by 5% for a day.',
    'offer.black_nova' => 'A nova bomb',
    'offer.black_nova.desc' => 'A broker with no flag and a great many operatives of his own has heard how many yours you keep. For a ruinous sum he will leave one nova bomb at your capitol before the day is out.',
    'offer.black_toxin' => 'A toxin bomb',
    'offer.black_toxin.desc' => 'A broker with no flag has heard how many operatives you keep, and offers one toxin bomb, sealed and unmarked, for a sum no honest dealer would ask.',
    'offer.black_psionic' => 'A mind bomb',
    'offer.black_psionic.desc' => 'A broker with no flag has heard how many operatives you keep, and offers one mind bomb: a device that unsettles whole worlds without leaving a mark. He wants his price today.',
    // the empire's own rules in the Bonuses in force panel
    'rule.inflation' => 'Size of the empire',
    'rule.research' => 'Laboratory worlds',
    'rule.command' => 'Flagship',
];
