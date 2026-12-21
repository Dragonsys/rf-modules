<?php

declare(strict_types=1);

/**
 * Checks for The Glass Falcon ruleset (rulesets/empire/glassfalcon) against a RealmForge checkout: the package loads, a
 * month worked out by hand, hiring and skill, the peoples' traits, approval and its ladder, research, storage,
 * training, the counting house, walls, and that bad sections of the county's own are refused.
 *
 *   php tests/empire/glassfalcon.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/glassfalcon.php";
require dirname(__DIR__) . "/lib/check.php";
use RealmForge\Core\Rulesets;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Glassfalcon\FalconRuleset;
$r = EmpireFamily::ruleset('glassfalcon', $dir);
check('twenty peoples', count($r->races()), 20);
$s = $r->newEmpire(['race' => 'human']);
check('start', [$s->totalLand(), $s->population, $s->resources['silver'], $s->units['levy'], $s->unrest],
    [100, 100, 15000, 100, 'uneasy']);
check('start workers', $s->workers, ['farmer' => 15, 'armourer' => 10, 'builder' => 20, 'alchemist' => 30,
    'merchant' => 5, 'scientist' => 10, 'druid' => 10]);
check('start room', $r->capacity($s), 2000);

// One plain month, by hand (every worker at skill 7.0, so 0.7 of a share):
//  produce: grain 15 x 0.7 = 10.5 -> 11; arms 7; stone 14; silver 30 x 70 + 5 x 42 = 2,310; lore 7; runes 7
//  upkeep:  7 lore on 100 acres cuts upkeep by 0.07%: wages 1,500 -> 1,499; land 200; levies 40
//           silver 15,000 + 2,310 - 1,499 - 200 - 40 = 15,571
//  feed:    (100 people + 100 levies) x 0.075 = 15; grain 2,000 + 11 - 15 = 1,996; 3% spoils (59.88 -> 60) = 1,936
//  grow:    10% of 100 = 10 (room for 2,000); approval 50 -> 52, still uneasy; skill 7.0 -> 7.25
$t = $r->tick($s, new TickContext())->state;
check('month silver', $t->resources['silver'], 15571);
check('month grain', $t->resources['food'], 1936);
check('month stone, arms, runes, lore', [$t->resources['stone'], $t->resources['weapons'], $t->resources['runes'],
    $t->resources['lore']], [214, 395, 31, 7]);
check('month people', $t->population, 110);
check('month approval', [$t->extra['approval'], $t->unrest], [52.0, 'uneasy']);
check('month skill', $t->extra['skill']['farmer'], 7.25);

// Hiring farmers: a tenth of the people move in; farmers go from 15% to 25% and their skill to (7 x 15 + 5 x 10) / 25
$t = $r->tick($s, new TickContext('hirefarmers'))->state;
check('hire mix', round($t->extra['mix']['farmer'], 6), 0.25);
check('hire skill', $t->extra['skill']['farmer'], 6.45);   // 6.2 hired, then a month's +0.25
check('hire workers', $t->workers['farmer'], 25);
check('others give way', round(array_sum($t->extra['mix']), 9), 1.0);
// An academy hires at 7.0
$t = $r->tick($s->with(['buildings' => ['academy' => 1]]), new TickContext('hirefarmers'))->state;
check('academy hire skill', $t->extra['skill']['farmer'], 7.25);

// Peoples: trade factors (halfling farmers 120%), wages (ghouls none), dwarves build free, wolfkin build nothing,
// the fey start with their glade and wellspring
$h = $r->newEmpire(['race' => 'halfling']);
check('halfling farmers', round($r->jobFactor($h, 'farmer'), 9), 0.84);
$g = $r->tick($r->newEmpire(['race' => 'ghoul']), new TickContext())->state;
check('ghouls draw no wages', $g->resources['silver'] > 15571, true);
check('dwarves build free', $r->modifier($r->newEmpire(['race' => 'dwarf']), 'build_cost'), 0.0);
check('wolfkin build nothing', $r->cannotBuild($r->newEmpire(['race' => 'wolfkin']), 'library'), 'race');
check('fey start buildings', $r->newEmpire(['race' => 'fey'])->buildings, ['glade' => 1, 'wellspring' => 1]);
check('elf mages', $r->modifier($r->newEmpire(['race' => 'elf']), 'magic'), 1.1);
check('people-only building', $r->cannotBuild($s->with(['buildings' => ['towers' => 1]]), 'maze'), 'race');

// Improvements: a school lifts every trade 3%; a county farmstead makes 50 bushels
check('school', round($r->jobFactor($s->with(['buildings' => ['school' => 1]]), 'builder'), 9), 0.721);
$t = $r->tick($s->with(['buildings' => ['farmstead' => 1]]), new TickContext())->state;
check('farmstead', $t->resources['food'], 1985);   // 2,000 + 61 - 15 = 2,046, less 3% (61.38 -> 61)
// Storage: a granary keeps the grain from spoiling
$t = $r->tick($s->with(['buildings' => ['granary' => 1]]), new TickContext())->state;
check('granary keeps grain', $t->resources['food'], 1996);
// Training: a yard trains 1% of the levies to the first troop
$t = $r->tick($s->with(['buildings' => ['yard' => 1]]), new TickContext())->state;
check('yard trains', [$t->units['levy'], $t->units['sentinel'] ?? 0], [99, 1]);
// The counting house pays 2% on up to 100,000 silver
$t = $r->tick($s->with(['buildings' => ['bank' => 1]]), new TickContext())->state;
check('counting house', $t->resources['silver'], 15571 + 346 - 40);   // 2% of 17,310 after the month's output, less its 40 upkeep

// Research: 25 lore per acre is the cap, a quarter off every upkeep
check('research cap', $r->modifier($s->with(['resources' => ['lore' => 5000] + $s->resources]), 'upkeep.silver'), 0.75);

// Approval: hunger costs 10 points; a long revolt cuts work; the ladder follows the rating
$hungry = $s->with(['resources' => ['food' => 0] + $s->resources]);
$t = $r->tick($hungry, new TickContext())->state;
check('hunger approval', $t->extra['approval'], 42.0);
check('ladder', [$r->step(60), $r->step(45), $r->step(30), $r->step(29.9)], ['content', 'uneasy', 'restless', 'revolt']);
check('low approval works less', round($r->jobFactor($s->with(['extra' => ['approval' => 20.0] + $s->extra]), 'farmer'), 9), 0.525);
check('approval room', $r->capacity($s->with(['extra' => ['approval' => 100.0] + $s->extra])), 3000);

// A year of plain months stays fed and paid
$t = $s; for ($i = 0; $i < 8; $i++) { $t = $r->tick($t, new TickContext())->state; }
echo "after a year: ", json_encode(['silver' => $t->resources['silver'], 'grain' => $t->resources['food'],
    'people' => $t->population, 'approval' => $t->extra['approval'], 'score' => $r->score($t)]), "\n";
check('a year content', $t->unrest, 'content');

// Bad sections of the county's own are refused
function refused(array $c): array { try { return ['accepted as ' . (new FalconRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('glassfalcon', $dir);
$c['labour']['mix']['farmer'] = 0.5;
$c['labour']['bonuses']['tower'] = ['farmer' => 1.1];
$c['peoples']['human']['jobs'] = ['miner' => 1.1];
check('bad labour refused', refused($c), ['labour.mix must be shares of 0 or more that add up to 1',
    'labour.bonuses.tower is not a building', 'peoples.human.jobs.miner is not a job']);
$c = Rulesets::load('glassfalcon', $dir);
$c['approval']['steps'] = [50];
$c['storage']['granary'] = 'mana';
$c['research']['resource'] = 'mana';
check('bad approval, storage, research refused', refused($c), [
    'approval.steps must give one threshold for every unrest level but the last',
    'storage.granary must be a building that keeps a resource', 'research.resource is not a resource']);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/glassfalcon/lang/en.php"), []);

[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', in_array('glassfalcon', array_keys($ok), true), true);
// Bonuses in force: dwarves build free (listed under their race) and lore cuts upkeep; every modifier's parts
// multiply to its total.
$d = $r->newEmpire(['race' => 'dwarf']);
$bonus = sourcesAddUp($r, $d->with(['resources' => ['lore' => 500] + $d->resources]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['research']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Abdicating and starting over, and idle counties cleared after 7 days
if (method_exists($r, 'defeat')) {
    $d = $r->defeat();
    check('defeat settings', [$d['abdicate'], $d['restart']['allowed'], $d['idle_days'], $d['idle_action'], $d['when']],
        ['dead', true, 7, 'delete', []]);
}

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, ['race' => 'human']);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'glassfalcon', "$dir/glassfalcon/lang/en.php", [
    'term.empire' => 'county', 'term.empires' => 'counties', 'term.alliance' => 'league', 'term.treaty' => 'pact',
    'page.my_empire' => 'My county', 'page.found' => 'Raise your county', 'page.war' => 'Muster',
    'page.diplomacy' => 'Pacts', 'page.market' => 'Marketplace', 'page.bank' => 'Treasury',
    'page.messages' => 'Letters', 'page.rankings' => 'Roll of counties', 'page.news' => 'Heralds',
    'page.hall_of_fame' => 'Hall of the Falcon'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/glassfalcon/lang/en.php", 'heraldry:humanist glass:humanist / heraldry'), []);

// Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and
// where the engine has the strategy, a ruler spends its months on the hiring the hints value most.
$cfg = Rulesets::load('glassfalcon', $dir);
$words = $cfg['computer']['names'] ?? [];
check('computer names: player words are 2 to 12 letters or digits', array_values(array_filter($words['players'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9]{2,12}$/', $w) !== 1)), []);
check('computer names: empire words pass the empire name rule', array_values(array_filter($words['empires'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9][A-Za-z0-9 \'.-]{1,30}[A-Za-z0-9.]$/', $w) !== 1 || str_contains($w, '  '))), []);
check('computer names: there are words of both kinds', [count($words['players'] ?? []) >= 5, count($words['empires'] ?? []) >= 5], [true, true]);
if (class_exists(\RealmForge\Engine\Computer\EmpireStrategy::class) && class_exists(\RealmForge\Core\ComputerContext::class)
    && method_exists($r, 'computer')) {
    $dice = new class implements \RealmForge\Core\Random {
        public function between(float $min, float $max): float
        {
            return $min + mt_rand() / mt_getrandmax() * ($max - $min);
        }
    };
    $rivals = static fn (): array => array_map(static fn (int $id): array => ['empire_id' => $id, 'name' => "Rival$id", 'rank' => $id,
        'score' => 100, 'land' => 0, 'protected' => false, 'range' => false, 'friend' => false, 'distance' => null, 'reach' => true], [2, 3, 4]);
    // how often the strategy spends its turns on each focus action ('' is a plain turn), over every personality and
    // difficulty, 30 seeds each
    $strategy = new \RealmForge\Engine\Computer\EmpireStrategy($r);
    $spent = [];
    foreach (['builder', 'raider', 'trader', 'turtle'] as $personality) {
        foreach (['easy', 'normal', 'hard'] as $difficulty) {
            for ($seed = 1; $seed <= 30; $seed++) {
                mt_srand($seed);
                $view = ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'turns' => 8, 'resources' => ['silver' => 75000, 'food' => 12000, 'stone' => 1000, 'weapons' => 2000, 'runes' => 125, 'lore' => 0],
                    'meters' => [], 'protected_turns' => 0, 'score' => 100, 'population' => 100, 'units' => []]];
                $context = new \RealmForge\Core\ComputerContext(1, $personality, $difficulty, $view,
                    ['turns' => ['action', 'times'], 'act' => ['action', 'target', 'item', 'amount']], 1_800_000_000, 8, 0, [], $dice, $rivals);
                foreach ($strategy->decide($context) as $move) {
                    if ($move->action === 'turns') {
                        $a = (string)$move->params['action'];
                        $spent[$a] = ($spent[$a] ?? 0) + 1;
                    }
                }
            }
        }
    }
    arsort($spent);
    check('computer rulers spend most of their months hiring alchemists', array_key_first($spent), 'hirealchemists');
}


// The ruler's own strategy class (src/FalconStrategy.php, RealmForge 0.6): the war before an attack, in states built the way
// GET /api/v1/me shows them.
if (class_exists(\RealmForge\Engine\Computer\EmpireStrategy::class) && class_exists(\RealmForge\Core\ComputerContext::class)
    && method_exists($r, 'computer')) {
    $dice = new class implements \RealmForge\Core\Random {
        public function between(float $min, float $max): float
        {
            return $min + mt_rand() / mt_getrandmax() * ($max - $min);
        }
    };
    $strategy = new \RealmForge\Rulesets\Glassfalcon\FalconStrategy($r);
    check('computer strategy: the config names the class, and it is a strategy',
        [$cfg['computer']['strategy'], $strategy instanceof \RealmForge\Core\ComputerStrategy], ['FalconStrategy', true]);
    $rivals = static fn (): array => array_map(static fn (int $id): array => ['empire_id' => $id, 'name' => "Rival$id", 'rank' => $id, 'score' => 3000 + $id,
        'land' => 100, 'protected' => false, 'range' => false, 'friend' => false, 'distance' => null, 'reach' => true], [2, 3, 4]);
    $view = ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 8,
        'resources' => ['silver' => 500000, 'food' => 100000, 'stone' => 1000, 'weapons' => 20000, 'runes' => 5000, 'lore' => 0],
        'meters' => [], 'units' => ['levy' => 500, 'sentinel' => 200, 'mage' => 5], 'population' => 10000, 'score' => 5000, 'protected_turns' => 0],
        'modifiers' => ['totals' => []]];
    $attacks = 0;
    $declared = true;
    foreach (['builder', 'raider', 'trader', 'turtle'] as $personality) {
        foreach (['easy', 'normal', 'hard'] as $difficulty) {
            for ($seed = 1; $seed <= 15; $seed++) {
                mt_srand($seed);
                $context = new \RealmForge\Core\ComputerContext(1, $personality, $difficulty, $view, ['turns' => ['action', 'times'],
                    'attack' => [], 'declare_war' => [], 'train' => [], 'build' => []], 1_800_000_000, 8, 0, [], $dice, $rivals);
                $run = array_values($strategy->decide($context));
                foreach ($run as $i => $m) {
                    if ($m->action === 'attack') {
                        $attacks++;
                        $before = $run[$i - 1] ?? null;
                        $declared = $declared && $before !== null && $before->action === 'declare_war' && $before->params === ['target' => $m->params['target']];
                    }
                }
            }
        }
    }
    check('a ruler attacks, and every attack is preceded by a war declared on the same ruler', [$attacks > 0, $declared], [true, true]);
}

finish();
