<?php

declare(strict_types=1);

/**
 * Checks for the Sovereign Stars ruleset (rulesets/empire/sovereign) against a RealmForge checkout: the package loads, the
 * first two years worked out by hand, inflation, research and its discoveries, pollution, housing on the capitol worlds,
 * the shipyards' split and the draft, fuel prices by the galaxy's fuel worlds, the fleets' need for commanders, tenders
 * and the mothership, the three fronts of an invasion, the frigates' opening volleys, the flagship, raids, hunts and
 * invasions, the three superweapons, the ransom of deposits, the overseer, the bank, the pirate bands, the treaties, net
 * worth and the daily titles, the ladder and civil war, the passing freighters and the black market, the lottery's limits
 * and wording, and that bad sections of the empire's own are refused.
 *
 *   php tests/empire/sovereign.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/sovereign.php';
require dirname(__DIR__) . '/lib/check.php';
require dirname(__DIR__) . '/lib/computer.php';
require dirname(__DIR__) . '/lib/dice.php';
use RealmForge\Core\Random;
use RealmForge\Core\Rulesets;
use RealmForge\Engine\Battle;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Engine\World;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Sovereign\SovereignRuleset;

$r = EmpireFamily::ruleset('sovereign', $dir);
$s = $r->newEmpire([]);
check('start', [$s->totalLand(), $s->population, $s->resources['credits'], $s->resources['food'], $s->unrest],
    [27, 40, 10000, 0, 'peaceful']);
check('start worlds', array_filter($s->land), ['ore' => 9, 'tourism' => 9, 'food' => 1, 'urban' => 3, 'education' => 3,
    'research' => 1, 'government' => 1]);
check('start room', $r->capacity($s), 324);

// The laboratories roll the dice each year, so every tick here passes dice that give each range's middle number: no
// discovery (a roll of 0.5 is far above the chance), a luck of 1 in a battle.
$mid = new class implements Random { public function between(float $min, float $max): float { return ($min + $max) / 2; } };
$year = static fn(array $with = []): TickContext => new TickContext(...$with + ['random' => $mid]);

/** What a tick produced, by target (credits, food, craft). */
function produced(TickReport $report): array
{
    $out = [];
    foreach ($report->events() as $e) {
        if ($e['event'] === 'produced') {
            $out[$e['params']['target']] = $e['params']['amount'];
        }
    }
    ksort($out);
    return $out;
}

// The first year, by hand (one laboratory world lifts planet output by 0.5%):
//  ore 9 x 2,555 = 22,995 x 1.005 = 23,110; resorts 9 x 2,920 + city trade 3 x 210 = 26,910 x 1.005 = 27,045;
//  tax 40 x 300 x 23% = 2,760; planets 27 x 980 = 26,460; the frigate the laboratory built costs 10
//  the overseer takes 3% of the upkeep of 26,470, which is 794 (the fund starts with 50,000; the pool is paid in 794)
//  credits 10,000 + 23,110 + 27,045 + 2,760 - 26,460 - 10 - 794 = 35,651
//  food 53 x 1.005 = 53, less 40 x 0.375 = 15 eaten: 38
//  people: 3 x 4.2 + 1% of 40 = 13 born; 3 x 17 x (1 - 40/324 x 0.1) = 50.4 -> 50 arrive; none die or leave: 103
$report1 = $r->tick($s, $year());
$t = $report1->state;
check('year 1 credits', $t->resources['credits'], 35651);
check('year 1 overseer fund', $report1->pools(), ['overseer' => 794]);
check('year 1 food', $t->resources['food'], 38);
check('year 1 people', $t->population, 103);
check('year 1 frigate and flagship', [$t->units['light'], $t->resources['command']], [1, 5]);
// The second year: 12.6 + 1.03 = 14 born; 51 x (1 - 103/324 x 0.1) = 49 arrive; 1 dies; 103 x 103/324 x 0.1 = 3 leave
$report = $r->tick($t, $year());
check('year 2 people moves', $report->params('people'), ['born' => 14, 'came' => 49, 'died' => 1, 'left' => 3, 'change' => 59]);
check('year 2 people', $report->state->population, 162);

// Inflation: craft cost 0.4% more and upkeep 0.2% more for each planet past 27; a small empire pays less, to a floor
$big = $s->with(['land' => ['ore' => 19] + $s->land]);
check('inflation at 37', [$r->modifier($big, 'unit_cost'), $r->modifier($big, 'upkeep.credits')], [1.04, 1.02]);
check('inflation floor', $r->modifier($s->with(['land' => ['ore' => 1]]), 'unit_cost'), 0.9);
// Research: 0.5% a laboratory world, up to 25%; it lifts credits and food, not craft
check('research 10', $r->modifier($s->with(['land' => ['research' => 10] + $s->land]), 'production.credits'), 1.05);
check('research cap', $r->modifier($s->with(['land' => ['research' => 80] + $s->land]), 'production.food'), 1.25);
check('research leaves craft', $r->modifier($s->with(['land' => ['research' => 10] + $s->land]), 'production.light'), 1.0);
// Pollution: 10 fuel worlds pollute 10 of 37; 3 scrubber worlds clear 12
check('pollution', $r->pollution($s->with(['land' => ['petroleum' => 10] + $s->land])), 10 / 37);
check('scrubbed', $r->pollution($s->with(['land' => ['petroleum' => 10, 'antipollution' => 3] + $s->land])), 0.0);
$dirty = $r->tick($s->with(['land' => ['petroleum' => 20] + $s->land]), $year())->state;
$clean = $r->tick($s->with(['land' => ['petroleum' => 20, 'antipollution' => 5] + $s->land]), $year())->state;
check('pollution costs resort income', $clean->resources['credits'] - $dirty->resources['credits'] > 10000, true);

// Housing: a capitol world holds 50 commanders or 300 operatives; frigates can't be bought
check('frigates not for sale, never lent, strike first', [$r->units()['light']['buyable'], $r->units()['light']['lends'], $r->units()['light']['first_strike']],
    [false, false, 5]);
check('the mothership is one only, not for sale', [$r->units()['mothership']['max'], $r->units()['mothership']['buyable']], [1, false]);
check('room for commanders', $r->mayTrain($s, 'general'), true);
check('capitol full', $r->mayTrain($s->with(['units' => ['general' => 25, 'agent' => 150]]), 'agent'), false);
check('marines need no room', $r->mayTrain($s->with(['units' => ['general' => 50]]), 'soldier'), true);

// What the shipyards make is the empire's own setting. 20 shipyard worlds make 15 units' worth each: the craft a world
// makes in a year are 15 marines, 11.5385 strikecraft, 8.8235 forts, 2.1429 commanders, 1.5789 tenders or 1.25 cruisers
// when it works on that kind alone. At the starting split (17, 17, 17, 16, 16 and the 17 that is left for marines):
//  marines 20 x 15 x 17% = 51; strikecraft 20 x 11.5385 x 17% = 39.2; forts 20 x 8.8235 x 17% = 30; commanders 7.3;
//  tenders 20 x 1.5789 x 16% = 5.05; battlecruisers 20 x 1.25 x 16% = 4
check('shipyard setting', [$r->setting($s, 'shipyard_mix'), $r->setting($s, 'draft')],
    [['fighter' => 17, 'station' => 17, 'general' => 17, 'carrier' => 16, 'heavy' => 16], 5]);
$yards = $s->with(['land' => ['supply' => 20] + $s->land]);
$made = produced($r->tick($yards, $year()));
check('shipyards at the starting split', array_intersect_key($made, array_flip(['soldier', 'fighter', 'station', 'general', 'carrier', 'heavy'])),
    ['carrier' => 5, 'fighter' => 39, 'general' => 7, 'heavy' => 4, 'soldier' => 51, 'station' => 30]);
// all to the battlecruisers: 20 x 1.25 = 25 and nothing else
$onlyCruisers = produced($r->tick($yards->with(['settings' => ['shipyard_mix' => ['heavy' => 100]]]), $year()));
check('shipyards on cruisers alone', array_intersect_key($onlyCruisers, array_flip(['soldier', 'fighter', 'station', 'general', 'carrier', 'heavy'])),
    ['heavy' => 25]);
// half to strikecraft, half (what is left) to marines: 20 x 15 x 50% = 150 and 20 x 11.5385 x 50% = 115
$marines = produced($r->tick($yards->with(['settings' => ['shipyard_mix' => ['fighter' => 50]]]), $year()));
check('shipyards on marines and strikecraft', [$marines['soldier'], $marines['fighter']], [150, 115]);   // 20 x 11.5385 x 50% = 115.4

// The draft: each million people called up makes 100 marines for the battle. 40 million at 5% is 2 million people,
// 200 marines; at 30% 12 million, 1,200; at 0% none; and only an invasion calls them up
check('draft at 5%', $r->extraDefenders('invasion', $s), ['soldier' => 200]);
check('draft at 30%', $r->extraDefenders('invasion', $s->with(['settings' => ['draft' => 30]])), ['soldier' => 1200]);
check('no draft at 0%', $r->extraDefenders('invasion', $s->with(['settings' => ['draft' => 0]])), []);
check('a raid calls up no one', $r->extraDefenders('ambush', $s), []);
// of 200 called up, 150 lived: a tenth of those (15) stay in the ranks, the rest go home. The 50 dead and the 15 who
// stayed are 65 of the hundred a million stands for, so 1 million people are gone (rounded up): 39 left, 100 + 15 marines
$after = $r->settleExtraDefenders('invasion', $s->with(['units' => ['soldier' => 100]]), ['soldier' => 200], ['soldier' => 150]);
check('after the draft', [$after->population, $after->units['soldier']], [39, 115]);
$none = $r->settleExtraDefenders('invasion', $s->with(['units' => ['soldier' => 100]]), ['soldier' => 200], ['soldier' => 0]);
check('draft all dead', [$none->population, $none->units['soldier']], [38, 100]);   // 200 dead is 2 million people

// Fuel: a fuel world earns 280 over the share of the galaxy's planets that are fuel worlds (2,800 at one in ten), from 1,400 to
// 100,000. Without round numbers it earns the 2,400 of its `produces`
$fuel = static fn(array $land): float|int => $r->landOutput($s, 'petroleum', ['credits' => 2400],
    new TickContext(world: new World(land: $land)))['credits'];
check('fuel at one in ten', $fuel(['petroleum' => 10, 'ore' => 90]), 2800.0);
check('fuel when scarce', $fuel(['petroleum' => 2, 'ore' => 98]), 14000.0);
check('fuel floor', $fuel(['petroleum' => 60, 'ore' => 40]), 1400.0);
check('fuel ceiling', $fuel(['petroleum' => 1, 'ore' => 99999]), 100000.0);
check('fuel with no round numbers', $r->landOutput($s, 'petroleum', ['credits' => 2400], new TickContext())['credits'], 2400);
check('ore ignores fuel prices', $r->landOutput($s, 'ore', ['credits' => 2555], new TickContext(world: new World(land: ['petroleum' => 2, 'ore' => 98]))),
    ['credits' => 2555]);
// The floor pays a fuel world's own bill (980 a year, grown by the size of the empire) up to 200 planets, so a galaxy full of
// wells no longer bankrupts the empires that dug them. The computer rulers read `produces` as a fuel world's income, so it
// stays under a mining world's and they dig mines first.
$at200 = $s->with(['land' => ['ore' => 182] + $s->land]);
check('fuel floor covers a planet\'s bill at 200 planets', [$at200->totalLand(),
    $fuel(['petroleum' => 60, 'ore' => 40]) > $r->landTypes()['petroleum']['upkeep']['credits'] * $r->modifier($at200, 'upkeep.credits')], [200, true]);
check('wells rank under mines for the computer rulers', $r->landTypes()['petroleum']['produces']['credits']
    < $r->landTypes()['ore']['produces']['credits'], true);
// 10 fuel worlds, scarce (2 of 100 in the galaxy): ore 9 x 2,555 + fuel 10 x 14,000 = 162,995 x 1.005 = 163,810
check('fuel in a year', produced($r->tick($s->with(['land' => ['petroleum' => 10] + $s->land]),
    $year(['world' => new World(land: ['petroleum' => 2, 'ore' => 98])])))['credits'], 163810);

// An invasion needs cover: a commander for every 50 marines, a tender for every 100 strikecraft; the mothership carries
// a hundred thousand strikecraft. The cruisers need nothing
$fleet = $s->with(['units' => ['soldier' => 100, 'general' => 1, 'fighter' => 200, 'carrier' => 1, 'heavy' => 10]]);
check('cover leaves what it can carry', $r->covered($fleet, ['soldier' => 100, 'fighter' => 200, 'heavy' => 10]),
    ['soldier' => 50, 'fighter' => 100, 'heavy' => 10]);
$flagship = $fleet->with(['units' => ['mothership' => 1] + $fleet->units]);
check('the mothership carries every strikecraft', $r->covered($flagship, ['fighter' => 5000]), ['fighter' => 5000]);
check('no commander, no marines', $r->covered($s, ['soldier' => 100, 'heavy' => 4]), ['heavy' => 4]);

// The flagship: 5% a year up to 100%, and it adds its own share again to the battlecruisers' attack (x1.5 half built,
// x2 finished), as the modifier attack.heavy; the other craft are left as they are
check('flagship half built', $r->modifier($s->with(['resources' => ['command' => 50] + $s->resources]), 'attack.heavy'), 1.5);
check('flagship finished', $r->modifier($s->with(['resources' => ['command' => 100] + $s->resources]), 'attack.heavy'), 2.0);
check('flagship not begun', [$r->modifier($s, 'attack.heavy'), $r->modifier($s->with(['resources' => ['command' => 100] + $s->resources]), 'attack.soldier')], [1.0, 1.0]);

// An invasion is fought on three fronts, marines against marines, strikecraft against forts and cruisers against
// cruisers, and won by taking two of three. Dice at their middle number, so a battle is exact.
// 100 marines (with 2 commanders) and 100 strikecraft (with a tender) against 50 marines and 20 forts: the marines win
// (292 against 135 over the rounds), the strikecraft win (200 a round against 40), and neither side has a cruiser, so
// that front is lost: two of three
$ready = $s->with(['units' => ['soldier' => 100, 'general' => 2, 'fighter' => 100, 'carrier' => 1]]);
$home = $s->with(['units' => ['soldier' => 50, 'station' => 20]]);
$b = $r->fight('invasion', $ready, ['soldier' => 100, 'fighter' => 100], $home, $mid);
check('invasion on three fronts', [$b['won'], $b['fronts']], [true, [true, true, false]]);
// the marines alone win one front and lose the other two, however many they are
$b = $r->fight('invasion', $ready, ['soldier' => 100], $s->with(['units' => ['soldier' => 10]]), $mid);
check('marines alone cannot win an invasion', [$b['won'], $b['fronts']], [false, [true, false, false]]);
// strikecraft against forts and the cruisers beat what are only marines: two of three with no marines sent
$b = $r->fight('invasion', $s->with(['units' => ['fighter' => 100, 'carrier' => 1, 'heavy' => 5]]), ['fighter' => 100, 'heavy' => 5],
    $s->with(['units' => ['soldier' => 500, 'station' => 10, 'heavy' => 1]]), $mid);
check('two fronts without marines', [$b['won'], $b['fronts']], [true, [false, true, true]]);
// without a commander the marines stay home, and the front is lost
$b = $r->fight('invasion', $s->with(['units' => ['soldier' => 100, 'fighter' => 100, 'carrier' => 1]]), ['soldier' => 100, 'fighter' => 100],
    $home, $mid);
check('marines without a commander stay home', [$b['won'], $b['fronts'], $b['attacker_losses']['soldier'] ?? 0], [false, [false, true, false], 0]);
// A raid by marines is one plain battle with no fronts and no commanders: 100 against 50 wins
$b = $r->fight('ambush', $s->with(['units' => ['soldier' => 100]]), ['soldier' => 100], $home, $mid);
check('a raid is one battle, with no fronts', [$b['won'], isset($b['fronts'])], [true, false]);
check('the invasion still has its fronts', [count($r->combat()['fronts']), $r->combat()['win']], [3, 'most']);
// A hunt on a pirate band takes commanders too, but is one battle: 100 marines without one do not fight; with 2 they beat 30
$band = new EmpireState(units: ['soldier' => 30]);
$b = $r->fight('hunt', $s->with(['units' => ['soldier' => 100]]), ['soldier' => 100], $band, $mid);
check('a hunt without a commander', [$b['won'], isset($b['fronts'])], [false, false]);
$b = $r->fight('hunt', $s->with(['units' => ['soldier' => 100, 'general' => 2]]), ['soldier' => 100], $band, $mid);
check('a hunt with commanders', [$b['won'], isset($b['fronts'])], [true, false]);

// The frigates' opening volleys: five rounds before the battle in which they strike and nothing strikes back. 10 frigates
// against 10 battlecruisers (6 against 6) would be a draw; with the volleys they win, losing fewer than they kill
$b = $r->fight('invasion', $s->with(['units' => ['light' => 10]]), ['light' => 10], $s->with(['units' => ['heavy' => 10]]), $mid);
check('frigates strike first', [$b['fronts'][2], $b['rounds'], ($b['attacker_losses']['light'] ?? 0) < ($b['defender_losses']['heavy'] ?? 0)], [true, 8, true]);
$b = $r->fight('invasion', $s->with(['units' => ['heavy' => 10]]), ['heavy' => 10], $s->with(['units' => ['heavy' => 10]]), $mid);
check('equal battlecruisers draw', [$b['fronts'][2], $b['rounds']], [false, 3]);
// the finished flagship doubles the cruisers' attack: 10 against 10 now wins
$b = $r->fight('invasion', $s->with(['units' => ['heavy' => 10], 'resources' => ['command' => 100] + $s->resources]), ['heavy' => 10],
    $s->with(['units' => ['heavy' => 10]]), $mid);
check('the flagship wins the cruiser front', $b['fronts'][2], true);

// A won raid takes nobody: the target loses a twentieth of its marines and a step on the ladder
$target = $s->with(['units' => ['soldier' => 200]]);
$out = $r->battleOutcome('ambush', ['won' => true], 0.01, $fleet, $target);
check('raid', [$out['defender']->units['soldier'], $out['defender']->unrest, $out['defender']->population], [190, 'mild', 40]);
// A won invasion takes a tenth of the planets and of the credits
$out = $r->battleOutcome('invasion', ['won' => true], 0.1, $fleet, $s);
check('invasion takes', [$out['gains']['credits'], $out['defender']->resources['credits'], $out['defender']->land['ore']],
    [1000, 9000, 9]);

// The superweapons are used up, need no battle and can't be stopped; a dud (the battle's roll under the weapon's dud
// chance) does nothing. A world of 2,000 planets, 400 million people, 1,000 food and 200 marines to try them on
$victim = $s->with(['land' => ['ore' => 1000, 'tourism' => 1000, 'urban' => 8], 'population' => 400,
    'resources' => ['food' => 1000] + $s->resources, 'units' => ['soldier' => 200]]);
// nova, share 25%: a quarter of each kind of planet falls to ruin but 300 in all (250 ore, then 50 of the tourism worlds),
// and 10% (a quarter of 40%) of the people die
$out = $r->battleOutcome('nova', ['won' => true, 'roll' => 0.5], 0.25, $s, $victim);
check('nova bomb', [$out['defender']->land, $out['defender']->population, $out['destroyed']],
    [['ore' => 750, 'tourism' => 950, 'urban' => 8, 'ruin' => 300], 360, ['ore' => 250, 'tourism' => 50, 'population' => 40]]);
// the toxin bomb, share 15%: 15% of the people and (twice that) 30% of the food
$out = $r->battleOutcome('toxin', ['won' => true, 'roll' => 0.5], 0.15, $s, $victim);
check('toxin bomb', [$out['defender']->population, $out['defender']->resources['food'], $out['defender']->land === $victim->land],
    [340, 700, true]);
// the mind bomb, share 10%: a tenth of the marines walk off, order slips two steps, and the target's craft fight at 80% for a day
$out = $r->battleOutcome('psionic', ['won' => true, 'roll' => 0.5], 0.1, $s, $victim);
check('mind bomb', [$out['defender']->units['soldier'], $out['defender']->unrest, array_column($out['effects'], 'value'),
    array_column($out['effects'], 'minutes')], [180, 'riots', [0.8, 0.8], [1440, 1440]]);
// a dud does nothing at all; a roll just over the dud chance (0.1 for the nova bomb, 0.15 for the others) works
$out = $r->battleOutcome('nova', ['won' => true, 'roll' => 0.05], 0.25, $s, $victim);
check('a dud nova', [$out['defender'] === $victim, $out['destroyed'], $out['effects']], [true, [], []]);
$out = $r->battleOutcome('psionic', ['won' => true, 'roll' => 0.1], 0.1, $s, $victim);
check('a dud mind bomb and its effects', [$out['defender']->units['soldier'], $out['effects']], [200, []]);
check('toxin works above its dud chance', $r->battleOutcome('toxin', ['won' => true, 'roll' => 0.15], 0.15, $s, $victim)['defender']->population, 340);
// the bombs are stores nothing can take or sell, used up by the strike, and a strike takes no battle and no attack slot
$weapons = ['nova' => 'nova_bomb', 'toxin' => 'toxin_bomb', 'psionic' => 'psionic_bomb'];
$kinds = [];
foreach ($weapons as $type => $bomb) {
    $a = $r->attackTypes()[$type];
    $kinds[$type] = [$a['battle'], $a['consumes'], $a['counts'], $r->resources()[$bomb]['safe'], $r->resources()[$bomb]['trade']];
}
check('bombs are used up, safe, not traded', $kinds, ['nova' => [false, ['nova_bomb' => 1], false, true, false],
    'toxin' => [false, ['toxin_bomb' => 1], false, true, false], 'psionic' => [false, ['psionic_bomb' => 1], false, true, false]]);
// ruins shelter and make nothing, can't be settled, and are cleared back into planets for 600 credits each
$ruined = $s->with(['land' => ['ruin' => 40] + $s->land]);
check('ruins shelter no one', $r->capacity($ruined), $r->capacity($s));
check('reclaiming ruins', [$r->landTypes()['ruin']['settle'], $r->rulesetActions()['reclaim']['cost'], $r->rulesetActions()['reclaim']['convert']],
    [false, ['credits' => 600], ['from' => 'ruin', 'to' => 'item', 'acres' => 1]]);

// The black market: an empire with more operatives than planets (27) may be offered a bomb each day, one roll for each kind
// (nova 3%, toxin 6%, mind 6%); an empire with 27 or fewer is not rolled for. The dice are checked to be used up
$rich = ['state' => $s->with(['units' => ['agent' => 28]]), 'score' => 0, 'networth' => 0, 'name' => 'Rich'];
$poor = ['state' => $s->with(['units' => ['agent' => 27]]), 'score' => 0, 'networth' => 0, 'name' => 'Poor'];
$dice = new Dice([0.02, 0.5, 0.05]);
check('black market offers', $r->offersFor(new World(), [7 => $rich, 8 => $poor], $dice),
    [['empire' => 7, 'kind' => 'black_nova'], ['empire' => 7, 'kind' => 'black_psionic']]);
check('black market rolled only for the rich', $dice->left(), 0);
$prices = array_map(static fn(string $k): array => [$r->feature('offers')[$k]['price'], $r->feature('offers')[$k]['gives']],
    ['black_nova', 'black_toxin', 'black_psionic']);
check('bombs for sale', $prices, [[['credits' => 600000], ['resources' => ['nova_bomb' => 1]]],
    [['credits' => 250000], ['resources' => ['toxin_bomb' => 1]]], [['credits' => 250000], ['resources' => ['psionic_bomb' => 1]]]]);

// The ransom op also takes its share (5%) of the safe deposits, which nothing else reaches
$vault = $s->with(['resources' => ['deposits' => 100000] + $s->resources]);
$op = $r->opOutcome('hostages', true, 1.0, $s, $vault);
check('ransom reaches the deposits', [$op['target']->resources['deposits'], $op['caster']->resources['deposits'], $op['result']], [95000, 5000, ['ransom' => ['deposits' => 5000]]]);
check('a failed ransom takes nothing', $r->opOutcome('hostages', false, 0.1, $s, $vault)['target']->resources['deposits'], 100000);
check('no other op reaches the deposits', $r->opOutcome('bombing', true, 1.0, $s, $vault)['target']->resources['deposits'], 100000);

// The overseer: the fund starts at 50,000, takes 3% of upkeep (1% to 6%, drifting half a point a day), shares 30% of
// itself out daily, a calm empire drawing more (1 against 0.75 in riots and 0.05 under a junta), and pays the day's
// purse of 25,000 out of the fund; the bank turns credits into deposits and sells bonds
check('the overseer\'s fund', [$r->feature('pools'), $r->sharedTax()], [['overseer' => ['resource' => 'credits', 'start' => 50000]],
    ['pool' => 'overseer', 'of' => 'upkeep', 'rate' => 0.03, 'min' => 0.01, 'max' => 0.06, 'drift' => 0.005, 'payout' => 0.3]]);
check('the overseer favours the calm', array_map(static fn(string $l): float => $r->sharedTaxShare($s->with(['unrest' => $l])), ['peaceful', 'riots', 'coup']),
    [1.0, 0.75, 0.05]);
$prize = $r->daily(new World(), [1 => ['state' => $s, 'score' => 10, 'networth' => 0, 'name' => 'A'],
    2 => ['state' => $s, 'score' => 5, 'networth' => 0, 'name' => 'B']], $mid);
check('the purse comes out of the fund', [count($prize), $prize[0]['empire'], $prize[0]['pools'], $prize[0]['resources']], [1, 1, ['overseer' => -25000], []]);
$bank = $r->feature('bank');
check('the bank', [$bank['accounts']['savings'], $bank['interest']['deposits']],
    [['from' => 'credits', 'to' => 'deposits', 'rate' => 1, 'fee' => 0.01], ['rate' => 0.01, 'every' => 24, 'cap' => 50000]]);
// Three holdings (a note, a bond and a long bond) of 3, 5 and 7 days. The computer rulers put spare credits into each holding
// of 7 days or less that they do not hold yet, so three kinds keep most of a hoard in the bank. They pay little, so the
// interest cannot feed a hoard: a day's worth stays under a quarter of a percent, at the top of the rate too, and under the
// 1% a day that deposits pay
$held = $bank['holdings'];
check('three holdings', [array_keys($held), array_column($held, 'term'), array_column($held, 'resource')],
    [['note', 'bond', 'long_bond'], [3, 5, 7], ['credits', 'credits', 'credits']]);
check('holdings the computer rulers can buy', array_map(static fn(array $h): bool => $h['term'] <= 7, $held), ['note' => true, 'bond' => true, 'long_bond' => true]);
check('holdings pay little', array_map(static fn(array $h): array => [$h['rate'], $h['floats']['min'], $h['floats']['max']], $held),
    ['note' => [0.004, 0.003, 0.006], 'bond' => [0.007, 0.005, 0.01], 'long_bond' => [0.01, 0.008, 0.015]]);
check('no holding pays a quarter of a percent a day', array_filter($held, static fn(array $h): bool => $h['floats']['max'] / $h['term'] >= 0.0025), []);
check('each rate sits between its bounds and floats with the overseer\'s fund', array_filter($held, static fn(array $h): bool =>
    $h['floats']['min'] > $h['rate'] || $h['rate'] > $h['floats']['max'] || $h['floats']['pool'] !== 'overseer'), []);
check('deposits are safe', [$r->resources()['deposits']['safe'], $r->resources()['deposits']['trade']], [true, false]);

// The laboratories' discoveries: one roll of the dice (the chance is 0.4% for each laboratory world a year), a second
// that picks by weight (frigates 4, grain 3, a trade secret 2, the mothership 1: 10 in all). No laboratory, no roll.
// The year's own frigate from the laboratory makes the 1 in these counts
$find = static function (EmpireState $e, array $rolls) use ($r): array {
    $dice = new Dice($rolls);
    $t = $r->tick($e, new TickContext(random: $dice));
    return [$t->state, $t, $dice->left()];
};
[$base] = $find($s, [0.5]);
[$none, , $left] = $find($s, [0.005]);
check('no discovery above the chance', [$none->units, $none->resources, $left], [$base->units, $base->resources, 0]);
[$ships, $report] = $find($s, [0.003, 3.5]);
check('a discovery: frigates', [$ships->units['light'], $report->params('discovery_warships')], [5, ['amount' => 4]]);
[$grain, $report] = $find($s, [0.003, 7.0]);
check('a discovery: grain', [$grain->resources['food'] - $base->resources['food'], $report->params('discovery_harvest')], [300, ['amount' => 300]]);
[$secret, $report] = $find($s, [0.003, 9.0]);
check('a discovery: a trade secret', [$secret->resources['credits'] - $base->resources['credits'], $report->params('discovery_trade_secret')], [15000, ['amount' => 15000]]);
[$ship, $report] = $find($s, [0.003, 9.5]);
check('a discovery: the mothership', [$ship->units['mothership'], $report->params('discovery_mothership')], [1, ['amount' => 1]]);
// with the mothership found, it is out of the draw (9 in all): a roll of 9.0 is the trade secret, never a second mothership
[$again, $report] = $find($ship, [0.003, 9.0]);
check('only one mothership', [$again->units['mothership'], $report->has('discovery_mothership')], [1, false]);
// three laboratories: 1 - 0.996^3 = 1.195%; 0.011 finds something, 0.012 does not
$labs = $s->with(['land' => ['research' => 3] + $s->land]);
check('three laboratories', [$find($labs, [0.011, 3.5])[1]->has('discovery_warships'), $find($labs, [0.012])[1]->has('discovery_warships')], [true, false]);
// no laboratory worlds, no roll (the dice give none)
check('no laboratory, no dice', $r->tick($s->with(['land' => ['research' => 0] + $s->land]), new TickContext(random: new Dice([])))->state->land['research'], 0);

// The nine pirate bands rise in strength; each is named, strikes with an invasion, and an op spies on them for nothing
$camps = $r->feature('raiders')['camps'];
$soldiers = array_column(array_column($camps, 'units'), 'soldier');
check('nine pirate bands', [count($camps), $soldiers === array_values(array_unique($soldiers)) && $soldiers === (static function (array $v): array { sort($v); return $v; })($soldiers)],
    [9, true]);
check('pirates strike with an invasion, every hour they refill', [array_unique(array_column(array_column($camps, 'strike'), 'attack')),
    array_unique(array_column(array_column($camps, 'refill'), 'every'))], [['invasion'], [1]]);
check('spying on pirates is free', [$r->ops()['scout_pirates']['target'], $r->ops()['scout_pirates']['cost']], ['raiders', []]);
check('hunting pirates', [$r->attackTypes()['hunt']['target'], $r->attackTypes()['hunt']['takes'], $r->attackTypes()['hunt']['in_protection'],
    $r->attackTypes()['hunt']['counts']], ['raiders', 'loot', true, false]);

// Covert work: the lasting ops take twelve hours to bite, the hostile ones run once a day on each target, one of them
// reads treaties and another bribes their staff
$ops = $r->ops();
check('delayed ops', array_keys(array_filter($ops, static fn(array $o): bool => ($o['delay_minutes'] ?? 0) === 720)),
    ['insurgents', 'dissension', 'demoralize', 'bribe']);
check('ops once a day on each target', array_keys(array_filter($ops, static fn(array $o): bool => ($o['daily_per_target'] ?? 0) === 1)),
    ['insurgents', 'dissension', 'demoralize', 'bribe', 'bombing', 'hostages']);
check('rebels are armed', [$ops['insurgents']['effect'], $ops['insurgents']['steps']], ['unrest', 1]);
check('treaties are read', [$ops['treaties']['effect'], $ops['treaties']['reveals']], ['reveal', 'treaties']);
check('staff are bribed', [$ops['bribe']['effect'], $ops['bribe']['modifiers']], ['modifier', ['covert_defence' => 0.5]]);

// Treaties: the proposer picks the length, a day to ten; the marine pact sends only marines, the screen only
// battlecruisers, and the chosen pact a share both set
$treaties = $r->treaties();
check('treaty lengths', array_values(array_unique(array_map(static fn(array $t): array => $t['custom']['binding_hours'], $treaties), SORT_REGULAR)), [[24, 240]]);
check('pacts by craft', [$treaties['armed']['defend'], $treaties['cruiser']['defend'], $treaties['minor']['defend'], $treaties['total']['defend']],
    [['soldier' => 0.3], ['heavy' => 0.2], 0.1, 0.25]);
check('the chosen pact', [$treaties['charter']['defend'], $treaties['charter']['custom']['defend']], [0.15, [0.05, 0.4]]);

// Score: 10 a planet, a fortieth for each million people, a hundredth for each marine or strikecraft and a twentieth for each
// battlecruiser: 27 planets 270 + 40 million people 1 = 271; 1,000 marines add 10, 1,000 strikecraft 10, 100 battlecruisers 5
check('score counts the fleets', [$r->score($s), $r->score($s->with(['units' => ['soldier' => 1000, 'fighter' => 1000, 'heavy' => 100]]))],
    [271, 296]);
// What a test round showed the pace and the markets needed: six days of protection, 100 planets a day (and as many for a
// newcomer's start) and 25,000 megatons of food a day
$cfg = Rulesets::load('sovereign', $dir);
check('protection and the supply of planets and food', [$cfg['pace']['protection_turns'], $cfg['land']['market']['refill_per_day'],
    $cfg['land']['market']['starter_acres'], $cfg['market']['food']['refill_per_day']], [30, 100, 100, 25000]);
// The price of a planet is a straight line in the planets the buyer holds (the engine's LandService::price): 1,031 credits
// plus 30 for each. That is the original's 1,841 at 27, then 10,031 at 300 and 25,031 at 800; the original's 16 a planet
// left the computer rulers with 25 to 35 million credits and nothing to spend them on
$planets = $cfg['land']['market'];
$cost = static fn(int $held): int => (int)ceil($planets['price'] + $planets['price_per_acre'] * $held - 1e-9);
check('the planet price', [$planets['price'], $planets['price_per_acre'], $cost(27), $cost(300), $cost(800)], [1031, 30, 1841, 10031, 25031]);
check('a planet costs what it did for a new empire and much more for a big one', [$cost(27) === 1409 + 16 * 27, $cost(800) > 1.5 * (1409 + 16 * 800)],
    [true, true]);
// Net worth beside the score (18 a planet, a hundredth of each credit and deposit, each craft at its price over a hundred, a
// mothership worth 5,000): 27 planets 486 + 10,000 credits 100 = 586; 100 marines add 140, 50,000 deposits 500
check('net worth', [$r->networth($s), $r->networth($s->with(['units' => ['soldier' => 100]])),
    $r->networth($s->with(['resources' => ['deposits' => 50000] + $s->resources])), $r->networth($s->with(['units' => ['mothership' => 1]]))],
    [586, 726, 1086, 5586]);
// three titles a day: the top score is worth 5, the most planets and the highest net worth 1 each
$titles = $r->feature('daily_titles');
check('daily titles', array_map(static fn(array $t): array => [$t['category'], $t['points']], $titles),
    ['paramount' => ['score', 5], 'widest' => ['land', 1], 'richest' => ['networth', 1]]);

// The ladder: hunger is two steps, a tax over 50% one; a quiet year lifts one
$hungry = $s->with(['land' => ['food' => 0] + $s->land]);
check('hunger', $r->tick($hungry, $year())->state->unrest, 'riots');
check('riotous tax', $r->tick($s->with(['taxRate' => 60]), $year())->state->unrest, 'mild');
check('quiet year', $r->tick($s->with(['unrest' => 'riots']), $year())->state->unrest, 'mild');
// Unpaid bills: one step, but none with a capitol world for every 10 planets
$broke = $s->with(['resources' => ['credits' => 0] + $s->resources, 'land' => ['ore' => 0, 'tourism' => 0, 'government' => 0] + $s->land]);
check('unpaid', $r->tick($broke, $year())->state->unrest, 'mild');
check('unpaid, calmed', $r->tick($broke->with(['land' => ['government' => 1] + $broke->land]), $year())->state->unrest,
    'peaceful');
// Civil war: 2% of planets and people a year at armed uprisings, 4% at revolution, 6% under a junta
$war = $s->with(['unrest' => 'revolution', 'land' => ['ore' => 100] + $s->land, 'population' => 300,
    'resources' => ['food' => 0] + $s->resources]);
$t = $r->tick($war, $year())->state;
check('civil war', [$t->unrest, $t->land['ore']], ['coup', 94]);   // revolution + 2 steps = coup, 3 steps past uprisings: 6%

// Bad sections of the empire's own are refused
function refused(array $c): array { try { return ['accepted as ' . (new SovereignRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('sovereign', $dir);
$c['earnings']['moon'] = ['credits' => 5, 'ladder' => [1]];
$c['people']['birth_rate'] = -1;
check('bad earnings and people refused', refused($c), ['people.birth_rate must be a number of 0 or more',
    'earnings.moon is not a land type', 'earnings.moon.ladder must give one number for every unrest level']);
$c = Rulesets::load('sovereign', $dir);
$c['command']['unit'] = 'dreadnought';
$c['housing']['units']['general'] = 0;
$c['escorts']['fighter'] = ['tug', 100];
$c['ladder']['civil_war_from'] = 9;
check('bad command, housing, escorts, ladder refused', refused($c), ['command.unit is not a unit',
    'housing.units.general must be a unit and a whole number above 0',
    'escorts.fighter must be a unit, with an escort unit and how many each escort covers',
    'ladder.civil_war_from must be a step on the ladder']);

// More bad sections: the draft, the fuel prices, the engagements, the discoveries, the superweapons, the black market and
// the ransom each name only what exists
$c = Rulesets::load('sovereign', $dir);
$c['callup']['setting'] = 'conscription';
$c['fuel_prices']['min'] = 500000;
$c['engagements']['fronts'] = ['storm'];
$c['research']['discoveries']['list']['warships']['units'] = ['zeppelin' => 4];
$c['research']['discoveries']['list']['mothership']['weight'] = 0;
check('bad draft, fuel, engagements and discoveries refused', refused($c), ['fuel_prices needs a constant above 0 and a min no more than the max',
    'engagements.fronts.storm is not an attack type', 'callup.setting is not an empire setting',
    'research.discoveries.list.warships.units.zeppelin must be a unit and a whole number above 0',
    'research.discoveries.list.mothership.weight must be a number above 0']);
$c = Rulesets::load('sovereign', $dir);
$c['superweapons']['invasion'] = ['dud' => 0.1];
$c['superweapons']['nova']['dud'] = 1.5;
$c['superweapons']['toxin']['resources'] = ['mud' => 2.0];
$c['black_market']['offers']['black_sword'] = 0.5;
$c['ransom']['spy'] = 'deposits';
$c['overseer_share']['order'] = [1.0];
check('bad superweapons, black market, ransom and overseer refused', refused($c), ['overseer_share.order must give one number for every unrest level',
    'superweapons.nova.dud must be a number from 0 up to 1', 'superweapons.toxin.resources.mud must be a resource and a multiple',
    'superweapons.invasion must be an attack type with no battle',
    'black_market.offers.black_sword must be an offer kind and a chance from 0 to 1', 'ransom.spy must be an op that steals, and a resource']);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/sovereign/lang/en.php"), []);

[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', in_array('sovereign', array_keys($ok), true), true);
// Bonuses in force: size inflation and research are listed, and every modifier's parts multiply to its total.
$bonus = sourcesAddUp($r, $s->with(['land' => ['research' => 20] + $s->land]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['inflation', 'research']);
    check('bonuses: parts add up', $bonus[1], []);
}

// The flagship shows in the bonuses once it is begun (x1.5 half built), and its parts still add up
$begun = $s->with(['land' => ['research' => 20] + $s->land, 'resources' => ['command' => 50] + $s->resources]);
$bonus = sourcesAddUp($r, $begun);
if ($bonus !== null) {
    check('bonuses: the flagship is listed', $bonus[0], ['command', 'inflation', 'research']);
    check('bonuses: parts add up with the flagship', $bonus[1], []);
}

// Every thing the game has is worded: its kind's own line ('unit.soldier'), or a plain name
$words = require "$dir/sovereign/lang/en.php";
$cfg = Rulesets::load('sovereign', $dir);
$kinds = ['resource' => $cfg['resources'], 'land_type' => $cfg['land']['types'], 'unit' => $cfg['units'], 'attack_type' => $cfg['attack_types'],
    'op' => $cfg['ops'], 'treaty' => $cfg['treaties'], 'camp' => $cfg['raiders']['camps'], 'title' => $cfg['daily_titles'],
    'setting' => $cfg['empire_settings'], 'pool' => $cfg['pools'], 'account' => $cfg['bank']['accounts'], 'holding' => $cfg['bank']['holdings'],
    'action' => $cfg['ruleset_actions'], 'offer' => $cfg['offers'], 'level' => array_flip($cfg['unrest']['levels'])];
$missing = [];
foreach ($kinds as $kind => $items) {
    foreach (array_keys($items) as $key) {
        if (!isset($words["$kind.$key"]) && !isset($words["name.$key"])) {
            $missing[] = "$kind.$key";
        }
    }
}
foreach (['name.population', 'event.shared_tax', 'news.shared_tax_payout'] as $key) {
    if (!isset($words[$key])) {
        $missing[] = $key;
    }
}
foreach (array_keys($cfg['research']['discoveries']['list']) as $find) {
    if (!isset($words["event.discovery_$find"])) {
        $missing[] = "event.discovery_$find";
    }
}
check('every name and event is worded', $missing, []);
// the lines that were the shipyard's yearly order are gone with the order
check('no yearly shipyard order', [array_keys(array_filter($words, static fn(string $k): bool => str_starts_with($k, 'action.supply'), ARRAY_FILTER_USE_KEY)),
    $cfg['actions'] ?? null], [[], null]);
// the computer rulers set the shipyards to the craft that fight and the draft to a tenth of the people
check('computer settings', $r->computer()['settings'] ?? null, ['shipyard_mix' => ['fighter' => 15, 'station' => 10, 'general' => 10, 'carrier' => 5, 'heavy' => 20], 'draft' => 10]);

// Passing freighters (RealmForge 0.4's offers; an older engine ignores the section): each kind is named and
// described, grain comes cheaper than the market's base price, and the hauler pays more than the market buys back for
$offers = Rulesets::load('sovereign', $dir)['offers'];
$words = require "$dir/sovereign/lang/en.php";
$unnamed = [];
foreach (array_keys($offers) as $kind) {
    foreach (["offer.$kind", "offer.$kind.desc"] as $key) {
        if (!isset($words[$key])) {
            $unnamed[] = $key;
        }
    }
}
check('freighters and bombs named', [array_keys($offers), $unnamed],
    [['grain_freighter', 'food_hauler', 'merchant_convoy', 'black_nova', 'black_toxin', 'black_psionic'], []]);
$food = Rulesets::load('sovereign', $dir)['market']['food'];
check('freighter prices', [$offers['grain_freighter']['price']['credits'] / $offers['grain_freighter']['gives']['resources']['food'] < $food['price'],
    $offers['food_hauler']['gives']['resources']['credits'] / $offers['food_hauler']['price']['food'] > $food['price'] * $food['sell_share']],
    [true, true]);

// The lottery module's limits (RealmForge 0.4's module API 2; an older engine ignores the section) and its wording: each
// line exists and uses only the parameters the module passes (modules/empire/lottery/Lottery.php)
check('lottery limits', Rulesets::load('sovereign', $dir)['modules'],
    ['lottery' => ['resource' => 'credits', 'max_stake' => 2500, 'daily' => 3, 'allow' => ['credits', 'notice']]]);
$passed = ['won' => ['numbers', 'ticket', 'matches', 'prize', 'resource'], 'lost' => ['numbers', 'ticket', 'matches'],
    'jackpot' => ['empire', 'prize', 'resource', 'numbers']];
$lottery = [];
foreach ($passed as $event => $params) {
    $line = $words["news.module.lottery.$event"] ?? '';
    $used = preg_match_all('/\{([a-z_]+)\}/', $line, $found) ? $found[1] : [];
    $lottery[$event] = [$line !== '', array_values(array_diff($used, $params)), array_values(array_diff($params, $used)) === []];
}
check('lottery wording', $lottery, ['won' => [true, [], true], 'lost' => [true, [], true], 'jackpot' => [true, [], true]]);

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, []);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'sovereign', "$dir/sovereign/lang/en.php", [
    'term.empire' => 'empire', 'term.land' => 'planets', 'term.acre' => 'planet', 'term.acres' => 'planets',
    'term.alliance' => 'coalition', 'term.treaty' => 'accord',
    'term.treaties' => 'accords', 'page.found' => 'Found your empire', 'page.war' => 'Fleet command',
    'page.diplomacy' => 'Accords', 'page.market' => 'Exchange', 'page.offers' => 'Passing freighters',
    'page.messages' => 'Transmissions', 'page.rankings' => 'Galactic standings', 'page.news' => 'Galactic news',
    'page.hall_of_fame' => 'Hall of Sovereigns'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/sovereign/lang/en.php", 'deepspace:system bridge:mono / deepspace'), []);
// Every planet, craft, operation, attack and store has its picture, and the files keep to the engine's limits
if (class_exists(\RealmForge\Core\Images::class) && method_exists($r, 'images')) {
    $img = $r->images();
    check('the pictures are all there, within the limits', \RealmForge\Core\Images::warnings('sovereign', $img, $dir), []);
    check('the logo, banner and favicon', [$img['logo'], $img['banner'], $img['favicon']], ['logo.webp', 'banner.webp', 'favicon.png']);
    check('a picture for every key', [array_keys($img['units']), array_keys($img['ops']), array_keys($img['attack_types']),
        array_keys($img['resources']), array_keys($img['land_types'])],
        [array_keys($r->units()), array_keys($r->ops()), array_keys($r->attackTypes()), array_keys($r->resources()),
            array_keys($r->landTypes())]);
}

// Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names.
computerNameChecks(Rulesets::load('sovereign', $dir));

finish();
