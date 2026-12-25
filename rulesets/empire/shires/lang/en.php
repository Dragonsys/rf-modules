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
    // the shire roll: the score is the shire's worth, and worth for each acre sits beside the land
    'ranking.score' => 'Worth',
    'ranking.worth_per_acre' => 'Worth an acre',
    // treaty lines: each treaty's name already says what it is, so it isn't followed by the word for a treaty
    'news.treaty_share' => 'Through your {term.treaty} with {empire}, a share of their {kind} came to you: {gains}.',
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
    'event.meter' => 'The {meter} of your folk changed by {change}, to {value}.',
    'news.acted' => 'The day went to your studies: {action}.',
    'news.mission_weight' => 'Your informers outnumbered theirs, and the {op} landed {times} times as hard.',
    'error.learning_full' => 'Your scholars have nothing more to learn in {area}. Spend the day on another kind of learning.',
    'news.turns_auto' => 'Days you left unplayed were spent for you on the fields or in the mines: {turns} of them.',
    'news.founded' => 'A new shire takes its place in Arcady: {empire}.',
    'news.famine' => 'Famine: the granaries came up {short} bushels short, and {lost} folk were lost.',
    'news.unrest_worse' => 'Empty bellies grumbled across the shire: it is now {level}.',
    'news.unrest_better' => 'Bread came back to every table: the shire is now {level}.',
    'reason.room' => 'every acre already has a building on it; scout for more land first',

    // stores
    'resource.silver' => 'Silver',
    'resource.grain' => 'Grain (bushels)',
    // the five kinds of learning, in points: five for each day of study, each worth a fifth of a percent
    'resource.husbandry' => 'Learning in husbandry',
    'resource.mining' => 'Learning in mining',
    'resource.building' => 'Learning in building',
    'resource.commerce' => 'Learning in commerce',
    'resource.armoury' => 'Learning in the armoury',
    'meter.morale' => 'Morale',
    'meter.income' => 'Income per head (silver)',
    'kind.learning' => 'learning',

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
    'area.husbandry' => 'husbandry',
    'area.mining' => 'mining',
    'area.building' => 'building',
    'area.commerce' => 'commerce',
    'area.armoury' => 'the armoury',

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
    'op.incite' => 'Incite a revolt',

    // treaties
    'treaty.truce' => 'Truce',
    'treaty.fairs' => 'Fair-day pact',
    'treaty.scholars' => 'Scholars\' pact',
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
    'rule.learning:building' => 'Learning in building',
    'rule.learning:armoury' => 'Learning in the armoury',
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

    // nations (RealmForge 0.6): a fellowship elects a warden, who sets its wars and pacts with other fellowships
    'term.leader' => 'warden',
    'kind.term' => 'the warden\'s term has run out',
    'kind.vacancy' => 'the fellowship has no warden',
    'kind.confidence' => 'enough of the fellowship asked for a new warden',
    'news.election_called' => 'The {term.alliance} {alliance} is choosing its {title}, and the poll stays open until {until}: {kind}. Stand or vote on the {page.diplomacy} page.',
    'news.election_stood' => '{empire} offers to serve as {title} of the {term.alliance} {alliance}.',
    'news.election_won' => '{empire} was chosen {title} of the {term.alliance} {alliance}.',
    'news.election_kept' => 'The poll in {alliance} is closed, and {empire} remains {title}.',
    'news.election_failed' => 'The poll in {alliance} closed with no clear winner ({cast} votes cast), so {empire} remains {title}.',
    'news.alliance_war_declared' => 'The {term.alliance} {alliance} has declared war on {other}.',
    'news.alliance_war_on_you' => 'The {term.alliance} {alliance} has declared war on yours: every one of its shires is now at war with every one of yours.',
    'news.alliance_war_ended' => 'The {term.alliance} {alliance} has laid down its war on {other}.',
    'done.stand_for_leader' => 'You offered to serve as {title} of your {term.alliance}.',
    'done.vote_leader' => 'Your voice goes to {empire}.',
    'done.no_confidence' => 'Your motion is filed: {filed} of the {needed} needed to call a new poll.',

    // group attacks (RealmForge 0.6): the shires of a fellowship pool their troops against one shire, or a whole rival fellowship
    'news.group_opened' => '{empire} calls the {term.alliance} to a group attack on {target}. Add your troops on the {page.war} page before {until}.',
    'news.group_joined' => '{empire} sends {units} troops to your group attack on {target}.',
    'news.group_left' => '{empire} has pulled its troops out of your group attack on {target}.',
    'news.group_cancelled' => 'The group attack on {target} was called off. Your troops are home.',
    'news.group_failed' => 'The group attack on {target} did not set out: {why}. Your troops are home.',
    'news.group_dropped' => 'You were left out of the group attack on {target}: {why}. Your troops are home.',
    'news.group_result' => 'The fellowship\'s group attack ({type}) on {target} is over: you lost {lost} troops, they lost {killed}, and your share of the spoils was {taken}.',
    'done.open_group_attack' => 'You called your {term.alliance} to a group attack. Its shires may add their troops until the time shown.',
    'done.join_group_attack' => 'Your troops march with the {term.alliance}.',
    'done.leave_group_attack' => 'You stood down from the group attack, and your troops are home.',
    'done.launch_group_attack' => 'The fellowship has struck: the report is below.',
    'done.launch_group_attack_failed' => 'The group attack could not go ahead, since too few shires could fight. Every troop is home.',
    'done.cancel_group_attack' => 'You called off the group attack, and every shire\'s troops are home.',
    'error.group_in' => 'You are in a group attack already. Stand down from it first.',
    'error.group_full' => 'That group attack already has {max} {term.empires} in it.',
    'error.group_not_yours' => 'That group attack belongs to another {term.alliance}.',
    'error.group_too_few' => 'A group attack needs at least {min} {term.empires} in it before it can set out.',
];
