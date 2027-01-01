<?php

declare(strict_types=1);

/**
 * What the group-attack and nation checks of the empire rulesets share (RealmForge 0.6, docs/RULESETS.md#group-attacks and
 * #nations): the engine's service over a ruleset with nothing behind it, the split of a win's spoils the engine makes by hand,
 * the manifest's engine range, bad sections refused, and the computer players joining a group and voting. A check file requires
 * this after check.php and computer.php.
 */

/** Whether the engine has group attacks and nations (0.6 and later). */
function groupEngine(): bool
{
    return class_exists(\RealmForge\Engine\GroupAttackService::class) && method_exists(\RealmForge\Rulesets\RulesetInterface::class, 'groupAttacks');
}

/**
 * The engine's group service for a ruleset, with no database or players behind it: it answers what reads the ruleset alone (the
 * attack types that may be grouped, the strength of some units).
 */
function groupService(object $ruleset): \RealmForge\Engine\GroupAttackService
{
    $class = new \ReflectionClass(\RealmForge\Engine\GroupAttackService::class);
    $service = $class->newInstanceWithoutConstructor();
    $class->getProperty('ruleset')->setValue($service, $ruleset);
    return $service;
}

/**
 * What each member of a group wins from a battle the pool won: its part of every gain is the gain times its committed strength's
 * share of the pool's times the ruleset's `share`, rounded down (the rule in docs/RULESETS.md#group-attacks).
 *
 * @param array<string,int> $gains what the battle's outcome gave the opener's state
 * @param array<string,float> $strengths each member's committed strength, by name
 * @return array<string,array<string,int>> member => gain => part
 */
function groupSplit(array $gains, array $strengths, float $share): array
{
    $total = array_sum($strengths);
    $out = [];
    foreach ($strengths as $member => $strength) {
        foreach ($gains as $key => $n) {
            $out[$member][$key] = (int)floor($n * ($strength / $total) * $share);
        }
    }
    return $out;
}

/**
 * The checks every group-attack ruleset shares, for one ruleset: its settings as the engine reads them, the attack types that may
 * be grouped, the manifest's engine range (it takes 0.6.0-dev and everything up to a later 0.9, never 0.5 or 0.10), and the settings a ruleset may not
 * have being refused (a window of no minutes, a share past 1, one member, a type that cannot be grouped, a setting the engine does
 * not know, and a group of nations with no nations).
 *
 * @param array<string,mixed> $settings the `combat.group` section as the engine reads it (groupAttacks())
 * @param list<string> $types the attack types that may be grouped
 * @param ?string $ungroupable an attack type of the game that cannot be grouped (one that targets no empire or needs no battle), if any
 * @param \Closure(array):list<string> $refused the problems a config is refused with, or ['accepted as ...']
 */
function groupSettingChecks(string $key, object $ruleset, string $dir, array $settings, array $types, ?string $ungroupable, \Closure $refused): void
{
    check("group attacks: $key's settings", $ruleset->groupAttacks(), $settings);
    check("group attacks: $key's groupable types", groupService($ruleset)->types(), $types);
    $manifest = json_decode((string)file_get_contents("$dir/$key/ruleset.json"), true);
    // the range check lives in Core\EngineRange from engine 0.7 (#327), and in Rulesets before it
    $fits = class_exists(\RealmForge\Core\EngineRange::class)
        ? static fn(string $version): bool => \RealmForge\Core\EngineRange::fits($manifest['engine'], $version)
        : static fn(string $version): bool => \RealmForge\Core\Rulesets::engineFits($manifest['engine'], $version);
    check("engine range: $key takes 0.6.0-dev, 0.7, 0.8 and a later 0.9, not 0.5 or 0.10",
        [$fits('0.6.0-dev'), $fits('0.7.4'), $fits('0.8.0'), $fits('0.9.3'), $fits('0.5.9'), $fits('0.10.0')], [true, true, true, true, false, false]);

    $bad = static function (array $group) use ($key, $dir, $refused): array {
        $c = \RealmForge\Core\Rulesets::load($key, $dir);
        $c['combat']['group'] = $group + $c['combat']['group'];
        return $refused($c);
    };
    check("group attacks: $key refuses a window of no minutes", $bad(['window_minutes' => 0]), ['combat.group.window_minutes must be a whole number from 1 up']);
    check("group attacks: $key refuses a share past 1", count($bad(['share' => 1.5])), 1);
    check("group attacks: $key refuses a group of one", count($bad(['min_members' => 1])), 1);
    check("group attacks: $key refuses a largest group below its smallest", count($bad(['min_members' => 4, 'max_members' => 3])), 1);
    check("group attacks: $key refuses a setting the engine does not know", count($bad(['strength' => 2])), 1);
    check("group attacks: $key refuses a type it has not got, and one that cannot be grouped", count($bad(['types' => array_filter(['ambush', $ungroupable])])), $ungroupable === null ? 1 : 2);
    $c = \RealmForge\Core\Rulesets::load($key, $dir);
    $c['diplomacy']['alliances'] = false;
    check("group attacks: $key refuses groups with no alliances", count($refused($c)), 1);
    $c = \RealmForge\Core\Rulesets::load($key, $dir);
    $c['combat']['group']['nations'] = true;
    $c['diplomacy']['nations'] = ['enabled' => false];
    check("group attacks: $key refuses an alliance as a target with no nations", $refused($c), ['combat.group.nations needs diplomacy.nations to be enabled']);
}

/**
 * Computer players in a game with group attacks: with units to spare and an ally's group open on a rival it is at war with, a raider
 * joins it, with the troops the group's type sends; it joins none against a rival it has no war with. $units are the player's own.
 *
 * @param \RealmForge\Core\ComputerStrategy $strategy the strategy the game's computer players play with
 * @param array<string,int> $units the player's troops
 * @param string $type the group's attack type
 * @param int $turns the turns the player has, enough to pay the group's cost
 * @param int $cost the turns joining costs
 */
function groupComputerChecks(string $key, object $ruleset, \RealmForge\Core\ComputerStrategy $strategy, array $units, string $type, int $turns, int $cost): void
{
    if (!computerEngine($ruleset)) {
        return;
    }
    $view = static fn (array $more = []): array => $more + ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => $turns,
        'resources' => ['silver' => 5000000, 'gold' => 5000000, 'food' => 100000, 'grain' => 100000], 'meters' => [], 'units' => $units, 'population' => 10000,
        'score' => 5000, 'protected_turns' => 0], 'modifiers' => ['totals' => []], 'group_attacks' => ['types' => [$type],
        'settings' => ['min_members' => 2, 'turns' => null, 'share' => 0.8, 'launch_early' => true], 'mine' => null, 'mates' => 2, 'open' => [
            ['group_id' => 7, 'opener_id' => 9, 'opener' => 'Ally', 'type' => $type, 'target' => ['kind' => 'empire', 'id' => 3002, 'name' => 'Rival3002'],
                'launch_at' => 1_800_000_900, 'seconds_left' => 900, 'members' => [], 'pooled' => [], 'strength' => 10.0, 'joined' => false, 'mine' => false,
                'can_join' => true, 'blocked' => null, 'can_launch' => false, 'can_cancel' => false, 'cost' => $cost]]]];
    $wire = ['turns' => ['action', 'times'], 'attack' => [], 'declare_war' => [], 'join_group_attack' => [], 'open_group_attack' => [], 'launch_group_attack' => []];
    $opts = ['wire' => $wire, 'personalities' => ['raider'], 'difficulties' => ['normal', 'hard']];
    $joins = computerMoves(computerSweep($strategy, $view(['wars' => computerWars([3002])]), computerRivals([100, 100], land: 100, ids: [3002, 3003], war: [3002]), $opts), 'join_group_attack');
    // what the type sends: 70% of each troop that fights in it and attacks (the engine keeps some at home)
    $attackers = $ruleset->attackTypes()[$type]['attackers'] ?? 'all';
    $sent = [];
    foreach ($units as $unit => $n) {
        if (($attackers === 'all' || in_array($unit, (array)$attackers, true)) && ($ruleset->units()[$unit]['attack'] ?? 0) > 0) {
            $sent[$unit] = max(1, (int)floor($n * 0.7));
        }
    }
    $got = $joins[0][1]['units'] ?? null;
    if (is_array($got)) {
        ksort($got);
    }
    ksort($sent);
    check("computer players: $key's raider joins an ally's group attack on a rival at war, with most of the troops the type sends",
        [count($joins) > 0, array_unique(array_column(array_column($joins, 1), 'group')), $got], [true, [7], $sent]);
    $joins = computerMoves(computerSweep($strategy, $view(), computerRivals([100, 100], land: 100, ids: [3002, 3003]), $opts), 'join_group_attack');
    check("computer players: $key's raider joins no group attack on a rival it has no war with", $joins, []);
}

/**
 * Computer players in a game with nations: in an open election of its alliance a builder votes for the leader who stands and a
 * raider for the strongest candidate, whatever it does about standing; nobody votes twice. $title is the word for the leader the
 * state shows, the one the ruleset's wording gives.
 */
function nationComputerChecks(string $key, object $ruleset, string $title): void
{
    if (!computerEngine($ruleset)) {
        return;
    }
    $strategy = new \RealmForge\Engine\Computer\EmpireStrategy($ruleset);
    $view = static fn (?int $myVote): array => ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 10,
        'resources' => [], 'meters' => [], 'units' => [], 'population' => 100, 'score' => 100, 'protected_turns' => 0], 'modifiers' => ['totals' => []],
        'alliance' => ['alliance_id' => 9, 'round_id' => 1, 'name' => 'Mine', 'tag' => 'MN', 'leader_id' => 77],
        'members' => [['empire_id' => 77, 'name' => 'Old', 'score' => 50, 'joined_at' => 1], ['empire_id' => 5, 'name' => 'Strong', 'score' => 300, 'joined_at' => 2],
            ['empire_id' => 1, 'name' => 'Mine', 'score' => 100, 'joined_at' => 3]],
        'nation' => ['enabled' => true, 'voting' => true, 'title' => $title, 'leader_id' => 77, 'leader_since' => 1, 'term_ends' => null, 'motions' => null,
            'election' => ['election_id' => 4, 'kind' => 'term', 'opened_at' => 1, 'closes_at' => 99, 'voted' => 0, 'members' => 3, 'my_vote' => $myVote, 'standing' => false,
                'candidates' => [['empire_id' => 77, 'name' => 'Old', 'votes' => 0], ['empire_id' => 5, 'name' => 'Strong', 'votes' => 0]]]]];
    $wire = ['turns' => ['action', 'times'], 'vote_leader' => [], 'stand_for_leader' => []];
    $votes = static fn (string $who, ?int $myVote): array => array_values(array_unique(array_map(static fn (array $m): mixed => $m[1]['empire'],
        computerMoves(computerSweep($strategy, $view($myVote), computerRivals([100]), ['wire' => $wire, 'personalities' => [$who], 'difficulties' => ['normal']]),
            'vote_leader')), SORT_REGULAR));
    $raider = $votes('raider', null);
    check("computer players: in $key's election a builder or turtle backs the leader, a raider the strongest or itself", [$votes('builder', null),
        $votes('turtle', null), $raider !== [] && array_diff($raider, [5, 1]) === []], [[77], [77], true]);
    check("computer players: in $key's election nobody votes twice", [$votes('builder', 5), $votes('raider', 5)], [[], []]);
}
