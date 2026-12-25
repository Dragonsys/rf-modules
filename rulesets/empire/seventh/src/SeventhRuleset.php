<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Seventh;

use RealmForge\Core\GameError;
use RealmForge\Core\Random;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\ActionResult;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\World;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;

/**
 * Seventh Day: young gods competing for followers. The config ruleset plus the gods' own rules, every number in the
 * `seventh` config section (checked in the constructor).
 *
 * A god's state is the `extra` field: `uid` (a number the god is known by, given the first time another god's action
 * needs it, since an action sees only the states, never an empire's id), `tier` (the miracles devised, 0 to 25), `peak`
 * (the most followers it has had), `enemies` (the uids it declared enemies), `ally` (the uid it declared its ally, or 0),
 * `worked` (uid => the day it last worked with that ally), `shield` (uid => until when that god's miracles cannot touch
 * it), `fall` (how it left play: `slain`, `hell` or `ended`) and `final` (the days of the final battle fought). Followers
 * (the score), energy and respect are resources.
 *
 * - Resting adds a roll of `rest.growth` of the followers and `rest.flat`, and `energy.rest` energy up to `energy.max`.
 * - Devising learns the next miracle when the followers reach `devise.price` x n x n; a god under `devise.forget_below` of
 *   its peak forgets its top miracle instead.
 * - A miracle needs an enemy (declared by the caster) and costs energy; the target loses its power in followers and the
 *   caster gains a share. A target brought to nothing is struck down (out of play, may start again).
 * - An ally is declared by both gods; two allies work together once a day. Respect shown to a stronger god earns followers
 *   and a day's safety from its miracles.
 * - Banishing a god with under `banish.below` followers brings it to nothing, or the one who tried goes to Hell (out of
 *   play, may start again with more followers). A god with nothing left may be ended for good, or the one who tried goes to Hell.
 * - When two gods are left a final battle runs for `final.days` days (fewRemain() tells daily() it is time) and ends the
 *   round; one god left wins at once. A round with an end date does not wait for that: from `round.end.days_left` days
 *   before it, the engine asks every day however many gods are in play, and with three or more the battle starts at once
 *   between the two strongest. The others stay in play and may go on as they like, except that they cannot work a miracle
 *   on, banish or end a god in the battle, and a god in the battle cannot do so to them.
 */
class SeventhRuleset extends ConfigRuleset
{
    private const ONE_DAY = 86400;

    /** @var list<int> the two gods fewRemain() chose for the final battle, which daily() then fights: see fewRemain() */
    private array $pair = [];

    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = self::check($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    // ------------------------------------------------------------------ the god's state

    public function newEmpire(array $choices): EmpireState
    {
        $state = parent::newEmpire($choices);
        return $state->with(['extra' => [
            'uid' => 0,
            'tier' => 0,
            'peak' => $state->resource('followers'),
            'enemies' => [],
            'ally' => 0,
            'worked' => [],
            'shield' => [],
            'fall' => '',
            'final' => 0,
        ] + $state->extra]);
    }

    /**
     * The god's own state, with every field filled in.
     * @return array{uid:int, tier:int, peak:int, enemies:list<int>, ally:int, worked:array<int,int>, shield:array<int,int>, fall:string, final:int}
     */
    public function god(EmpireState $state): array
    {
        $e = $state->extra;
        return [
            'uid' => (int)($e['uid'] ?? 0),
            'tier' => max(0, min(count($this->miracles()), (int)($e['tier'] ?? 0))),
            'peak' => (int)($e['peak'] ?? $state->resource('followers')),
            'enemies' => array_values(array_map('intval', is_array($e['enemies'] ?? null) ? $e['enemies'] : [])),
            'ally' => (int)($e['ally'] ?? 0),
            'worked' => self::intMap($e['worked'] ?? null),
            'shield' => self::intMap($e['shield'] ?? null),
            'fall' => (string)($e['fall'] ?? ''),
            'final' => (int)($e['final'] ?? 0),
        ];
    }

    /** @return array<int,int> */
    private static function intMap(mixed $v): array
    {
        $out = [];
        foreach (is_array($v) ? $v : [] as $k => $n) {
            $out[(int)$k] = (int)$n;
        }
        return $out;
    }

    /** @param array<string,mixed> $g the god's state, as god() gives it */
    private function put(EmpireState $state, array $g): EmpireState
    {
        return $state->with(['extra' => $g + $state->extra]);
    }

    /** @param array<string,int> $changes resource => the new amount */
    private function withResources(EmpireState $state, array $changes): EmpireState
    {
        return $state->with(['resources' => $changes + $state->resources]);
    }

    private function followers(EmpireState $state): int
    {
        return $state->resource('followers');
    }

    /**
     * The `seventh` config section: every number of the gods' own rules.
     * @return array<string,mixed>
     */
    public function seventh(): array
    {
        return $this->config['seventh'];
    }

    /** @return list<string> the miracles' keys, tier 1 to the last */
    public function miracles(): array
    {
        return array_values($this->config['seventh']['miracles']);
    }

    // ------------------------------------------------------------------ numbers

    /** What working a miracle of this tier costs in energy. */
    public function miracleCost(int $tier): int
    {
        $m = $this->config['seventh']['miracle'];
        return (int)$m['energy_base'] + (int)$m['energy_per_tier'] * $tier;
    }

    /** The followers a god needs to devise the miracle of this tier. */
    public function devisePrice(int $tier): int
    {
        return (int)round($this->config['seventh']['devise']['price'] * $tier * $tier);
    }

    /** The share of the followers a miracle takes that its caster gains: higher at higher tiers. */
    public function convertShare(int $tier): float
    {
        $c = $this->config['seventh']['miracle']['convert'];
        return min(1.0, (float)$c['base'] + (float)$c['per_tier'] * $tier);
    }

    /** A god's strength, which banishing and the final battle weigh: followers, respect and the best miracle. */
    public function strength(EmpireState $state): float
    {
        $s = $this->config['seventh']['strength'];
        return $this->followers($state) * (1 + (float)$s['respect'] * $state->resource('respect')
            + (float)$s['miracle'] * $this->god($state)['tier']);
    }

    /** The chance a god's banishing of another works: its strength against the other's, within the `banish.chance` bounds. */
    public function banishChance(EmpireState $self, EmpireState $target): float
    {
        [$low, $high] = $this->config['seventh']['banish']['chance'];
        $mine = $this->strength($self);
        $theirs = $this->strength($target);
        $chance = $mine + $theirs > 0 ? $mine / ($mine + $theirs) : (float)$low;
        return max((float)$low, min((float)$high, $chance));
    }

    /** The most energy a god holds. */
    public function energyMax(): int
    {
        return (int)$this->config['seventh']['energy']['max'];
    }

    // ------------------------------------------------------------------ the engine's views of a god

    /** The score is the followers (the `score` section), which the ranking shows beside respect and the best miracle. The day of the final battle a god is on (0 when it is
     * not in one) is a column too, which is how the computer gods tell who is fighting it. */
    public function rankingColumns(EmpireState $state): array
    {
        $g = $this->god($state);
        return ['respect' => $state->resource('respect'), 'miracles' => $g['tier'], 'final' => $g['final']];
    }

    /**
     * A god's number in the target list (RealmForge 0.7 from b9cba25 asks; an older engine never does), as `god`, 0 for a
     * god no other god has acted on yet. A computer god keeps its enemies and its ally by these numbers, so with them it
     * knows which rival is which. The number says nothing of the god's state: it is only the name the game keeps it by.
     * @return array<string,int>
     */
    public function targetFields(EmpireState $s): array
    {
        return ['god' => $this->god($s)['uid']];
    }

    /** A god that fought the final battle is marked "Finalist" in the round's results and the Hall of Fame (RealmForge
     * 0.7 from 48d32c7 asks; an older engine never does). A battle called off sets `final` back to 0, so only the two that
     * fought to the end are marked. */
    public function resultNote(EmpireState $state): ?string
    {
        return $this->god($state)['final'] > 0 ? 'note.finalist' : null;
    }

    /** A late joiner (a god founded after `round.join.late.after_day`) starts with the `late` followers. */
    public function lateStart(EmpireState $state, int $day): EmpireState
    {
        $after = $this->roundRules()['join']['late']['after_day'];
        if ($after < 1 || $day <= $after) {
            return $state;
        }
        $followers = min($this->followers($state), (int)$this->config['seventh']['late']['followers']);
        return $this->put($this->withResources($state, ['followers' => $followers]), ['peak' => $followers] + $this->god($state));
    }

    /**
     * A god that starts again keeps its energy, miracles, enemies and ally. It has `restart.followers` and respect after
     * a miracle struck it down, and `restart.hell` after Hell; one that was ended for good may not start again.
     */
    public function restartState(EmpireState $old, array $choices, int $restarts): EmpireState
    {
        $g = $this->god($old);
        if ($g['fall'] === 'ended') {
            throw new \InvalidArgumentException('A god that was ended cannot start again');
        }
        $r = $this->config['seventh']['restart'];
        $followers = $g['fall'] === 'hell' ? (int)$r['hell'] : (int)$r['followers'];
        $new = $this->newEmpire($choices);
        return $this->put(
            $this->withResources($new, ['followers' => $followers, 'respect' => (int)$r['respect'], 'energy' => min($this->energyMax(), $old->resource('energy'))]),
            ['uid' => $g['uid'], 'tier' => $g['tier'], 'peak' => $followers, 'enemies' => $g['enemies'], 'ally' => $g['ally']] + $this->god($new)
        );
    }

    /**
     * A god that was ended for good is refused a restart before the engine weighs the `defeat.restart` settings (engine 0.7
     * asks; older engines never call this and rely on restartState() refusing). Every other fall may start again.
     */
    public function mayRestart(EmpireState $old): bool
    {
        return $this->god($old)['fall'] !== 'ended';
    }

    // ------------------------------------------------------------------ dice

    private static function chance(Random $random, float $p): bool
    {
        return $random->between(0.0, 1.0) < $p;
    }

    /** The god with a uid: the one it has, or a new one rolled (a number from 1 up). @return array{0:EmpireState, 1:int} */
    private function known(EmpireState $state, Random $random): array
    {
        $g = $this->god($state);
        if ($g['uid'] > 0) {
            return [$state, $g['uid']];
        }
        $g['uid'] = max(1, (int)floor($random->between(1.0, 2147483647.0)));
        return [$this->put($state, $g), $g['uid']];
    }

    // ------------------------------------------------------------------ the actions

    public function perform(string $key, EmpireState $self, ?EmpireState $target, array $params, ActionContext $context): ActionResult
    {
        $at = static fn (?EmpireState $t): EmpireState => $t ?? throw new \LogicException('This action needs a target');
        if (in_array($key, ['miracle', 'banish', 'end'], true) && $target !== null
            && self::finalBars($this->god($self)['final'], $this->god($target)['final'])) {
            throw new GameError('final_on');
        }
        $out = match ($key) {
            'rest' => $this->rest($self, $context->random),
            'devise' => $this->devise($self),
            'miracle' => $this->miracle($self, $at($target), (string)($params['item'] ?? ''), $context),
            'enemy' => $this->declareEnemy($self, $at($target), $context->random),
            'ally' => $this->declareAlly($self, $at($target), $context->random),
            'work' => $this->workWithAlly($self, $at($target), intdiv($context->now, self::ONE_DAY)),
            'respect' => $this->showRespect($self, $at($target), $context),
            'banish' => $this->banish($self, $at($target), $context->random),
            'end' => $this->endGod($self, $at($target), $context->random),
            default => parent::perform($key, $self, $target, $params, $context),
        };
        $out->self = $this->peaked($out->self);
        if ($out->target !== null) {
            $out->target = $this->peaked($out->target);
        }
        return $out;
    }

    /**
     * Whether the final battle bars a miracle, a banishing or an ending of one god on another: it does when exactly one of the
     * two is in the battle. A god is in it from its first day (its `final` count is above 0). perform() refuses with `final_on`
     * on this, and the computer gods ask it too, so they do not play what the game would refuse.
     */
    public static function finalBars(int $selfFinal, int $targetFinal): bool
    {
        return ($selfFinal > 0) !== ($targetFinal > 0);
    }

    /** The peak follows the followers up. */
    private function peaked(EmpireState $state): EmpireState
    {
        $g = $this->god($state);
        $g['peak'] = max($g['peak'], $this->followers($state));
        return $this->put($state, $g);
    }

    private function rest(EmpireState $self, Random $random): ActionResult
    {
        $c = $this->config['seventh'];
        $followers = $this->followers($self);
        $gain = (int)floor($followers * $random->between((float)$c['rest']['growth'][0], (float)$c['rest']['growth'][1]) + 1e-9)
            + (int)$c['rest']['flat'];
        $before = $self->resource('energy');
        $energy = min($this->energyMax(), $before + (int)$c['energy']['rest']);
        $out = new ActionResult($this->withResources($self, ['followers' => $followers + $gain, 'energy' => max($before, $energy)]));
        $out->result = ['did' => 'rest', 'followers' => $gain, 'energy' => max(0, $energy - $before), 'now' => max($before, $energy)];
        return $out;
    }

    /** Learn the next miracle, or, when the followers have fallen under the share of the peak, forget the top one. */
    private function devise(EmpireState $self): ActionResult
    {
        $c = $this->config['seventh']['devise'];
        $g = $this->god($self);
        $followers = $this->followers($self);
        $miracles = $this->miracles();
        if ($g['tier'] > 0 && $followers < $g['peak'] * (float)$c['forget_below']) {
            $gone = $miracles[$g['tier'] - 1];
            $g['tier']--;
            $g['peak'] = $followers;
            $out = new ActionResult($this->put($self, $g));
            $out->result = ['did' => 'forgot', 'miracle' => $gone, 'tier' => $g['tier']];
            return $out;
        }
        if ($g['tier'] >= count($miracles)) {
            throw new GameError('devise_done');
        }
        $next = $g['tier'] + 1;
        $need = $this->devisePrice($next);
        if ($followers < $need) {
            throw new GameError('devise_need', ['miracle' => $miracles[$next - 1], 'tier' => $next, 'need' => $need, 'have' => $followers]);
        }
        $g['tier'] = $next;
        $out = new ActionResult($this->put($self, $g));
        $out->result = ['did' => 'devised', 'miracle' => $miracles[$next - 1], 'tier' => $next, 'need' => $need, 'cost' => $this->miracleCost($next)];
        return $out;
    }

    /** @throws GameError no_miracle, not_enemy, shielded, target_empty, not_enough */
    private function miracle(EmpireState $self, EmpireState $target, string $item, ActionContext $context): ActionResult
    {
        $m = $this->config['seventh']['miracle'];
        $tier = array_search($item, $this->miracles(), true);
        $tier = $tier === false ? 0 : $tier + 1;
        $mine = $this->god($self);
        $theirs = $this->god($target);
        if ($tier < 1 || $tier > $mine['tier']) {
            throw new GameError('no_miracle', ['miracle' => $item]);
        }
        if ($theirs['uid'] < 1 || !in_array($theirs['uid'], $mine['enemies'], true)) {
            throw new GameError('not_enemy');
        }
        if ($mine['uid'] > 0 && ($theirs['shield'][$mine['uid']] ?? 0) > $context->now) {
            throw new GameError('shielded', ['until' => $theirs['shield'][$mine['uid']]]);
        }
        $hers = $this->followers($target);
        if ($hers < 1) {
            throw new GameError('target_empty');
        }
        $cost = $this->miracleCost($tier);
        if ($self->resource('energy') < $cost) {
            throw new GameError('not_enough', ['resource' => 'energy', 'need' => $cost, 'have' => $self->resource('energy')]);
        }
        $power = $tier * sqrt($this->followers($self)) * $context->random->between((float)$m['luck'][0], (float)$m['luck'][1]);
        $lost = min($hers, (int)floor($power + 1e-9));
        $gained = (int)floor($lost * $this->convertShare($tier) + 1e-9);
        $slain = $hers - $lost < 1;
        $hit = $this->withResources($target, ['followers' => $hers - $lost]);
        $out = new ActionResult(
            $this->withResources($self, ['energy' => $self->resource('energy') - $cost, 'followers' => $this->followers($self) + $gained]),
            $slain ? $this->put($hit, ['fall' => 'slain'] + $theirs) : $hit
        );
        if ($slain) {
            $out->defeat('target', 'dead', 'struck_down');
        }
        $out->notify('target', $slain ? 'miracle_slain' : 'miracle_hit', ['miracle' => $item, 'lost' => $lost]);
        $out->result = ['did' => $slain ? 'miracle_slain' : 'miracle', 'miracle' => $item, 'lost' => $lost, 'gained' => $gained, 'cost' => $cost];
        return $out;
    }

    private function declareEnemy(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $mine = $this->god($self);
        [$target, $uid] = $this->known($target, $random);
        if ($uid === $mine['ally']) {
            throw new GameError('enemy_is_ally');
        }
        if (in_array($uid, $mine['enemies'], true)) {
            throw new GameError('already_enemy');
        }
        $max = (int)$this->config['seventh']['enemies']['max'];
        if (count($mine['enemies']) >= $max) {
            throw new GameError('enemy_limit', ['max' => $max]);
        }
        $mine['enemies'][] = $uid;
        $out = new ActionResult($this->put($self, $mine), $target);
        $out->post('enemy_declared');
        $out->notify('target', 'declared_enemy');
        $out->result = ['did' => 'enemy'];
        return $out;
    }

    /** Declaring an ally names one god, replacing the last; the two work together only once each has named the other. */
    private function declareAlly(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        [$self, $mine] = $this->known($self, $random);
        [$target, $uid] = $this->known($target, $random);
        $g = $this->god($self);
        if (in_array($uid, $g['enemies'], true)) {
            throw new GameError('ally_is_enemy');
        }
        if ($g['ally'] === $uid) {
            throw new GameError('already_ally');
        }
        $g['ally'] = $uid;
        $mutual = $this->god($target)['ally'] === $mine;
        $out = new ActionResult($this->put($self, $g), $target);
        $out->notify('target', $mutual ? 'ally_accepted' : 'declared_ally');
        $out->result = ['did' => $mutual ? 'ally_mutual' : 'ally_asked'];
        return $out;
    }

    /** Both gods gain the `ally.work` share of their own followers, once a day for the pair. */
    private function workWithAlly(EmpireState $self, EmpireState $target, int $day): ActionResult
    {
        $mine = $this->god($self);
        $theirs = $this->god($target);
        if ($mine['uid'] < 1 || $theirs['uid'] < 1 || $mine['ally'] !== $theirs['uid'] || $theirs['ally'] !== $mine['uid']) {
            throw new GameError('not_allies');
        }
        if (($mine['worked'][$theirs['uid']] ?? -1) === $day || ($theirs['worked'][$mine['uid']] ?? -1) === $day) {
            throw new GameError('worked_today');
        }
        $share = (float)$this->config['seventh']['ally']['work'];
        $mineGain = (int)floor($this->followers($self) * $share + 1e-9);
        $theirGain = (int)floor($this->followers($target) * $share + 1e-9);
        $mine['worked'] = [$theirs['uid'] => $day];
        $theirs['worked'] = [$mine['uid'] => $day];
        $out = new ActionResult(
            $this->put($this->withResources($self, ['followers' => $this->followers($self) + $mineGain]), $mine),
            $this->put($this->withResources($target, ['followers' => $this->followers($target) + $theirGain]), $theirs)
        );
        $out->notify('target', 'worked_with', ['followers' => $theirGain]);
        $out->result = ['did' => 'work', 'followers' => $mineGain, 'theirs' => $theirGain];
        return $out;
    }

    /** @throws GameError not_stronger, respect_enemy, respect_active */
    private function showRespect(EmpireState $self, EmpireState $target, ActionContext $context): ActionResult
    {
        $c = $this->config['seventh']['respect'];
        $mine = $this->god($self);
        [$target, $uid] = $this->known($target, $context->random);
        if ($this->followers($target) <= $this->followers($self)) {
            throw new GameError('not_stronger');
        }
        if (in_array($uid, $mine['enemies'], true)) {
            throw new GameError('respect_enemy');
        }
        if (($mine['shield'][$uid] ?? 0) > $context->now) {
            throw new GameError('respect_active', ['until' => $mine['shield'][$uid]]);
        }
        $gain = (int)floor($this->followers($self) * (float)$c['followers'] + 1e-9);
        $mine['shield'][$uid] = $context->now + (int)$c['hours'] * 3600;
        $out = new ActionResult(
            $this->put($this->withResources($self, ['followers' => $this->followers($self) + $gain]), $mine),
            $this->withResources($target, ['respect' => $target->resource('respect') + (int)$c['gain']])
        );
        $out->notify('target', 'shown_respect');
        $out->result = ['did' => 'respect', 'followers' => $gain, 'hours' => (int)$c['hours']];
        return $out;
    }

    /** The one who fails goes to Hell: out of play with `fall` marked, to start again with the Hell followers. */
    private function toHell(EmpireState $self): EmpireState
    {
        return $this->put($self, ['fall' => 'hell'] + $this->god($self));
    }

    /** @throws GameError banish_strong, banish_none */
    private function banish(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $c = $this->config['seventh']['banish'];
        $hers = $this->followers($target);
        if ($hers >= (int)$c['below']) {
            throw new GameError('banish_strong', ['below' => (int)$c['below']]);
        }
        if ($hers < 1) {
            throw new GameError('banish_none');
        }
        $chance = $this->banishChance($self, $target);
        $out = new ActionResult($self, $target);
        if (!self::chance($random, $chance)) {
            $out->self = $this->toHell($self);
            $out->defeat('self', 'out', 'hell');
            $out->notify('target', 'banish_failed');
            $out->result = ['did' => 'banish_failed', 'chance' => (int)round($chance * 100)];
            return $out;
        }
        $gained = (int)floor($hers * $random->between((float)$c['convert'][0], (float)$c['convert'][1]) + 1e-9);
        $out->self = $this->withResources($self, ['followers' => $this->followers($self) + $gained]);
        $out->target = $this->withResources($target, ['followers' => 0]);
        $out->post('god_banished');
        $out->notify('target', 'banished', ['lost' => $hers]);
        $out->result = ['did' => 'banished', 'lost' => $hers, 'gained' => $gained, 'chance' => (int)round($chance * 100)];
        return $out;
    }

    /** @throws GameError end_alive */
    private function endGod(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        if ($this->followers($target) > 0) {
            throw new GameError('end_alive');
        }
        $chance = (float)$this->config['seventh']['end']['chance'];
        $out = new ActionResult($self, $target);
        if (!self::chance($random, $chance)) {
            $out->self = $this->toHell($self);
            $out->defeat('self', 'out', 'hell');
            $out->notify('target', 'end_failed');
            $out->result = ['did' => 'end_failed', 'chance' => (int)round($chance * 100)];
            return $out;
        }
        $out->target = $this->put($target, ['fall' => 'ended'] + $this->god($target));
        $out->defeat('target', 'dead', 'ended');
        $out->notify('target', 'ended');
        $out->result = ['did' => 'ended', 'chance' => (int)round($chance * 100)];
        return $out;
    }

    // ------------------------------------------------------------------ the end of the round

    /**
     * One god left wins; none left is no winner. Otherwise the final battle is on, which daily() fights: this says "go
     * on", and notes the two gods it is between, because the engine asks before daily() in the same run. It asks when the
     * round has lost gods and is down to two, and, with `round.end.days_left`, every day in the last days of a round that
     * has an end date, whatever the number of gods in play. With more than two, the battle is between the two strongest;
     * once it has begun it stays between the same two (see finalists()).
     */
    public function fewRemain(array $live, World $world, Random $random): ?array
    {
        $ids = array_keys($live);
        sort($ids);
        if (count($ids) === 1) {
            return ['winner' => $ids[0], 'reason' => 'last_god'];
        }
        if ($ids === []) {
            return ['winner' => null, 'reason' => 'no_gods'];
        }
        $this->pair = count($ids) === 2 ? $ids : $this->finalists($live);
        return null;
    }

    /**
     * The two gods of a final battle that starts among three or more: the two already fighting one (both have a day of
     * it behind them), or else the two strongest, the lower id first of two equally strong.
     * @param array<int,array{state:EmpireState}> $live
     * @return list<int> the two ids, lowest first
     */
    private function finalists(array $live): array
    {
        $fighting = array_keys(array_filter($live, fn (array $e): bool => $this->god($e['state'])['final'] > 0));
        if (count($fighting) === 2) {
            sort($fighting);
            return $fighting;
        }
        $ids = array_keys($live);
        usort($ids, fn (int $x, int $y): int => [$this->strength($live[$y]['state']), $x] <=> [$this->strength($live[$x]['state']), $y]);
        $top = array_slice($ids, 0, 2);
        sort($top);
        return $top;
    }

    /**
     * The final battle, a day of it for every daily run while the same two gods are chosen: each loses `final.loss` x 2 x
     * (the other's strength / both strengths) x a roll of `final.luck` of its followers, at least one. When one has none,
     * or the days are over, the round ends: the god with more followers left wins (then more respect, then the older).
     * Gods that are in play but not in the battle are not touched.
     */
    public function daily(World $world, array $empires, Random $random): array
    {
        $ids = array_keys($empires);
        sort($ids);
        $pair = $this->pair;
        $this->pair = [];
        if ($pair === [] || array_diff($pair, $ids) !== []) {
            return $this->callOff($empires, []);
        }
        $f = $this->config['seventh']['final'];
        [$a, $b] = $pair;
        $under = [$this->god($empires[$a]['state'])['final'], $this->god($empires[$b]['state'])['final']];
        $day = min($under) > 0 ? max($under) + 1 : 1;
        $s = [$a => $this->strength($empires[$a]['state']), $b => $this->strength($empires[$b]['state'])];
        $items = $this->callOff($empires, $pair);
        $left = [];
        $lost = [];
        foreach ([$a => $b, $b => $a] as $id => $other) {
            $followers = $this->followers($empires[$id]['state']);
            $total = $s[$id] + $s[$other];
            $weight = $total > 0 ? $s[$other] / $total : 0.5;
            $share = min(1.0, (float)$f['loss'] * 2 * $weight * $random->between((float)$f['luck'][0], (float)$f['luck'][1]));
            $lost[$id] = $followers < 1 ? 0 : min($followers, max(1, (int)floor($followers * $share + 1e-9)));
            $left[$id] = $followers - $lost[$id];
        }
        if ($day === 1) {
            $items[] = ['event' => 'final_begins', 'empire' => null, 'params' => ['days' => (int)$f['days'],
                'first' => (string)($empires[$a]['name'] ?? ''), 'second' => (string)($empires[$b]['name'] ?? '')]];
        }
        foreach ($pair as $id) {
            $takes = $lost[$id];
            $items[] = ['event' => 'final_day', 'empire' => $id,
                'params' => ['day' => $day, 'days' => (int)$f['days'], 'lost' => $takes, 'left' => $left[$id]],
                'change' => fn (EmpireState $state): EmpireState => $this->put(
                    $this->withResources($state, ['followers' => max(0, $this->followers($state) - $takes)]),
                    ['final' => $day] + $this->god($state)
                )];
        }
        if ($left[$a] < 1 || $left[$b] < 1 || $day >= (int)$f['days']) {
            $winner = $this->winner($empires, $left);
            $items[] = ['event' => 'final_won', 'empire' => $winner, 'public' => true, 'params' => ['days' => $day],
                'end_round' => ['winner' => $winner, 'reason' => 'final_battle'],
                'change' => static fn (EmpireState $state): EmpireState => $state];
        }
        return $items;
    }

    /**
     * Gods that were fighting a final battle that is no longer on (a third god came back, or one of the two left play) go
     * back to normal; the gods named in $keep are the ones fighting it now and are left as they are.
     * @param array<int,array{state:EmpireState, score:int, networth:int, name:string}> $empires
     * @param list<int> $keep
     * @return list<array<string,mixed>>
     */
    private function callOff(array $empires, array $keep): array
    {
        $items = [];
        foreach ($empires as $id => $e) {
            if (!in_array($id, $keep, true) && $this->god($e['state'])['final'] > 0) {
                $items[] = ['event' => 'final_off', 'empire' => $id, 'params' => [],
                    'change' => fn (EmpireState $state): EmpireState => $this->put($state, ['final' => 0] + $this->god($state))];
            }
        }
        return $items;
    }
    /**
     * The winner of the final battle: more followers left, then more respect, then the lower id.
     * @param array<int,array{state:EmpireState}> $empires @param array<int,int> $left followers left, by id
     */
    private function winner(array $empires, array $left): int
    {
        $ids = array_keys($left);
        usort($ids, static fn (int $x, int $y): int => [$left[$y], $empires[$y]['state']->resource('respect'), $x]
            <=> [$left[$x], $empires[$x]['state']->resource('respect'), $y]);
        return $ids[0];
    }

    // ------------------------------------------------------------------ the config section's checks

    /** @return list<string> what is wrong with the `seventh` section (and what ties it to the engine's sections) */
    public static function check(array $config): array
    {
        $c = $config['seventh'] ?? null;
        if (!is_array($c)) {
            return ['seventh must be a section with the gods\' numbers'];
        }
        $problems = [];
        $num = static fn (mixed $v): bool => is_int($v) || is_float($v);
        $int = static fn (mixed $v, int $min): bool => is_int($v) && $v >= $min;
        // a share from 0 up to 1 (above 0 when $open is true)
        $share = static fn (mixed $v, bool $open = false): bool => (is_int($v) || is_float($v)) && $v <= 1 && ($open ? $v > 0 : $v >= 0);
        $pair = static fn (mixed $v, callable $ok): bool => is_array($v) && array_is_list($v) && count($v) === 2
            && $ok($v[0]) && $ok($v[1]) && $v[0] <= $v[1];
        $section = static function (string $name) use ($c, &$problems): array {
            if (!is_array($c[$name] ?? null)) {
                $problems[] = "seventh.$name must be a section";
                return [];
            }
            return $c[$name];
        };

        $e = $section('energy');
        if (!$int($e['max'] ?? null, 1)) {
            $problems[] = 'seventh.energy.max must be a whole number of 1 or more';
        } elseif (($config['resources']['energy']['start'] ?? null) > $e['max']) {
            $problems[] = 'resources.energy.start must not be above seventh.energy.max';
        }
        if (!$int($e['rest'] ?? null, 0)) {
            $problems[] = 'seventh.energy.rest must be a whole number of 0 or more';
        }

        $r = $section('rest');
        if (!$pair($r['growth'] ?? null, static fn (mixed $v): bool => $num($v) && $v >= 0)) {
            $problems[] = 'seventh.rest.growth must be [lowest, highest], numbers of 0 or more';
        }
        if (!$int($r['flat'] ?? null, 0)) {
            $problems[] = 'seventh.rest.flat must be a whole number of 0 or more';
        }

        $d = $section('devise');
        if (!$int($d['price'] ?? null, 1)) {
            $problems[] = 'seventh.devise.price must be a whole number of 1 or more';
        }
        if (!$share($d['forget_below'] ?? null)) {
            $problems[] = 'seventh.devise.forget_below must be a number from 0 to 1';
        }

        $miracles = $c['miracles'] ?? null;
        if (!is_array($miracles) || !array_is_list($miracles) || count($miracles) < 1 || count($miracles) > 50
            || array_filter($miracles, static fn (mixed $i): bool => !is_string($i) || preg_match(RulesetSchema::ITEM_KEY, $i) !== 1) !== []
            || count(array_unique($miracles)) !== count($miracles)) {
            $problems[] = 'seventh.miracles must list 1 to 50 different keys, tier 1 first';
        } elseif (($config['ruleset_actions']['miracle']['items'] ?? null) !== $miracles) {
            $problems[] = 'ruleset_actions.miracle.items must be the same list as seventh.miracles, in the same order';
        }

        $m = $section('miracle');
        foreach (['energy_base', 'energy_per_tier'] as $k) {
            if (!$int($m[$k] ?? null, 0)) {
                $problems[] = "seventh.miracle.$k must be a whole number of 0 or more";
            }
        }
        if (!$pair($m['luck'] ?? null, static fn (mixed $v): bool => $num($v) && $v > 0)) {
            $problems[] = 'seventh.miracle.luck must be [lowest, highest], numbers above 0';
        }
        $conv = $m['convert'] ?? null;
        if (!is_array($conv) || !$num($conv['base'] ?? null) || $conv['base'] < 0 || !$num($conv['per_tier'] ?? null) || $conv['per_tier'] < 0
            || $conv['base'] > 1) {
            $problems[] = 'seventh.miracle.convert must give base (0 to 1) and per_tier (0 or more)';
        }

        $s = $section('strength');
        foreach (['respect', 'miracle'] as $k) {
            if (!$num($s[$k] ?? null) || $s[$k] < 0) {
                $problems[] = "seventh.strength.$k must be a number of 0 or more";
            }
        }

        if (!$int($section('enemies')['max'] ?? null, 1)) {
            $problems[] = 'seventh.enemies.max must be a whole number of 1 or more';
        }
        if (!$share($section('ally')['work'] ?? null)) {
            $problems[] = 'seventh.ally.work must be a number from 0 to 1';
        }

        $p = $section('respect');
        if (!$int($p['gain'] ?? null, 0)) {
            $problems[] = 'seventh.respect.gain must be a whole number of 0 or more';
        }
        if (!$share($p['followers'] ?? null)) {
            $problems[] = 'seventh.respect.followers must be a number from 0 to 1';
        }
        if (!$int($p['hours'] ?? null, 1) || $p['hours'] > 720) {
            $problems[] = 'seventh.respect.hours must be a whole number from 1 to 720';
        }

        $b = $section('banish');
        if (!$int($b['below'] ?? null, 2)) {
            $problems[] = 'seventh.banish.below must be a whole number of 2 or more';
        }
        if (!$pair($b['chance'] ?? null, static fn (mixed $v): bool => $share($v))) {
            $problems[] = 'seventh.banish.chance must be [lowest, highest], numbers from 0 to 1';
        }
        if (!$pair($b['convert'] ?? null, static fn (mixed $v): bool => $share($v))) {
            $problems[] = 'seventh.banish.convert must be [lowest, highest], numbers from 0 to 1';
        }

        if (!$share($section('end')['chance'] ?? null)) {
            $problems[] = 'seventh.end.chance must be a number from 0 to 1';
        }

        $t = $section('restart');
        foreach (['followers', 'hell'] as $k) {
            if (!$int($t[$k] ?? null, 1)) {
                $problems[] = "seventh.restart.$k must be a whole number of 1 or more";
            }
        }
        if (!$int($t['respect'] ?? null, 0)) {
            $problems[] = 'seventh.restart.respect must be a whole number of 0 or more';
        }

        $l = $section('late');
        if (!$int($l['followers'] ?? null, 1)) {
            $problems[] = 'seventh.late.followers must be a whole number of 1 or more';
        } elseif (($config['resources']['followers']['start'] ?? null) < $l['followers']) {
            $problems[] = 'seventh.late.followers must not be above resources.followers.start';
        }
        if (($config['round']['join']['late']['after_day'] ?? 0) < 1) {
            $problems[] = 'round.join.late.after_day must be 1 or more: it says when a god is a late joiner';
        }

        $f = $section('final');
        if (!$int($f['days'] ?? null, 1) || $f['days'] > 30) {
            $problems[] = 'seventh.final.days must be a whole number from 1 to 30';
        }
        if (!$share($f['loss'] ?? null, true)) {
            $problems[] = 'seventh.final.loss must be a number above 0, at most 1';
        }
        if (!$pair($f['luck'] ?? null, static fn (mixed $v): bool => $num($v) && $v > 0)) {
            $problems[] = 'seventh.final.luck must be [lowest, highest], numbers above 0';
        }
        if (($config['round']['end']['remaining'] ?? null) !== 2) {
            $problems[] = 'round.end.remaining must be 2: the final battle starts when two gods are left';
        }
        $window = $config['round']['end']['days_left'] ?? null;
        if ($window !== null && (!is_int($window) || $window <= (int)($f['days'] ?? 0))) {
            $problems[] = 'round.end.days_left must be a whole number above seventh.final.days, so the final battle has its days before the end date';
        }

        foreach (['rest', 'devise', 'miracle', 'enemy', 'ally', 'work', 'respect', 'banish', 'end'] as $action) {
            if (!isset($config['ruleset_actions'][$action])) {
                $problems[] = "ruleset_actions.$action is missing";
            }
        }
        foreach (['followers', 'energy', 'respect'] as $resource) {
            if (!isset($config['resources'][$resource])) {
                $problems[] = "resources.$resource is missing";
            }
        }
        return $problems;
    }
}
