<?php

declare(strict_types=1);

/**
 * Shires of Arcady's wording. It overrides lines of RealmForge's lang/engine/en.php in the voice of a medieval shire
 * and names every item of the ruleset by kind ('building.<key>', 'unit.<key>' and so on). All of it is written new for
 * this game; a turn is a day of the shire's month, and grain is counted in bushels.
 */
return [
    // the names of the colour themes players choose from
    'theme.meadow' => 'Meadow',
    'theme.hearthside' => 'Hearthside',

    // names for the things and pages the engine names (RealmForge 0.4)
    'term.empire' => 'shire',
    'term.empires' => 'shires',
    'term.alliance' => 'fellowship',
    'term.alliances' => 'fellowships',
    'term.treaty' => 'pact',
    'term.treaties' => 'pacts',
    'page.found' => 'Settle your shire',
    'page.war' => 'Raids',
    'page.diplomacy' => 'Pacts',
    'page.messages' => 'Letters',
    'page.rankings' => 'Shire roll',
    'page.news' => 'The crier',
    'page.hall_of_fame' => 'Hall of Stewards',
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
    'event.explored' => 'Your scouts marked out {acres} new {term.acre:acres} of {land_type} beyond the hedgerows.',
    'event.produced' => 'The day\'s work brought in {amount} {target}.',
    'event.taxes' => 'The reeve gathered {amount} {resource} in taxes.',
    'event.fed' => 'The shire ate {amount} bushels of grain.',
    'event.famine' => 'Famine: the granaries came up {short} bushels short, and {lost} folk were lost.',
    'event.population' => 'The shire\'s folk changed by {change} (cottages for {capacity}).',
    'event.unrest_worse' => 'Empty bellies grumble across the shire: it is now {level}.',
    'event.unrest_better' => 'Bread is back on every table: the shire is now {level}.',
    'event.rallied' => 'You rode out among your folk and raised their spirits: morale is {morale}%.',
    'event.studied' => 'Your scholars spent the day on {area}: it now gives {percent}%.',
    'news.turns_auto' => 'Days you left unplayed were spent for you on the fields or in the mines: {turns} of them.',
    'news.founded' => 'A new shire takes its place in Arcady: {empire}.',
    'news.famine' => 'Famine: the granaries came up {short} bushels short, and {lost} folk were lost.',
    'news.unrest_worse' => 'Empty bellies grumbled across the shire: it is now {level}.',
    'news.unrest_better' => 'Bread came back to every table: the shire is now {level}.',
    'reason.room' => 'every acre already has a building on it; scout for more land first',

    // stores
    'resource.silver' => 'Silver',
    'resource.grain' => 'Grain (bushels)',

    // land and buildings
    'land_type.acres' => 'Shire land',
    'building.cottage' => 'Cottages',
    'building.field' => 'Grain fields',
    'building.mine' => 'Silver mines',
    'building.market' => 'Market stalls',
    'building.keep' => 'Stone keeps',

    // troops
    'unit.militia' => 'Militia',
    'unit.lancer' => 'Lancers',
    'unit.bowman' => 'Bowmen',
    'unit.trebuchet' => 'Trebuchets',
    'unit.informer' => 'Informers',

    // a day's work
    'action.explore' => 'Scout the wilds',
    'action.harvest' => 'Work the fields',
    'action.dig' => 'Work the mines',
    'action.rally' => 'Rouse the folk',
    'action.study_fields' => 'Study husbandry',
    'action.study_mines' => 'Study mining',
    'action.study_housing' => 'Study building',
    'action.study_trade' => 'Study commerce',
    'action.study_arms' => 'Study the armoury',
    'area.fields' => 'husbandry',
    'area.mines' => 'mining',
    'area.housing' => 'building',
    'area.trade' => 'commerce',
    'area.arms' => 'the armoury',

    // war and spies
    'attack_type.assault' => 'Open assault',
    'attack_type.raid' => 'Raid the markets and mines',
    'attack_type.harry' => 'Harry the countryside',
    'attack_type.burn' => 'Fire the cottages',
    'attack_type.bombard' => 'Bombard the keeps',
    'op.scout' => 'Send an informer',
    'op.desert' => 'Coax the militia away',
    'op.dishearten' => 'Spread dismay',
    'op.unsettle' => 'Talk folk into leaving',
    'op.granary' => 'Fire the granaries',
    'op.torch' => 'Torch the cottages',
    'op.hunt' => 'Hunt their informers',

    // treaties
    'treaty.truce' => 'Truce',
    'treaty.fairs' => 'Fair-day pact',
    'treaty.shield' => 'Shield pact',
    'treaty.aside' => 'Pact to stand aside',

    // hunger
    'level.fed' => 'well fed',
    'level.hungry' => 'going hungry',

    // honours
    'hall.honour.acres' => 'Broadest lands',
    'hall.honour.armies' => 'Strongest host',
    'hall.honour.folk' => 'Most folk',
    // the shire's own rules in the Bonuses in force panel
    'rule.learning:housing' => 'Learning in building',
    'rule.learning:arms' => 'Learning in the armoury',
    'rule.tax' => 'The tax rate',
    'rule.morale' => 'Morale',
    'rule.forts' => 'Keeps',

    // giving up a shire
    'reason.abdicated' => 'its lord gave up the shire',
    'reason.idle' => 'it was left untended too long',
    'status.dead' => 'Abandoned',
    'news.empire_removed' => '{empire} was cleared from Arcady: nobody tended it for {days} days.',
    // the Round page's Falling section (RealmForge 0.4)
    'round.fmt.abdicate' => 'A lord may give up the shire, and it is then left abandoned.',
];
