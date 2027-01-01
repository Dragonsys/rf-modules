<?php

declare(strict_types=1);

/**
 * Checks for Once A Day Dynasty (rulesets/orders/dynasty) against a RealmForge checkout: the package has no problems and is a whole
 * Orders game, its class loads, the map (52 provinces, five mountains, 22 holdfasts, three homes for each dynasty, every province
 * reachable, the dynasties evenly placed), the start, the settings, its themes, pictures and wording, and the rules of the
 * holdfasts worked out on boards built by hand: claims after movement and how they stick, the reckoning on every fourth turn and
 * nowhere else, raising and disbanding with every refusal, the forced removal in place-key order, the score and the win.
 *
 *   php tests/orders/dynasty.php <path to realmforge> [<rulesets folder>, default rulesets/orders]
 */
$usage = "tests/orders/dynasty.php";
require dirname(__DIR__) . "/lib/check.php";
use RealmForge\Core\Clock;
use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Core\Config;
use RealmForge\Core\Database;
use RealmForge\Core\GameError;
use RealmForge\Core\Images;
use RealmForge\Core\Lang;
use RealmForge\Core\Random;
use RealmForge\Core\Rulesets;
use RealmForge\Orders\Board;
use RealmForge\Orders\Computer\OrdersHost;
use RealmForge\Orders\Computer\OrdersStrategy;
use RealmForge\Orders\BoardView;
use RealmForge\Orders\Game;
use RealmForge\Orders\OrderDraft;
use RealmForge\Orders\RoundOutcome;
use RealmForge\Orders\SettleResult;
use RealmForge\Orders\SideSeat;
use RealmForge\Orders\SideState;
use RealmForge\Orders\TurnOutcome;
use RealmForge\Orders\TurnRandom;
use RealmForge\Orders\Rulesets\ConfigOrdersRuleset;
use RealmForge\Orders\Rulesets\OrdersRulesetInterface;
use RealmForge\Orders\Rulesets\OrdersRulesetSchema;
use RealmForge\Rulesets\Dynasty\DynastyRuleset;
use RealmForge\Rulesets\Dynasty\DynastyStrategy;
use RealmForge\Services\Migrator;
use RealmForge\Tests\DbTestCase;

if (!class_exists(OrdersRulesetSchema::class)) {
    echo "skipped: this engine has no Orders family\n";
    finish();
}

// ---------------------------------------------------------------------------------------------------------- the package

check('package has no problems', Rulesets::problems($dir)['dynasty'] ?? [], []);
check('it is an Orders game', Rulesets::family('dynasty', $dir), 'orders');
$manifest = json_decode((string)file_get_contents("$dir/dynasty/ruleset.json"), true);
check('the manifest', [$manifest['key'], $manifest['name'], $manifest['engine'], $manifest['class']],
    ['dynasty', 'Once A Day Dynasty', '^0.7 || ^0.8 || ^0.9', 'DynastyRuleset']);

$config = Rulesets::load('dynasty', $dir);
$schema = new OrdersRulesetSchema();
check('the identity is whole', $schema->identity($config), []);
check('it is a whole game now, not only an identity', $schema->identityOnly($config), false);
check('the schema finds no problems', $schema->validate($config), []);

// The engine finds a ruleset's class by its own autoloader, which looks in the engine's rulesets folder; load it from here
require_once "$dir/dynasty/src/DynastyRuleset.php";
$rules = new DynastyRuleset($config);
check('the class is an Orders ruleset', [$rules instanceof ConfigOrdersRuleset, $rules instanceof OrdersRulesetInterface, $rules->key(),
    $rules->family()], [true, true, 'dynasty', 'orders']);

// ------------------------------------------------------------------------------------------------------------------ the map

$map = $rules->map();
$places = $map['places'];
check('52 provinces', count($places), 52);
$terrainCount = array_count_values(array_column($places, 'terrain'));
ksort($terrainCount);
check('the terrain of the provinces', $terrainCount, ['forest' => 10, 'hill' => 10, 'marsh' => 10, 'mountain' => 5, 'plain' => 17]);
check('the five terrains of the map', array_keys($map['terrain']), ['plain', 'forest', 'hill', 'marsh', 'mountain']);

$homes = $rules->homes();
check('five dynasties', array_keys($homes), ['arvel', 'corrin', 'deshane', 'morwen', 'talreth']);
check('three homes each', array_map('count', $homes), ['arvel' => 3, 'corrin' => 3, 'deshane' => 3, 'morwen' => 3, 'talreth' => 3]);
$allHomes = array_merge(...array_values($homes));
check('fifteen homes, none shared', count(array_unique($allHomes)), 15);
check('seven neutral holdfasts, none of them a home', [count(DynastyRuleset::NEUTRAL), array_intersect(DynastyRuleset::NEUTRAL, $allHomes)], [7, []]);
$holdfasts = $rules->holdfasts();
check('22 holdfasts, each a different province', count(array_unique($holdfasts)), 22);
check('every holdfast is a province of the map', array_values(array_diff($holdfasts, array_keys($places))), []);
check('no holdfast is a mountain', array_values(array_filter($holdfasts, static fn(string $h): bool => $places[$h]['terrain'] === 'mountain')), []);

// who is next to whom, and how far everything is, walking only where a banner may go
$next = [];
foreach ($map['links'] as [$a, $b]) {
    $next[$a][] = $b;
    $next[$b][] = $a;
}
$open = static fn(string $p): bool => in_array($places[$p]['terrain'], $rules->unitTypes()['banner']['terrain'], true);
/** @param list<string> $from @return array<string,int> steps from the nearest of $from to each province a banner can reach */
$steps = static function (array $from) use ($next, $open): array {
    $dist = array_fill_keys($from, 0);
    $queue = $from;
    while ($queue !== []) {
        $at = array_shift($queue);
        foreach ($next[$at] ?? [] as $to) {
            if (!isset($dist[$to]) && $open($to)) {
                $dist[$to] = $dist[$at] + 1;
                $queue[] = $to;
            }
        }
    }
    return $dist;
};
$walkable = array_values(array_filter(array_keys($places), $open));
check('47 provinces can be entered', count($walkable), 47);
$allReach = true;
foreach ($homes as $seat => $list) {
    $allReach = $allReach && count($steps($list)) === count($walkable);
}
check('from every dynasty every province that can be entered is reachable', $allReach, true);
check('every mountain is linked, and no link joins a province to itself or twice', [
    array_values(array_filter(array_keys($places), static fn(string $p): bool => $places[$p]['terrain'] === 'mountain' && empty($next[$p]))),
    count($map['links']), count(array_unique(array_map(static fn(array $l): string => min($l[0], $l[1]) . '|' . max($l[0], $l[1]), $map['links'])))],
    [[], 87, 87]);
$apart = PHP_INT_MAX;
foreach ($homes as $seat => $list) {
    $dist = $steps($list);
    foreach ($homes as $other => $theirs) {
        foreach ($seat === $other ? [] : $theirs as $h) {
            $apart = min($apart, $dist[$h]);
        }
    }
}
check('two dynasties\' homes are never closer than four steps', $apart, 4);
$near = [];
$nearest = [];
foreach ($homes as $seat => $list) {
    $dist = $steps($list);
    $near[$seat] = count(array_filter(DynastyRuleset::NEUTRAL, static fn(string $h): bool => $dist[$h] <= 3));
    $nearest[$seat] = min(array_map(static fn(string $h): int => $dist[$h], DynastyRuleset::NEUTRAL));
}
check('every dynasty has a neutral holdfast two steps from a home', array_values(array_unique($nearest)), [2]);
check('every dynasty has three or four neutral holdfasts within three steps', [min($near) >= 3, max($near) - min($near) <= 1], [true, true]);
$byTerrain = [];
foreach ($homes as $seat => $list) {
    $kinds = array_map(static fn(string $h): string => $places[$h]['terrain'], $list);
    sort($kinds);
    $byTerrain[implode(',', $kinds)] = true;
}
check('every dynasty has the same kinds of ground under its homes', count($byTerrain), 1);

// ---------------------------------------------------------------------------------------------------------- the settings

check('turns', $rules->turns(), ['hour' => 20, 'length_hours' => 24, 'first_window_hours' => 12, 'lock_seconds' => 0]);
check('the banner', $rules->unitTypes(), ['banner' => ['power' => 1, 'moves' => true, 'terrain' => ['plain', 'forest', 'hill', 'marsh'], 'limit' => null]]);
check('orders', $rules->orderTypes(), ['types' => ['hold', 'move', 'support', 'raise', 'disband'],
    'support' => ['enabled' => true, 'foreign' => true], 'extra' => ['raise', 'disband']]);
check('a pushed-out banner may fall back to three places', $rules->resolution(), ['dislodged' => 'retreat', 'retreat_choices' => 3]);
check('idle', $rules->idle(), ['dormant_after' => 3, 'out_after' => 10]);
check('reports', $rules->reports(), ['reveal' => 'seen', 'keep' => 'round']);
check('dynasties are seats, and nobody may rename a banner', [$rules->sides()['mode'], $rules->sides()['rename_units']], ['seats', false]);
check('a round can only be won while at least two dynasties are in play', $rules->sides()['min_to_win'] ?? null, 2);

$starts = [];
foreach (array_keys($homes) as $i => $seat) {
    $start = $rules->startSide(new SideSeat($seat, ucfirst($seat), $i + 1), [])->units;
    $starts[$seat] = [array_column($start, 'place') === $homes[$seat], array_unique(array_column($start, 'type')), count($start)];
}
check('every dynasty starts with a banner on each of its three homes', $starts, array_fill_keys(array_keys($homes), [true, ['banner'], 3]));

// ------------------------------------------------------------------------------------------------------- themes and wording

$look = new class ($config) {
    public function __construct(private array $config)
    {
    }

    public function theme(): array
    {
        $themes = [];
        foreach ($this->config['themes'] as $key => $def) {
            $themes[(string)$key] = \RealmForge\Core\Themes::definition($def);
        }
        return ['base' => \RealmForge\Core\Themes::definition($this->config['theme'] ?? null), 'themes' => $themes,
            'default' => $this->config['default_theme'] ?? null];
    }
};
check('the themes', themeProblems($look, "$dir/dynasty/lang/en.php", 'parchment:serif candlelight:serif / parchment'), []);

$langFile = "$dir/dynasty/lang/en.php";
$lang = require $langFile;
check('the words for dynasties', namesWork($engine, 'dynasty', $langFile, ['term.side' => 'dynasty', 'term.sides' => 'dynasties']), []);
check('no engine placeholder is left unfilled in an overridden line', unfilledPlaceholders($engine, $langFile), []);
$names = [];
$provinces = [];
foreach ($lang as $key => $text) {
    if (str_starts_with($key, 'place.')) {
        $names[substr($key, 6)] = $text;
    } elseif (str_starts_with($key, 'province.')) {
        $provinces[substr($key, 9)] = $text;
    }
}
check('every province is named, and the news names it the same way', [array_keys($names) === array_keys($places), $names === $provinces], [true, true]);
check('no two provinces share a name', count(array_unique($names)), 52);
$wanted = ['error.raise_not_home', 'orders.ordered_one', 'ranking.score', 'ranking.units', 'report.h.units', 'report.standing', 'report.reason.extra_order', 'order.raise', 'order.disband', 'unit.banner', 'reason.crown_taken', 'news.holdfast_claimed',
    'news.holdfast_taken', ...array_map(static fn(string $s): string => "seat.$s", array_keys($homes)),
    ...array_map(static fn(string $t): string => "terrain.$t", array_keys($map['terrain']))];
check('the wording has the game\'s own lines', array_values(array_filter($wanted, static fn(string $k): bool => !isset($lang[$k]))), []);

/** The parameters of the news and notes that the checks below produce, so the wording can be held up against them. */
$seen = ['news' => [], 'note' => [], 'reason' => []];
/** @param array<string,mixed> $params */
$fills = static function (string $key, array $params) use ($lang): bool {
    preg_match_all('/\{([a-z_]+)\}/', $lang[$key] ?? '', $m);
    return array_diff($m[1], array_keys($params)) === [];
};

// --------------------------------------------------------------------------------------------------------------- pictures

$images = Images::normalize($config['images']);
check('the logo, banner and favicon', [$images['logo'], $images['banner'], $images['favicon']], ['logo.webp', 'banner.webp', 'favicon.png']);
check('the banner unit and the five terrains have a picture each', [$images['units'], array_keys($images['terrain'])],
    [['banner' => 'unit-banner.webp'], ['plain', 'forest', 'hill', 'marsh', 'mountain']]);
check('the named pictures are all there, within the limits', Images::warnings('dynasty', $config['images'], $dir), []);
$named = [$images['logo'], $images['banner'], $images['favicon'], ...array_values($images['units']), ...array_values($images['terrain']), 'style.css'];
$files = array_map('basename', glob("$dir/dynasty/assets/*") ?: []);
sort($named);
sort($files);
check('every picture in assets/ is used, and nothing else is there but the stylesheet', $files, $named);

// ---------------------------------------------------------------------------------------------------------------- colours

// the contrast ratio of two #rrggbb colours (WCAG 2)
$luminance = static function (string $hex): float {
    $c = array_map(static fn(string $h): float => hexdec($h) / 255, str_split(substr($hex, 1), 2));
    $c = array_map(static fn(float $v): float => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
};
$contrast = static function (string $a, string $b) use ($luminance): float {
    [$x, $y] = [$luminance($a), $luminance($b)];
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
};
$faint = [];
foreach ($config['themes'] as $key => $theme) {
    foreach (['text', 'muted', 'accent', 'ok', 'bad', 'warn'] as $colour) {
        foreach (['bg', 'panel'] as $ground) {
            if ($contrast($theme['colors'][$colour], $theme['colors'][$ground]) < 4.5) {
                $faint[] = "$key.$colour on $ground";
            }
        }
    }
}
check('every text colour of both themes reads at 4.5:1 or better on the page and the panels', $faint, []);
// two terrains look alike when they are close in both lightness and colour: each pair must differ clearly in one
$rgb = static fn(string $hex): array => array_map('hexdec', str_split(substr($hex, 1), 2));
$alike = [];
$colours = array_map(static fn(array $t): string => $t['color'], $config['map']['terrain']);
foreach ($colours as $a => $ca) {
    foreach ($colours as $b => $cb) {
        if ($a < $b) {
            $distance = sqrt(array_sum(array_map(static fn(int $x, int $y): int => ($x - $y) ** 2, $rgb($ca), $rgb($cb))));
            if ($contrast($ca, $cb) < 1.5 && $distance < 90) {
                $alike[] = "$a/$b";
            }
        }
    }
}
check('no two terrains are drawn in colours that are hard to tell apart', $alike, []);
check('the stylesheet restyles the banners on the map', [
    str_contains((string)file_get_contents("$dir/dynasty/assets/style.css"), '.map-unit'),
    str_contains((string)file_get_contents("$dir/dynasty/assets/style.css"), '.map-mine'),
], [true, true]);

// ----------------------------------------------------------------------------------------------------- the holdfast rules

$adjacent = array_map(static fn(array $to): array => array_values($to), $next);
$terrain = array_map(static fn(array $p): string => $p['terrain'], $places);
$types = array_map(static fn(array $t): array => ['moves' => $t['moves'], 'terrain' => $t['terrain']], $rules->unitTypes());
/** @param array<int,array{0:int,1:string}> $stand unit id => [side, place] */
$boardOf = static function (array $stand) use ($terrain, $adjacent, $types): Board {
    $units = [];
    foreach ($stand as $id => [$side, $place]) {
        $units[$id] = ['side' => $side, 'type' => 'banner', 'power' => 1, 'place' => $place];
    }
    return new Board($terrain, $adjacent, $units, $types);
};
$seatSides = ['arvel' => 1, 'corrin' => 2, 'deshane' => 3, 'morwen' => 4, 'talreth' => 5];
/**
 * The five dynasties as the hooks read them; $state overrides the values of a side (by id), and $banners sets how many banners it has.
 * @param array<int,array<string,mixed>> $state
 * @return list<SideState>
 */
$sidesOf = static function (array $state = [], array $banners = []) use ($seatSides): array {
    $out = [];
    foreach ($seatSides as $seat => $id) {
        $out[] = new SideState($id, ucfirst($seat), 'active', $banners[$id] ?? 3, $state[$id] ?? [], $seat);
    }
    return $out;
};
$turn = static fn(int $n): TurnOutcome => new TurnOutcome(1, $n);
/**
 * A raise or disband order as the engine lists it in a turn's outcome (the unit that wrote it, its side, the type, and the place it names).
 * @return array{unit:int, side:int, type:string, place:?string, from:?string, extra:array<string,mixed>}
 */
$order = static fn(int $unit, int $side, string $type, ?string $to = null): array => ['unit' => $unit, 'side' => $side, 'type' => $type,
    'place' => $to, 'from' => null, 'extra' => []];
/**
 * Settle a turn with the real hook and read the answer: the state every side holds afterwards (the one it had, for a side the answer leaves
 * out), the banners to create and to remove, the news and the report notes.
 * @param list<SideState> $sides
 * @param list<array<string,mixed>> $orders
 * @return array{state:array<int,array<string,mixed>>, create:list<array<string,mixed>>, remove:list<int>, news:list<array<string,mixed>>, notes:array<int,list<array<string,mixed>>>}
 */
$holdings = static function (array $sides, TurnOutcome $outcome, Board $board, array $orders = []) use ($rules): array {
    $result = $rules->settle(new TurnOutcome($outcome->roundId, $outcome->turnNo, orders: $orders), $board,
        new TurnRandom($outcome->roundId, $outcome->turnNo), $sides);
    $state = [];
    foreach ($sides as $s) {
        $state[$s->sideId] = $result->states[$s->sideId] ?? $s->state;
    }
    ksort($state);
    return ['state' => $state, 'create' => $result->create, 'remove' => $result->remove, 'news' => $result->news, 'notes' => $result->notes];
};
$arvel = $homes['arvel'];   // tarnholt, wenmere, brackdale

// What every dynasty claims at the start: its three homes
$plain = $holdings($sidesOf(), $turn(1), $boardOf([]));
check('with nothing on the board every dynasty keeps its three homes', array_map(static fn(array $s): array => $s['claims'], $plain['state']), [
    1 => ['brackdale', 'tarnholt', 'wenmere'], 2 => ['kestrelholt', 'orrick', 'vellmoor'], 3 => ['emberholt', 'farrowdene', 'quillon'],
    4 => ['calder_end', 'greyhallow', 'wyncote'], 5 => ['ashenbridge', 'corvale', 'talmarch']]);
check('and nothing else happens', [$plain['create'], $plain['remove'], $plain['news'], $plain['notes']], [[], [], [], []]);
check('the seat is the side\'s own, not part of its state', array_map(static fn(array $s): bool => isset($s['seat']), $plain['state']), array_fill(1, 5, false));

// Claims after movement: a banner on a neutral holdfast claims it, one on an ordinary province claims nothing
$r = $holdings($sidesOf(), $turn(2), $boardOf([10 => [1, 'marchgate'], 11 => [1, 'alder_cross'], 12 => [1, 'tarnholt'], 20 => [2, 'cinderford']]));
check('a banner on a neutral holdfast claims it', $r['state'][1]['claims'], ['brackdale', 'marchgate', 'tarnholt', 'wenmere']);
check('another dynasty claims the one it stands on', $r['state'][2]['claims'], ['cinderford', 'kestrelholt', 'orrick', 'vellmoor']);
check('a banner on an ordinary province, or on a home it already claims, claims nothing new', in_array('alder_cross', $r['state'][1]['claims'], true), false);
check('each claim is public news', array_map(static fn(array $n): array => [$n['event'], $n['params'], $n['public'], $n['side']], $r['news']),
    [['holdfast_claimed', ['name' => 'Arvel', 'province' => 'marchgate'], true, 1], ['holdfast_claimed', ['name' => 'Corrin', 'province' => 'cinderford'], true, 2]]);
$seen['news'] = [...$seen['news'], ...$r['news']];

// A claim sticks when the banner moves on, and goes to a rival whose banner stands there
$held = $sidesOf([1 => ['claims' => [...$arvel, 'marchgate']], 2 => ['claims' => ['cinderford', ...$homes['corrin']]]]);
$r = $holdings($held, $turn(2), $boardOf([10 => [1, 'alder_cross'], 20 => [2, 'orrick']]));
check('a claim holds when the banner has gone', [in_array('marchgate', $r['state'][1]['claims'], true), in_array('cinderford', $r['state'][2]['claims'], true), $r['news']],
    [true, true, []]);
$r = $holdings($held, $turn(2), $boardOf([10 => [1, 'alder_cross'], 20 => [2, 'marchgate']]));
check('a rival standing on it takes the claim', [$r['state'][1]['claims'], in_array('marchgate', $r['state'][2]['claims'], true)],
    [['brackdale', 'tarnholt', 'wenmere'], true]);
check('and that is news', array_map(static fn(array $n): array => [$n['event'], $n['params']], $r['news']),
    [['holdfast_taken', ['name' => 'Corrin', 'other' => 'Arvel', 'province' => 'marchgate']]]);
$seen['news'] = [...$seen['news'], ...$r['news']];
$r = $holdings($sidesOf(), $turn(2), $boardOf([20 => [2, 'tarnholt']]));
check('even a home can be taken', [$r['state'][1]['claims'], in_array('tarnholt', $r['state'][2]['claims'], true)], [['brackdale', 'wenmere'], true]);
check('the claim never moves while a banner of its owner stands on it', $holdings($sidesOf(), $turn(2), $boardOf([10 => [1, 'tarnholt']]))['news'], []);

// The reckoning: every fourth turn, and only then
$strong = $sidesOf([1 => ['claims' => [...$arvel, 'marchgate', 'greenholme']]]);   // five claims
$three = [10 => [1, 'tarnholt'], 11 => [1, 'wenmere'], 12 => [1, 'alder_cross']];   // alder_cross is no holdfast: three banners
foreach (array_slice($homes, 1) as $seat => $list) {   // the other four dynasties stand on their homes, so they are even
    foreach ($list as $i => $place) {
        $three[100 * $seatSides[$seat] + $i] = [$seatSides[$seat], $place];
    }
}
$r = $holdings($strong, $turn(4), $boardOf($three));
check('the fourth turn: five holdfasts and three banners owes two raises', $r['state'][1]['owed'], ['raise' => 2, 'disband' => 0]);
check('and the report says so', array_map(static fn(array $n): array => [$n['key'], $n['params']], $r['notes'][1]),
    [['reckoning_raise', ['count' => 2, 'claims' => 5, 'banners' => 3]]]);
$seen['note'] = [...$seen['note'], ...$r['notes'][1]];
check('a dynasty that is even owes nothing', [$r['state'][2]['owed'], $r['notes'][2] ?? null], [['raise' => 0, 'disband' => 0], null]);
$many = [10 => [1, 'alder_cross'], 11 => [1, 'cairnhill'], 12 => [1, 'saltford'], 13 => [1, 'thornlea'], 14 => [1, 'mirewick']];
$r = $holdings($sidesOf(), $turn(4), $boardOf($many));
check('five banners and three holdfasts owes two disbands', $r['state'][1]['owed'], ['raise' => 0, 'disband' => 2]);
check('and the report says that', array_map(static fn(array $n): array => [$n['key'], $n['params']], $r['notes'][1]),
    [['reckoning_disband', ['count' => 2, 'claims' => 3, 'banners' => 5]]]);
$seen['note'] = [...$seen['note'], ...$r['notes'][1]];
$owes = [];
foreach ([1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15] as $n) {
    $owes[$n] = $holdings($strong, $turn($n), $boardOf($three))['state'][1]['owed'];
}
check('no turn that is not a multiple of four does it', array_keys(array_filter($owes, static fn(array $o): bool => $o !== ['raise' => 0, 'disband' => 0])), []);
$again = [];
foreach ([8, 12, 16] as $n) {
    $again[$n] = $holdings($strong, $turn($n), $boardOf($three))['state'][1]['owed'];
}
check('the eighth, twelfth and sixteenth turns do', $again, array_fill_keys([8, 12, 16], ['raise' => 2, 'disband' => 0]));
check('the turn helpers', [DynastyRuleset::reckoningTurn(4), DynastyRuleset::reckoningTurn(5), DynastyRuleset::reckoningTurn(0),
    DynastyRuleset::owedTurn(5), DynastyRuleset::owedTurn(4), DynastyRuleset::owedTurn(1), DynastyRuleset::owedTurn(9)], [true, false, false, true, false, false, true]);
$r = $holdings($sidesOf([1 => ['owed' => ['raise' => 2, 'disband' => 0]]]), $turn(4), $boardOf($three));
check('the reckoning works from the claims, not from what was owed before', $r['state'][1]['owed'], ['raise' => 0, 'disband' => 0]);

// Raising: the turn after the reckoning, an empty home that is still claimed, up to what is owed
$owing = static fn(int $raise, int $disband = 0): array => ['owed' => ['raise' => $raise, 'disband' => $disband]];
$raising = $sidesOf([1 => ['claims' => [...$arvel, 'marchgate'], ...$owing(2)]]);
$two = [10 => [1, 'wenmere'], 11 => [1, 'alder_cross']];
$r = $holdings($raising, $turn(5), $boardOf($two), [$order(10, 1, 'raise', 'tarnholt'), $order(11, 1, 'raise', 'brackdale')]);
check('two raises on two empty homes are carried out', [$r['create'], $r['remove']], [
    [['side' => 1, 'type' => 'banner', 'place' => 'tarnholt'], ['side' => 1, 'type' => 'banner', 'place' => 'brackdale']], []]);
check('and nothing is owed afterwards', $r['state'][1]['owed'], ['raise' => 0, 'disband' => 0]);
$r = $holdings($raising, $turn(5), $boardOf([10 => [1, 'wenmere'], 11 => [1, 'mirewick']]), [$order(10, 1, 'raise', 'brackdale')]);
check('a raise on a home that its banner marched off this turn is carried out', $r['create'], [['side' => 1, 'type' => 'banner', 'place' => 'brackdale']]);
$r = $holdings($raising, $turn(5), $boardOf($two), [$order(10, 1, 'raise', 'tarnholt'), $order(11, 1, 'raise', 'brackdale')]);
check('the report says where', array_map(static fn(array $n): array => [$n['key'], $n['params']], $r['notes'][1]),
    [['banner_raised', ['province' => 'tarnholt']], ['banner_raised', ['province' => 'brackdale']]]);
$seen['note'] = [...$seen['note'], ...$r['notes'][1]];
$r = $holdings($raising, $turn(5), $boardOf($two), [$order(10, 1, 'raise', 'tarnholt'), $order(11, 1, 'raise', 'tarnholt')]);
check('two raises on one home raise one banner, and the other is refused', [count($r['create']), $r['notes'][1][1]['params']['reason'] ?? null],
    [1, 'raise_home_taken']);
$r = $holdings($raising, $turn(5), $boardOf($two + [12 => [1, 'cairnhill']]), [$order(10, 1, 'raise', 'tarnholt'), $order(11, 1, 'raise', 'brackdale'), $order(12, 1, 'raise', 'tarnholt')]);
check('no more banners are raised than were owed', [count($r['create']), $r['notes'][1][2]['params']['reason'] ?? null], [2, 'raise_nothing_owed']);

/** The reasons the orders were refused with, how many banners they created and how many they removed. */
$refused = static function (array $sides, int $turnNo, array $stand, array $orders) use ($holdings, $boardOf, $turn, &$seen): array {
    $r = $holdings($sides, $turn($turnNo), $boardOf($stand), $orders);
    $reasons = [];
    foreach ($r['notes'] as $notes) {
        foreach ($notes as $n) {
            if (isset($n['params']['reason'])) {
                $reasons[] = $n['params']['reason'];
                $seen['reason'][] = $n['params']['reason'];
                $seen['note'][] = $n;
            }
        }
    }
    return [$reasons, count($r['create']), count($r['remove'])];
};
check('a raise when nothing is owed is refused', $refused($sidesOf([1 => ['claims' => $arvel]]), 5, [10 => [1, 'wenmere']], [$order(10, 1, 'raise', 'tarnholt')]),
    [['raise_nothing_owed'], 0, 0]);
check('a raise on a home with a banner on it is refused', $refused($raising, 5, [10 => [1, 'wenmere'], 11 => [1, 'alder_cross']], [$order(11, 1, 'raise', 'wenmere')]),
    [['raise_home_taken'], 0, 0]);
check('a raise on a home that a rival stands on is refused, for the home is lost', $refused($raising, 5, [10 => [1, 'wenmere'], 20 => [2, 'tarnholt']], [$order(10, 1, 'raise', 'tarnholt')]),
    [['raise_home_lost'], 0, 0]);
check('so is a raise on a home that is no longer claimed', $refused($sidesOf([1 => ['claims' => ['brackdale', 'wenmere', 'marchgate'], ...$owing(1)]]), 5,
    [10 => [1, 'wenmere']], [$order(10, 1, 'raise', 'tarnholt')]), [['raise_home_lost'], 0, 0]);
check('a raise on another dynasty\'s home is refused', $refused($raising, 5, [10 => [1, 'wenmere']], [$order(10, 1, 'raise', 'kestrelholt')]),
    [['raise_not_home'], 0, 0]);
check('a raise that names no place is refused', $refused($raising, 5, [10 => [1, 'wenmere']], [$order(10, 1, 'raise')]), [['raise_not_home'], 0, 0]);
check('a raise written by someone else\'s banner is refused', $refused($raising, 5, [10 => [1, 'wenmere'], 20 => [2, 'orrick']], [$order(20, 1, 'raise', 'tarnholt')]),
    [['not_your_banner'], 0, 0]);
check('orders only count in the turn after a reckoning', $refused($raising, 6, [10 => [1, 'wenmere']], [$order(10, 1, 'raise', 'tarnholt')]), [[], 0, 0]);
check('a raise still counts when the banner that wrote it was destroyed in the turn', $refused($raising, 5, [10 => [1, 'wenmere']], [$order(99, 1, 'raise', 'tarnholt')]), [[], 1, 0]);

// Disbanding: a banner the dynasty owes takes itself off the board, and the rest are taken in place-key order
$over = $sidesOf([1 => ['claims' => $arvel, ...$owing(0, 2)]], [1 => 5]);
$r = $holdings($over, $turn(9), $boardOf($many), [$order(12, 1, 'disband')]);
check('one disbanded by order and one removed by place key (alder_cross comes first)', $r['remove'], [10, 12]);
check('the report tells both', array_map(static fn(array $n): array => [$n['key'], $n['params']], $r['notes'][1]),
    [['banner_disbanded', ['province' => 'saltford']], ['banner_removed', ['province' => 'alder_cross']]]);
$seen['note'] = [...$seen['note'], ...$r['notes'][1]];
check('and nothing is owed any more', $r['state'][1]['owed'], ['raise' => 0, 'disband' => 0]);
$r = $holdings($over, $turn(9), $boardOf($many));
check('with no orders the first two by place key go', $r['remove'], [10, 11]);
$r = $holdings($over, $turn(9), $boardOf($many), [$order(13, 1, 'disband'), $order(14, 1, 'disband'), $order(10, 1, 'disband')]);
check('orders count up to what is owed, lowest unit first', [$r['remove'], $r['notes'][1][2]['params']['reason'] ?? null], [[10, 13], 'disband_nothing_owed']);
$seen['reason'][] = 'disband_nothing_owed';
$r = $holdings($sidesOf([1 => ['claims' => $arvel, ...$owing(0, 3)]]), $turn(9), $boardOf([10 => [1, 'saltford'], 11 => [1, 'alder_cross']]));
check('no more banners are removed than the dynasty has', $r['remove'], [10, 11]);
check('a disband when nothing is owed is refused', $refused($sidesOf([1 => ['claims' => $arvel]]), 9, [10 => [1, 'saltford']], [$order(10, 1, 'disband')]),
    [['disband_nothing_owed'], 0, 0]);
check('a disband written for another dynasty\'s banner is refused and the banner stays', $refused($over, 9, [10 => [1, 'saltford'], 11 => [1, 'cairnhill'], 20 => [2, 'orrick']],
    [$order(20, 1, 'disband')]), [['not_your_banner'], 0, 2]);
$r = $holdings($over, $turn(9), $boardOf([10 => [1, 'saltford'], 11 => [1, 'cairnhill'], 20 => [2, 'orrick']]), [$order(20, 1, 'disband')]);
check('the other dynasty\'s banner is not among those removed', in_array(20, $r['remove'], true), false);
check('the turn after a reckoning with nothing owed changes nothing', $holdings($sidesOf(), $turn(5), $boardOf($three))['remove'], []);

// The order of everything does not matter, and a second run gives the same answer
$orders = [$order(11, 1, 'raise', 'brackdale'), $order(10, 1, 'raise', 'tarnholt')];
$first = $holdings($raising, $turn(5), $boardOf($two), $orders);
check('sides and orders in another order give the same result', $holdings(array_reverse($raising), $turn(5), $boardOf($two), array_reverse($orders)), $first);
check('and so does running it again', $holdings($raising, $turn(5), $boardOf($two), $orders), $first);
check('the state carries on from one turn to the next', $holdings(array_map(static fn(SideState $s): SideState => new SideState($s->sideId, $s->name, $s->status, $s->units,
    $first['state'][$s->sideId], $s->seat), $raising), $turn(6), $boardOf($two))['state'], $first['state']);

// Score and the crown
check('a dynasty with nothing stored scores its three homes', $rules->score(new SideState(1, 'Arvel', 'active', 3, [], 'arvel')), 3);
check('a dynasty with nothing at all scores nothing', $rules->score(new SideState(1, 'Arvel', 'active', 3)), 0);
check('the score is the holdfasts it claims, not its banners', $rules->score(new SideState(1, 'Arvel', 'active', 9, ['claims' => array_slice($holdfasts, 0, 7)])), 7);
check('a dynasty that lost them all scores nothing', $rules->score(new SideState(1, 'Arvel', 'active', 2, ['claims' => []], 'arvel')), 0);
// The holdfasts in play are the neutral ones and the homes of the seats taken, and the crown is more than three-fifths of them
// with two or three seats taken, more than half with four or five
$seated = static fn(int $n): array => array_slice($sidesOf(), 0, $n);   // the first $n seats taken: Arvel, then Corrin, ...
check('with every seat taken all 22 holdfasts are in play', $rules->holdfasts($sidesOf()), $holdfasts);
check("an empty seat's homes are out of play", [count($rules->holdfasts($seated(2))), array_values(array_intersect($rules->holdfasts($seated(2)), $homes['deshane']))],
    [13, []]);
check('the crown is more than three-fifths of the holdfasts in play, or more than half with four or five seats taken',
    array_map(static fn(int $n): int => $rules->crownAt($seated($n)), [1, 2, 3, 4, 5]), [7, 8, 10, 10, 12]);
check('a seat taken twice counts once', $rules->crownAt([...$seated(3), new SideState(9, 'Arvel again', 'active', 0, [], 'arvel')]), 10);
check("a dynasty that is out keeps its seat's homes in play", $rules->crownAt([...$seated(2), new SideState(3, 'Deshane', 'out', 0, ['claims' => []], 'deshane')]), 10);
$onEmpty = $holdings($seated(2), $turn(2), $boardOf([10 => [1, $homes['deshane'][0]]]));
check("a banner on an empty seat's home claims nothing", [$onEmpty['news'], in_array($homes['deshane'][0], $onEmpty['state'][1]['claims'] ?? [], true)], [[], false]);
check('while with the seat taken it takes the home', array_column($holdings($sidesOf(), $turn(2), $boardOf([10 => [1, $homes['deshane'][0]]]))['news'], 'event'),
    ['holdfast_taken']);

/**
 * The five dynasties with $claims[id] holdfasts each (none for the rest), and $status[id] where it is not active.
 * @param array<int,int> $claims
 * @param array<int,string> $status
 * @return list<SideState>
 */
$round = static function (array $claims, array $status = []) use ($seatSides, $holdfasts): array {
    $out = [];
    foreach ($seatSides as $seat => $id) {
        $out[] = new SideState($id, ucfirst($seat), $status[$id] ?? 'active', 4, ['claims' => array_slice($holdfasts, 0, $claims[$id] ?? 0)], $seat);
    }
    return $out;
};
$empty = $boardOf([]);
check('with five dynasties eleven holdfasts do not take the crown', $rules->roundEnd($round([1 => 11, 2 => 5]), $empty), null);
$won = $rules->roundEnd($round([2 => 5, 1 => 12, 3 => 3]), $empty);
check('twelve do, at once', [$won instanceof RoundOutcome, $won?->winnerSideId, $won?->reason], [true, 1, 'crown_taken']);
check('twenty-two do too', $rules->roundEnd($round([4 => 22]), $empty)?->winnerSideId, 4);
check('a dynasty that is out cannot win', $rules->roundEnd($round([1 => 12], [1 => 'out']), $empty), null);
check('a dormant one can', $rules->roundEnd($round([3 => 12], [3 => 'dormant']), $empty)?->winnerSideId, 3);
check('with four dynasties ten take the crown and nine do not', [$rules->roundEnd(array_slice($round([2 => 10]), 0, 4), $empty)?->winnerSideId,
    $rules->roundEnd(array_slice($round([2 => 9]), 0, 4), $empty)], [2, null]);
check('with two dynasties eight take the crown', $rules->roundEnd(array_slice($round([2 => 8]), 0, 2), $empty)?->winnerSideId, 2);
check('and seven do not', $rules->roundEnd(array_slice($round([2 => 7]), 0, 2), $empty), null);
check('nobody to win', $rules->roundEnd([], $empty), null);

// Who holds each holdfast, for the map: the claims, never an out dynasty's
$owners = $rules->placeOwners($empty, $round([1 => 2, 2 => 0]));
check('the map shows who claims each holdfast', $owners, [$holdfasts[0] => 1, $holdfasts[1] => 1]);
check('a dynasty with nothing stored holds its homes on the map', $rules->placeOwners($empty, [new SideState(4, 'Corrin', 'active', 3, [], 'corrin')]),
    ['kestrelholt' => 4, 'orrick' => 4, 'vellmoor' => 4]);
check('an out dynasty holds nothing on the map', $rules->placeOwners($empty, $round([1 => 3], [1 => 'out'])), []);
check('nobody holds anything with no dynasties', $rules->placeOwners($empty, []), []);

// Beaten: no banner on the board and no holdfast claimed
$lost = new SideState(2, 'Corrin', 'active', 0, ['claims' => []], 'corrin');
check('a dynasty with no banners and no holdfasts is beaten', $rules->beaten($lost, $empty), true);
check('a banner left anywhere keeps it in play', $rules->beaten($lost, $boardOf([7 => [2, 'marchgate']])), false);
check("another dynasty's banner does not", $rules->beaten($lost, $boardOf([7 => [1, 'marchgate']])), true);
check('a holdfast still claimed keeps it in play', $rules->beaten(new SideState(2, 'Corrin', 'active', 0, ['claims' => ['marchgate']], 'corrin'), $empty), false);
check('a dynasty with nothing stored still holds its homes, so it is not beaten', $rules->beaten(new SideState(2, 'Corrin', 'active', 0, [], 'corrin'), $empty), false);
check('a side without a seat is never beaten', $rules->beaten(new SideState(2, 'Nobody', 'active', 0, ['claims' => []]), $empty), false);

// Orders as they are written: the writer is a side with a seat and its own values
$arvelView = static fn(array $state = [], array $own = [10 => ['type' => 'banner', 'place' => 'wenmere']]): BoardView => new BoardView($terrain, $adjacent, $own, 1, 'arvel', $state);
$view = $arvelView(['claims' => [...$arvel, 'marchgate'], ...$owing(1)]);
$draft = static fn(string $type, array $with = []): OrderDraft => new OrderDraft(10, $type, $with['to'] ?? null, $with['at'] ?? null, $with['from'] ?? null,
    $with['retreat'] ?? [], $with['extra'] ?? []);
check('a raise on an empty home that is still claimed is allowed', $rules->checkOrder($draft('raise', ['to' => 'tarnholt']), $view), null);
check('a raise on a home one of the writer\'s own banners stands on is allowed, since that banner may be leaving', $rules->checkOrder($draft('raise', ['to' => 'wenmere']), $view), null);
check('a raise on a home that is not claimed is refused', $rules->checkOrder($draft('raise', ['to' => 'tarnholt']), $arvelView(['claims' => ['brackdale', 'wenmere'], ...$owing(1)])),
    'raise_home_lost');
check('a raise when nothing is owed is refused, and so is a raise when only disbands are', [$rules->checkOrder($draft('raise', ['to' => 'tarnholt']), $arvelView()),
    $rules->checkOrder($draft('raise', ['to' => 'tarnholt']), $arvelView($owing(0, 2)))], ['raise_nothing_owed', 'raise_nothing_owed']);
check('a raise on a rival\'s home is refused', $rules->checkOrder($draft('raise', ['to' => 'orrick']), $view), 'raise_not_home');
check('a raise on a province that is no home is refused', $rules->checkOrder($draft('raise', ['to' => 'alder_cross']), $view), 'raise_not_home');
check('so is one on a neutral holdfast', $rules->checkOrder($draft('raise', ['to' => 'marchgate']), $view), 'raise_not_home');
check('and one that names nothing', $rules->checkOrder($draft('raise'), $view), 'raise_not_home');
check('a writer with no seat has no home to raise on', $rules->checkOrder($draft('raise', ['to' => 'tarnholt']), new BoardView($terrain, $adjacent, [], 1, null, $owing(1))), 'raise_not_home');
check('a raise with parts it does not use is a bad order', array_map(fn(array $with): ?string => $rules->checkOrder($draft('raise', ['to' => 'tarnholt'] + $with), $view),
    [['at' => 'wenmere'], ['from' => 'wenmere'], ['extra' => ['x' => 1]]]), ['bad_order', 'bad_order', 'bad_order']);
check('a raise and a disband may list places to fall back to, since their banner holds', [
    $rules->checkOrder($draft('raise', ['to' => 'tarnholt', 'retreat' => ['brackdale', 'mirewick']]), $view),
    $rules->checkOrder($draft('disband', ['retreat' => ['brackdale']]), $arvelView($owing(0, 1)))], [null, null]);
$owingDisband = $arvelView($owing(0, 1));
check('a disband when banners are owed is allowed, with no place', [$rules->checkOrder($draft('disband'), $owingDisband), $rules->checkOrder($draft('disband'), $arvelView($owing(1)))],
    [null, 'disband_nothing_owed']);
check('a disband with a place is a bad order', [$rules->checkOrder($draft('disband', ['to' => 'wenmere']), $owingDisband), $rules->checkOrder($draft('disband', ['at' => 'wenmere']), $owingDisband)],
    ['bad_order', 'bad_order']);
check('an order of no known type is a bad order', $rules->checkOrder($draft('conjure'), $view), 'bad_order');
check('the state readers the computer players use', [$rules->claimsOf('arvel', []), $rules->claimsOf('arvel', ['claims' => ['wenmere', 'marchgate']]),
    $rules->owedOf([]), $rules->owedOf($owing(2, 0))], [['brackdale', 'tarnholt', 'wenmere'], ['marchgate', 'wenmere'], ['raise' => 0, 'disband' => 0], ['raise' => 2, 'disband' => 0]]);

// The hints for computer players: every holdfast is worth going for, the two at the middle most
$hints = $rules->computer();
check('computer players value the two holdfasts at the middle most', array_keys(array_filter($hints['values']['places'], static fn(int $v): bool => $v === 10)),
    ['crownfall', 'regents_stand']);
check('every holdfast is valued, homes and neutral alike, and nothing else is', [array_diff(array_keys($hints['values']['places']), [...DynastyRuleset::NEUTRAL, ...$allHomes]),
    array_diff([...DynastyRuleset::NEUTRAL, ...$allHomes], array_keys($hints['values']['places'])), $hints['values']['terrain'] ?? []], [[], [], []]);
check('every holdfast but the middle two is worth 9', array_unique(array_values(array_diff_key($hints['values']['places'], ['crownfall' => 1, 'regents_stand' => 1]))), [9]);
check('they play with Dynasty\'s own strategy and are given no hints for raise or disband', [$hints['strategy'],
    array_intersect(array_keys($hints['orders'] ?? []), ['raise', 'disband'])], ['DynastyStrategy', []]);
$seen['write'] = ['raise_not_home', 'raise_nothing_owed', 'raise_home_lost', 'disband_nothing_owed'];
check('there is no wording left for a refusal the writer can no longer meet', isset($lang['error.raise_home_taken']), false);

// settle() hands the engine a whole SettleResult: values for the sides that changed, the banners to create and the banners to remove
$result = $rules->settle(new TurnOutcome(1, 5, orders: [$order(10, 1, 'raise', 'tarnholt'), $order(11, 1, 'raise', 'brackdale')]), $boardOf($two), new TurnRandom(1, 5), $raising);
check('settle() answers with a SettleResult', $result instanceof SettleResult, true);
check('it creates the raised banners', $result->create, [['side' => 1, 'type' => 'banner', 'place' => 'tarnholt'], ['side' => 1, 'type' => 'banner', 'place' => 'brackdale']]);
check('it names the sides whose values changed, and only those', array_keys($result->states), [1, 2, 3, 4, 5]);
check('a side whose values stay as they were is left out', array_keys($rules->settle(new TurnOutcome(1, 2), $boardOf([]),
    new TurnRandom(1, 2), array_map(static fn(SideState $s): SideState => new SideState($s->sideId, $s->name, $s->status, $s->units,
        ['claims' => $rules->claims($s), 'owed' => ['raise' => 0, 'disband' => 0]], $s->seat), $raising))->states), []);
check('the values it asks to store are maps, as the engine requires', array_values(array_unique(array_map(static fn(array $s): bool => !array_is_list($s), $result->states))), [true]);

// A forced disband and a raise cannot collide: the raise may take the home the disband just emptied, and never one that is still held
$both = $sidesOf([1 => ['claims' => $arvel, ...$owing(1, 1)]]);
$stand = [10 => [1, 'tarnholt'], 11 => [1, 'wenmere']];
$r = $holdings($both, $turn(9), $boardOf($stand), [$order(11, 1, 'raise', 'tarnholt')]);
check('a raise onto the home that a forced disband just emptied is allowed (tarnholt comes first by place key)', [$r['remove'], $r['create']],
    [[10], [['side' => 1, 'type' => 'banner', 'place' => 'tarnholt']]]);
$r = $holdings($both, $turn(9), $boardOf([10 => [1, 'wenmere'], 11 => [1, 'tarnholt']]), [$order(10, 1, 'raise', 'wenmere')]);
check('a raise onto a home whose banner stays is refused', [$r['remove'], $r['create'], $r['notes'][1][1]['params']['reason'] ?? null], [[11], [], 'raise_home_taken']);
$r = $holdings($sidesOf([1 => ['claims' => $arvel, ...$owing(0, 2)]]), $turn(9), $boardOf($many), [$order(12, 1, 'disband'), $order(12, 1, 'disband')]);
check('a banner is never removed twice', $r['remove'], array_values(array_unique($r['remove'])));
check('and the second order for it adds nothing', $r['remove'], [10, 12]);
$r = $holdings($over, $turn(9), $boardOf($many), [$order(99, 1, 'disband')]);
check('a disband from a banner that is gone lapses, and what is owed is removed anyway', $r['remove'], [10, 11]);
// The wording holds up against everything the checks above produced
$events = [];
foreach ($seen['news'] as $n) {
    $events["news.{$n['event']}"] = $fills("news.{$n['event']}", $n['params']);
}
foreach ($seen['note'] as $n) {
    $events["report.note.{$n['key']}"] = $fills("report.note.{$n['key']}", $n['params']);
}
foreach ($seen['reason'] as $reason) {
    $events["reason.$reason"] = isset($lang["reason.$reason"]);
}
ksort($events);
check('every news item, note and reason the checks produced has a line, and the line\'s words are all given', array_keys(array_filter($events, static fn(bool $ok): bool => !$ok)), []);
check('the news, notes and reasons the checks reached', array_keys($events), [
    'news.holdfast_claimed', 'news.holdfast_taken', 'reason.disband_nothing_owed', 'reason.not_your_banner', 'reason.raise_home_lost',
    'reason.raise_home_taken', 'reason.raise_not_home', 'reason.raise_nothing_owed', 'report.note.banner_disbanded', 'report.note.banner_raised',
    'report.note.banner_removed', 'report.note.disband_refused', 'report.note.raise_refused', 'report.note.reckoning_disband', 'report.note.reckoning_raise']);
check('every refusal the writer can meet has its line', array_values(array_filter($seen['write'], static fn(string $k): bool => !isset($lang["error.$k"]))), []);

// ------------------------------------------------------------------------------------------ a turn played for real, on a database

foreach (['TestCase', 'DbTestCase'] as $helper) {
    if (!is_file("$engine/tests/php/$helper.php")) {
        echo "skipped the database checks: this engine has no tests/php/$helper.php to build a test database with\n";
        finish();
    }
    require_once "$engine/tests/php/$helper.php";
}
$server = DbTestCase::serverSettings();
$name = $server === null ? ['skip' => 'database checks need RF_TEST_DB_USER (and RF_TEST_DB_HOST, RF_TEST_DB_PORT, RF_TEST_DB_PASS)']
    : DbTestCase::createDatabase();
if (is_array($name)) {
    echo 'skipped the database checks: ' . $name['skip'] . "\n";
    if (getenv('RF_TEST_DB_REQUIRED') !== false) {
        check('a test database is available (RF_TEST_DB_REQUIRED is set)', false, true);
    }
    finish();
}
register_shutdown_function(static fn() => DbTestCase::dropDatabase($name));

putenv('REALMFORGE_LOCAL_CONFIG=' . sys_get_temp_dir() . '/realmforge_test_no_local_config.php');
putenv('REALMFORGE_SETUP_KEEP=1');
$server_config = Config::load();
$server_config['database'] = $server + ['database' => $name, 'configured' => true];
$server_config['game']['ruleset'] = 'orderstest';   // the family's tables come with any Orders ruleset
$db = new Database($server_config);
check('test database built', (new Migrator($db, 'orderstest'))->migrate()['success'], true);

$clock = new Clock(1_798_156_800 + 8 * 3600);   // 08:00 UTC: the first turn is due at 20:00
$game = new Game($db, $rules, $server_config, $clock);
$roundId = $game->rounds->start('Round 1', 10);
$joined = [];
foreach (['arvel', 'corrin'] as $i => $seat) {
    $db->execute('INSERT INTO users (username, email, password_hash, created_at) VALUES (:n, :e, :p, 0)', ['n' => "player$i", 'e' => "player$i@example.test", 'p' => 'x']);
    $user = $db->lastInsertId();
    $made = $game->joiner->join($roundId, $user, $seat, null);
    $joined[$seat] = ['side' => $made['side_id'], 'units' => $made['units'], 'user' => $user];
}
[$av, $co] = [$joined['arvel'], $joined['corrin']];
check('each dynasty joins with a banner on each of its three homes', [count($av['units']), count($co['units'])], [3, 3]);
$placeOf = static function (int $unit) use ($db, $roundId): ?string {
    $at = $db->fetchValue("SELECT place_key FROM map_occupants WHERE round_id = :r AND kind = 'unit' AND ref_id = :u", ['r' => $roundId, 'u' => $unit]);
    return $at === null ? null : (string)$at;
};
$stateOf = static fn(int $side): array => (array)json_decode((string)$db->fetchValue('SELECT state FROM ord_sides WHERE side_id = :s', ['s' => $side]), true);
$settle = static function () use ($game, $clock, $roundId): int {
    $clock->set($game->turns->open($roundId)['deadline']);
    return $game->turns->run();
};
$write = static fn(int $side, OrderDraft ...$drafts): array => $game->book->set($roundId, $side, array_values($drafts));
$refusal = static function (callable $do): string {
    try {
        $do();
    } catch (GameError $e) {
        return $e->key;
    }
    return 'accepted';
};

// Corrin has banners on kestrelholt, vellmoor and orrick; Arvel on tarnholt, wenmere and brackdale. Four turns of walking:
// Arvel's brackdale banner leaves by mirewick for alder_cross, and Corrin's vellmoor banner goes by larkenwood and marchgate
// to mirewick and then takes brackdale on turn 4.
[$arvelBrackdale, $corrinVellmoor] = [$av['units'][2], $co['units'][1]];
$walk = [[$arvelBrackdale, 'mirewick', $corrinVellmoor, 'larkenwood'], [$arvelBrackdale, 'alder_cross', $corrinVellmoor, 'marchgate'],
    [null, null, $corrinVellmoor, 'mirewick'], [null, null, $corrinVellmoor, 'brackdale']];
foreach ($walk as $turnNo => [$aUnit, $aTo, $cUnit, $cTo]) {
    if ($aUnit !== null) {
        $write($av['side'], new OrderDraft($aUnit, 'move', to: $aTo));
    }
    $write($co['side'], new OrderDraft($cUnit, 'move', to: $cTo));
    check('turn ' . ($turnNo + 1) . ' is settled', $settle(), 1);
}
check('the banners ended where they were sent', [$placeOf($arvelBrackdale), $placeOf($corrinVellmoor)], ['alder_cross', 'brackdale']);
check('Arvel lost a home and Corrin holds five holdfasts after the reckoning on turn 4', [$stateOf($av['side'])['claims'], $stateOf($co['side'])['claims']],
    [['tarnholt', 'wenmere'], ['brackdale', 'kestrelholt', 'marchgate', 'orrick', 'vellmoor']]);
check('Arvel owes one banner to disband, Corrin two to raise', [$stateOf($av['side'])['owed'], $stateOf($co['side'])['owed']],
    [['raise' => 0, 'disband' => 1], ['raise' => 2, 'disband' => 0]]);
check('the scores follow the claims', [(int)$db->fetchValue('SELECT score FROM ord_sides WHERE side_id = :s', ['s' => $av['side']]),
    (int)$db->fetchValue('SELECT score FROM ord_sides WHERE side_id = :s', ['s' => $co['side']])], [2, 5]);

// Turn 5: what the writer can see is checked when the order is written
check('Arvel owes nothing to raise, so it is refused', $refusal(fn() => $write($av['side'], new OrderDraft($av['units'][0], 'raise', to: 'tarnholt'))), 'raise_nothing_owed');
check('Corrin may write a raise on a home its own banner stands on, which settle() judges after the banners move',
    $refusal(fn() => $write($co['side'], new OrderDraft($co['units'][0], 'raise', to: 'kestrelholt'))), 'accepted');
check('nor on a home of Arvel', $refusal(fn() => $write($co['side'], new OrderDraft($co['units'][0], 'raise', to: 'tarnholt'))), 'raise_not_home');
check('nor with a disband, since it owes none', $refusal(fn() => $write($co['side'], new OrderDraft($co['units'][0], 'disband'))), 'disband_nothing_owed');
// What a computer player would write in turn 5. Dynasty's strategy plays as the engine's does on the same dice, and turns holds into
// what the reckoning left owed: Corrin's one empty claimed home (vellmoor) gets a raise, and Arvel disbands one banner, the one off
// its claims (alder_cross). Each keeps the fall-back list the engine gave its banner.
require_once "$dir/dynasty/src/DynastyStrategy.php";
$host = new OrdersHost($game, new Lang('dynasty', 'en', $dir), $game->random());
check('the game hands its computer players to Dynasty\'s strategy', $host->computerStrategy('builder', 'normal') instanceof DynastyStrategy, true);
$dice = static fn(int $seed): Random => new class ($seed) implements Random {
    public function __construct(private int $state) {}
    public function between(float $min, float $max): float
    {
        $this->state = ($this->state * 1103515245 + 12345) % 2147483648;
        return $min + ($max - $min) * $this->state / 2147483648;
    }
};
$think = static function (ComputerStrategy $strategy, array $who, string $personality, int $seed) use ($host, $dice): array {
    $c = new ComputerContext($who['user'], $personality, 'normal', $host->computerView($who['user']), ['set_order', 'clear_order', 'set_side_order',
        'clear_side_order'], 0, 0, 0, [], $dice($seed), static fn(): array => [], $host->computerExtra($who['user']));
    return array_map(static fn(ComputerMove $m): array => $m->params, $strategy->decide($c));
};
$dynasty = new DynastyStrategy($rules);
$engineOwn = new OrdersStrategy($rules);
$changed = [];
foreach (['builder', 'raider', 'trader', 'turtle'] as $i => $personality) {
    foreach (['arvel' => $av, 'corrin' => $co] as $seat => $who) {
        [$plain, $ours] = [$think($engineOwn, $who, $personality, 7 + $i), $think($dynasty, $who, $personality, 7 + $i)];
        $holds = count(array_filter($plain, static fn(array $p): bool => $p['type'] === 'hold'));
        $diff = [];
        foreach ($ours as $k => $p) {
            if ($p !== $plain[$k]) {
                $diff[] = [$plain[$k]['type'], $p['type'], $p['to'] ?? null, $p['unit'] === $plain[$k]['unit'], ($p['retreat'] ?? []) === ($plain[$k]['retreat'] ?? [])];
            }
        }
        $want = $holds === 0 ? [] : [$seat === 'arvel' ? ['hold', 'disband', null, true, true] : ['hold', 'raise', 'vellmoor', true, true]];
        $changed["$personality $seat"] = [count($ours) === count($plain), $diff === $want];
    }
}
check('for every personality, only a hold changes: Arvel disbands one banner and Corrin raises one on vellmoor', $changed,
    array_fill_keys(array_keys($changed), [true, true]));
$arvelPicks = array_values(array_filter($think($dynasty, $av, 'turtle', 3), static fn(array $p): bool => $p['type'] === 'disband'));
check('Arvel disbands the banner off its claims', $arvelPicks === [] ? null : $placeOf($arvelPicks[0]['unit']), 'alder_cross');
check('Corrin raises on vellmoor, which its banner left', $refusal(fn() => $write($co['side'], new OrderDraft($co['units'][0], 'raise', to: 'vellmoor'))), 'accepted');
// Arvel writes nothing, so the banner that comes first by place key (alder_cross) is the one that goes
check('turn 5 is settled', $settle(), 1);
check('Arvel\'s banner on alder_cross was removed for it, and Corrin has a new banner on vellmoor', [$placeOf($arvelBrackdale),
    (int)$db->fetchValue("SELECT COUNT(*) FROM ord_units WHERE side_id = :s AND status = 'active'", ['s' => $av['side']]),
    (int)$db->fetchValue("SELECT COUNT(*) FROM ord_units WHERE side_id = :s AND status = 'active'", ['s' => $co['side']]),
    $db->fetchValue("SELECT o.place_key FROM ord_units u JOIN map_occupants o ON o.round_id = u.round_id AND o.kind = 'unit' AND o.ref_id = u.unit_id
        WHERE u.side_id = :s AND u.created_turn = 6", ['s' => $co['side']])], [null, 2, 4, 'vellmoor']);
check('what was owed is cleared', [$stateOf($av['side'])['owed'], $stateOf($co['side'])['owed']], [['raise' => 0, 'disband' => 0], ['raise' => 0, 'disband' => 0]]);
check('the new banner can be ordered at once', $refusal(fn() => $write($co['side'], new OrderDraft((int)$db->fetchValue(
    'SELECT unit_id FROM ord_units WHERE side_id = :s AND created_turn = 6', ['s' => $co['side']]), 'move', to: 'larkenwood'))), 'accepted');
$news = array_column($db->fetchAll('SELECT event FROM news WHERE round_id = :r ORDER BY news_id', ['r' => $roundId]), 'event');
check('the claims were announced as news', [array_count_values($news)['holdfast_claimed'] ?? 0, array_count_values($news)['holdfast_taken'] ?? 0], [1, 1]);
$report = $game->reports->one($roundId, $co['side'], 5) ?? [];
check('Corrin\'s report for turn 5 says a banner was raised', array_map(static fn(array $n): string => $n['key'], (array)($report['notes'] ?? [])), ['banner_raised']);
$report = $game->reports->one($roundId, $av['side'], 5) ?? [];
check('and Arvel\'s that a banner was removed', array_map(static fn(array $n): string => $n['key'], (array)($report['notes'] ?? [])), ['banner_removed']);

finish();
