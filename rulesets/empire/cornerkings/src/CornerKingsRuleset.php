<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Cornerkings;

use RealmForge\Core\GameError;
use RealmForge\Core\Random;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\ActionResult;
use RealmForge\Engine\EditorContext;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;

/**
 * Corner Kings: rival street-food vendors in one city. The config ruleset plus the vendors' own rules, every price and
 * chance in the `corner` config section (checked in the constructor).
 *
 * A vendor's state is the `extra` field: `style` (items owned, 1 to the last), `street` (the stand's street, 0 for no
 * stand), `at` (the street the vendor stands at), `hires` (cooks hired today), `cooks` (each a `name`, an asking `rate`
 * an hour and `hours`) and `log` (what rivals did since the last night, told in the morning report). Cash and health
 * permits are resources.
 *
 * - A stand at street n costs price x n x n; setting up a new one sells the old back for `refund` of its price.
 * - Style item n costs price x n x n, bought in order.
 * - Hiring a cook needs a stand and takes a roll: the chance is base + style x (items owned / items) + street x
 *   (street / streets), at most `max`. A new cook arrives with her own rate and hours.
 * - Overnight (the nightly run) each cook earns hours x rate x a roll of `earn`, plus (with a stand) an odd-jobs sum,
 *   times the `income` modifier (a sabotaged stand has poor business: income x `poor` for `hours` hours). Each rate then
 *   drifts by up to `drift` of itself, within `rate_bounds`, and the day's hires start again at 0.
 * - Rivals: theft, poaching a cook, bribing the inspector (an order taken at once with a deposit of the most the bribe
 *   can be, resolved at the nightly run: the cook is closed for good unless a health permit covers her number, and
 *   the change comes back), a police tip, sabotage and looking a vendor up.
 * - Buying the diner needs the price, the last style item and no cooks, and ends the round with the vendor as winner.
 * - A vendor with under `broke.cash`, no stand and no cooks is out of business.
 * - The score is the daily profit: cash plus what each cook asks for her hours, plus the price of the stand and of the style
 *   items bought (a purchase swaps cash for score, it does not cost any); the ranking column is the number of cooks.
 */
class CornerKingsRuleset extends ConfigRuleset
{
    /** The most the log of what rivals did keeps between two nights. */
    private const LOG_LIMIT = 40;

    /** What a cook's name is: letters and apostrophes, from a letter, at most NAME_LENGTH (the config's names follow it too). */
    private const NAME_PATTERN = '/^[A-Za-z][A-Za-z\']{0,23}$/';
    private const NAME_LENGTH = 24;

    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = self::check($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    // ------------------------------------------------------------------ the vendor's state

    public function newEmpire(array $choices): EmpireState
    {
        $state = parent::newEmpire($choices);
        return $state->with(['extra' => [
            'style' => (int)$this->config['corner']['style']['start'],
            'street' => 0,
            'at' => 1,
            'hires' => 0,
            'cooks' => [],
            'log' => [],
        ] + $state->extra]);
    }

    /**
     * The vendor's own state, with every field filled in.
     * @return array{style:int, street:int, at:int, hires:int, cooks:list<array{name:string, rate:int, hours:int}>, log:list<array<string,mixed>>}
     */
    public function vendor(EmpireState $state): array
    {
        $e = $state->extra;
        $cooks = [];
        foreach (is_array($e['cooks'] ?? null) ? $e['cooks'] : [] as $c) {
            $cooks[] = ['name' => (string)($c['name'] ?? ''), 'rate' => (int)($c['rate'] ?? 0), 'hours' => (int)($c['hours'] ?? 0)];
        }
        return [
            'style' => (int)($e['style'] ?? $this->config['corner']['style']['start']),
            'street' => (int)($e['street'] ?? 0),
            'at' => (int)($e['at'] ?? 1),
            'hires' => (int)($e['hires'] ?? 0),
            'cooks' => $cooks,
            'log' => array_values(is_array($e['log'] ?? null) ? $e['log'] : []),
        ];
    }

    /** @param array<string,mixed> $v the vendor's state, as vendor() gives it */
    private function put(EmpireState $state, array $v): EmpireState
    {
        return $state->with(['extra' => $v + $state->extra]);
    }

    private function cash(EmpireState $state): int
    {
        return $state->resource('cash');
    }

    /** @param array<string,int> $changes resource => the new amount */
    private function withResources(EmpireState $state, array $changes): EmpireState
    {
        return $state->with(['resources' => $changes + $state->resources]);
    }

    /**
     * The `corner` config section: every price and chance of the vendors' own rules.
     * @return array<string,mixed>
     */
    public function corner(): array
    {
        return $this->config['corner'];
    }

    // ------------------------------------------------------------------ prices and chances

    /** What a stand at a street costs. */
    public function standPrice(int $street): int
    {
        return (int)round($this->config['corner']['stand']['price'] * $street * $street);
    }

    /** What selling a stand back pays. */
    public function standRefund(int $street): int
    {
        return $street < 1 ? 0 : (int)floor($this->standPrice($street) * (float)$this->config['corner']['stand']['refund'] + 1e-9);
    }

    /** What moving to a street costs the vendor now: its price less what the old stand sells back for. */
    public function standCost(EmpireState $state, int $street): int
    {
        return $this->standPrice($street) - $this->standRefund($this->vendor($state)['street']);
    }

    /** The best street the vendor can set up at now (not the one it has), or 0 when it can afford none. */
    public function bestStreet(EmpireState $state): int
    {
        $here = $this->vendor($state)['street'];
        $cash = $this->cash($state);
        for ($n = (int)$this->config['corner']['stand']['streets']; $n >= 1; $n--) {
            if ($n !== $here && $this->standCost($state, $n) <= $cash) {
                return $n;
            }
        }
        return 0;
    }

    /** What the style item with this number costs. */
    public function stylePrice(int $item): int
    {
        return (int)round($this->config['corner']['style']['price'] * $item * $item);
    }

    /** @return list<string> the style items' keys, first to last */
    public function styleItems(): array
    {
        return array_values($this->config['corner']['style']['items']);
    }

    /** The street as the vendors say it: "14th & Main". */
    public function place(int $street): string
    {
        $last = $street % 100;
        $suffix = ($last >= 11 && $last <= 13) ? 'th' : match ($street % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
        return $street . $suffix . ' & ' . $this->config['corner']['stand']['avenue'];
    }

    /** The chance a cook joins a vendor with this style (items owned) and a stand at this street. */
    public function joinChance(int $style, int $street): float
    {
        $j = $this->config['corner']['join'];
        $p = (float)$j['base'] + (float)$j['style'] * $style / count($this->styleItems())
            + (float)$j['street'] * $street / (int)$this->config['corner']['stand']['streets'];
        return min((float)$j['max'], $p);
    }

    /** The chance a poacher's offer wins a cook from a rival: the better style and street win her. */
    public function poachChance(int $myStyle, int $myStreet, int $theirStyle, int $theirStreet): float
    {
        $p = $this->config['corner']['poach'];
        $chance = (float)$p['base'] + (float)$p['style'] * ($myStyle - $theirStyle) / count($this->styleItems())
            + (float)$p['street'] * ($myStreet - $theirStreet) / (int)$this->config['corner']['stand']['streets'];
        return max((float)$p['min'], min((float)$p['max'], $chance));
    }

    /** What a cook asks for her hours in a day. */
    public static function cookValue(array $cook): int
    {
        return (int)$cook['rate'] * (int)$cook['hours'];
    }

    /** Whether the health permits a vendor holds cover the cook with this number (1 is the first hired). */
    public static function covered(int $permits, int $number): bool
    {
        return $number <= $permits;
    }

    /**
     * What a vendor has put into its cart: the price of its stand and of every style item it has bought on top of the one it
     * began with. Spending on either swaps cash for something the score keeps, so buying a stand or an item late in the round
     * does not drop a vendor down the ranking. A stand lost to sabotage takes its price with it.
     * @param array<string,mixed> $vendor
     */
    public function invested(array $vendor): int
    {
        $total = $this->standPrice((int)$vendor['street']);
        for ($item = (int)$this->config['corner']['style']['start'] + 1; $item <= (int)$vendor['style']; $item++) {
            $total += $this->stylePrice($item);
        }
        return $total;
    }

    /** The daily profit: cash plus what each cook asks for her hours, plus what the vendor has put into its stand and style. */
    public function score(EmpireState $state): int
    {
        $v = $this->vendor($state);
        $score = $state->resource('cash') + $this->invested($v);
        foreach ($v['cooks'] as $cook) {
            $score += self::cookValue($cook);
        }
        return $score;
    }

    public function rankingColumns(EmpireState $state): array
    {
        return ['cooks' => count($this->vendor($state)['cooks'])];
    }

    /** A vendor with no money for a stand, no stand and no cooks is out of business. */
    public function defeated(EmpireState $state): ?array
    {
        $v = $this->vendor($state);
        if ($state->resource('cash') < (int)$this->config['corner']['broke']['cash'] && $v['street'] === 0 && $v['cooks'] === []) {
            return ['state' => 'out', 'reason' => 'broke'];
        }
        return null;
    }

    // ------------------------------------------------------------------ dice

    /** A whole number from $low to $high, both included, the way the engine rolls a range of turns. */
    private static function roll(Random $random, int $low, int $high): int
    {
        return $high <= $low ? $low : min($high, (int)floor($random->between((float)$low, (float)($high + 1))));
    }

    private static function chance(Random $random, float $p): bool
    {
        return $random->between(0.0, 1.0) < $p;
    }

    // ------------------------------------------------------------------ the actions

    public function perform(string $key, EmpireState $self, ?EmpireState $target, array $params, ActionContext $context): ActionResult
    {
        $random = $context->random;
        $at = static fn (?EmpireState $t): EmpireState => $t ?? throw new \LogicException('This action needs a target');
        return match ($key) {
            'stand' => $this->setUpStand($self, (int)($params['amount'] ?? 0)),
            'style' => $this->buyStyle($self),
            'permits' => $this->buyPermits($self, (int)($params['amount'] ?? 0)),
            'hire' => $this->hire($self, $random),
            'release' => $this->letGo($self, self::cookNumber((string)($params['item'] ?? ''))),
            'theft' => $this->theft($self, $at($target), $random),
            'poach' => $this->poach($self, $at($target), $random),
            'bribe' => $this->bribe($self, $at($target), self::cookNumber((string)($params['item'] ?? '')), $random),
            'police' => $this->policeTip($self, $at($target), $random),
            'sabotage' => $this->sabotage($self, $at($target), $random),
            'lookup' => $this->lookUp($self, $at($target)),
            'dine' => $this->dine($self),
            default => parent::perform($key, $self, $target, $params, $context),
        };
    }

    /** The number in an item key such as `cook_3`. */
    private static function cookNumber(string $item): int
    {
        return (int)substr($item, 5);
    }

    private function setUpStand(EmpireState $self, int $street): ActionResult
    {
        $c = $this->config['corner']['stand'];
        if ($street < 1 || $street > (int)$c['streets']) {
            throw new GameError('bad_count');
        }
        $v = $this->vendor($self);
        if ($v['street'] === $street) {
            throw new GameError('same_street', ['place' => $this->place($street)]);
        }
        $price = $this->standPrice($street);
        $back = $this->standRefund($v['street']);
        $need = $price - $back;
        if ($this->cash($self) < $need) {
            $best = $this->bestStreet($self);
            throw new GameError($best > 0 ? 'stand_cost' : 'stand_cost_none', [
                'place' => $this->place($street), 'price' => $price, 'back' => $back, 'have' => $this->cash($self),
                'best' => $best > 0 ? $this->place($best) : '',
            ]);
        }
        $v['street'] = $street;
        $v['at'] = $street;
        $self = $this->put($this->withResources($self, ['cash' => $this->cash($self) - $need]), $v);
        $out = new ActionResult($self);
        $out->result = ['did' => $back > 0 ? 'stand_moved' : 'stand', 'place' => $this->place($street), 'sum' => $price, 'back' => $back];
        return $out;
    }

    private function buyStyle(EmpireState $self): ActionResult
    {
        $v = $this->vendor($self);
        $items = $this->styleItems();
        if ($v['style'] >= count($items)) {
            throw new GameError('style_maxed');
        }
        $next = $v['style'] + 1;
        $price = $this->stylePrice($next);
        $this->pay($self, $price);
        $v['style'] = $next;
        $self = $this->put($this->withResources($self, ['cash' => $this->cash($self) - $price]), $v);
        $out = new ActionResult($self);
        $out->result = ['did' => 'style', 'style' => $items[$next - 1], 'level' => $next, 'sum' => $price];
        return $out;
    }

    private function buyPermits(EmpireState $self, int $count): ActionResult
    {
        if ($count < 1) {
            throw new GameError('bad_count');
        }
        $price = $count * (int)$this->config['corner']['permits']['price'];
        $this->pay($self, $price);
        $self = $this->withResources($self, ['cash' => $this->cash($self) - $price, 'permits' => $self->resource('permits') + $count]);
        $out = new ActionResult($self);
        $out->result = ['did' => 'permits', 'count' => $count, 'sum' => $price, 'permits' => $self->resource('permits')];
        return $out;
    }

    /** @throws GameError not_enough */
    private function pay(EmpireState $self, int $price): void
    {
        if ($self->resource('cash') < $price) {
            throw new GameError('not_enough', ['resource' => 'cash', 'need' => $price, 'have' => $self->resource('cash')]);
        }
    }

    private function hire(EmpireState $self, Random $random): ActionResult
    {
        $c = $this->config['corner']['cooks'];
        $v = $this->vendor($self);
        if ($v['street'] < 1) {
            throw new GameError('need_stand');
        }
        if (count($v['cooks']) >= (int)$c['max']) {
            throw new GameError('hire_full', ['max' => (int)$c['max']]);
        }
        if ($v['hires'] >= (int)$c['hires_a_day']) {
            throw new GameError('hire_limit', ['max' => (int)$c['hires_a_day']]);
        }
        $chance = $this->joinChance($v['style'], $v['street']);
        $out = new ActionResult($self);
        if (!self::chance($random, $chance)) {
            $out->result = ['did' => 'hire_refused', 'chance' => (int)round($chance * 100)];
            return $out;
        }
        $rate = self::roll($random, (int)$c['rate'][0], (int)$c['rate'][1]);
        $hours = array_values($c['hours'])[self::roll($random, 0, count($c['hours']) - 1)];
        $names = array_values($c['names']);
        $name = $names[self::roll($random, 0, count($names) - 1)];
        $v['cooks'][] = ['name' => $name, 'rate' => $rate, 'hours' => (int)$hours];
        $v['hires']++;
        $out->self = $this->put($self, $v);
        $out->result = ['did' => 'hired', 'name' => $name, 'rate' => $rate, 'hours' => (int)$hours, 'number' => count($v['cooks']),
            'chance' => (int)round($chance * 100)];
        return $out;
    }

    private function letGo(EmpireState $self, int $number): ActionResult
    {
        $v = $this->vendor($self);
        if ($number < 1 || $number > count($v['cooks'])) {
            throw new GameError('no_such_cook', ['number' => $number]);
        }
        $gone = $v['cooks'][$number - 1];
        array_splice($v['cooks'], $number - 1, 1);
        $out = new ActionResult($this->put($self, $v));
        $out->result = ['did' => 'released', 'name' => $gone['name'], 'number' => $number];
        return $out;
    }

    /** Theft: one roll sets the outcome by the `theft` shares (take, nothing, noticed; the rest are caught). */
    private function theft(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $t = $this->config['corner']['theft'];
        $u = $random->between(0.0, 1.0);
        $out = new ActionResult($self, $target);
        if ($u < (float)$t['take']) {
            $share = $random->between((float)$t['share'][0], (float)$t['share'][1]);
            $sum = (int)floor($this->cash($target) * $share + 1e-9);
            $out->self = $this->withResources($self, ['cash' => $this->cash($self) + $sum]);
            $out->target = $this->withResources($target, ['cash' => $this->cash($target) - $sum]);
            if ($sum > 0) {
                $out->target = $this->logged($out->target, ['k' => 'theft', 'sum' => $sum]);
            }
            $out->notify('target', 'theft_took', ['sum' => $sum]);
            $out->result = ['did' => 'theft_took', 'sum' => $sum];
        } elseif ($u < (float)$t['take'] + (float)$t['nothing']) {
            $out->notify('target', 'theft_empty');
            $out->result = ['did' => 'theft_empty'];
        } elseif ($u < (float)$t['take'] + (float)$t['nothing'] + (float)$t['noticed']) {
            $out->notify('target', 'theft_spotted');
            $out->result = ['did' => 'theft_spotted'];
        } else {
            $lost = $this->cash($self);
            $out->self = $this->withResources($self, ['cash' => 0]);
            $out->notify('target', 'theft_caught', ['sum' => $lost]);
            $out->result = ['did' => 'theft_caught', 'sum' => $lost];
        }
        return $out;
    }

    private function poach(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $mine = $this->vendor($self);
        $theirs = $this->vendor($target);
        if ($mine['street'] < 1) {
            throw new GameError('need_stand');
        }
        if ($theirs['cooks'] === []) {
            throw new GameError('target_no_cooks');
        }
        $max = (int)$this->config['corner']['cooks']['max'];
        if (count($mine['cooks']) >= $max) {
            throw new GameError('hire_full', ['max' => $max]);
        }
        $chance = $this->poachChance($mine['style'], $mine['street'], $theirs['style'], $theirs['street']);
        $out = new ActionResult($self, $target);
        if (!self::chance($random, $chance)) {
            $out->notify('target', 'poach_failed');
            $out->result = ['did' => 'poach_failed', 'chance' => (int)round($chance * 100)];
            return $out;
        }
        $i = self::roll($random, 0, count($theirs['cooks']) - 1);
        $cook = $theirs['cooks'][$i];
        array_splice($theirs['cooks'], $i, 1);
        $mine['cooks'][] = $cook;
        $theirs['log'][] = ['k' => 'poached', 'name' => $cook['name']];
        $out->self = $this->put($self, $mine);
        $out->target = $this->put($target, $this->trimmed($theirs));
        $out->notify('target', 'poached', ['name' => $cook['name']]);
        $out->result = ['did' => 'poached', 'name' => $cook['name'], 'rate' => $cook['rate'], 'hours' => $cook['hours'],
            'number' => count($mine['cooks']), 'chance' => (int)round($chance * 100)];
        return $out;
    }

    /**
     * Bribe the inspector, resolved at the nightly run. The order took the deposit (the largest bribe) from the vendor
     * when it was given; now the bribe is rolled and the change comes back. If the target still has that cook and her
     * number is above its health permits, she is closed down for good; otherwise nothing happens and only the briber hears.
     */
    private function bribe(EmpireState $self, EmpireState $target, int $number, Random $random): ActionResult
    {
        $b = $this->config['corner']['bribe'];
        $sum = self::roll($random, (int)$b['min'], (int)$b['max']);
        $deposit = (int)$this->rulesetActions()['bribe']['cost']['cash'];
        $self = $this->withResources($self, ['cash' => $this->cash($self) + max(0, $deposit - $sum)]);
        $theirs = $this->vendor($target);
        $out = new ActionResult($self, $target);
        if ($number < 1 || $number > count($theirs['cooks']) || self::covered($target->resource('permits'), $number)) {
            $out->notify('self', 'bribe_failed', ['number' => $number, 'sum' => $sum]);
            $out->result = ['did' => 'bribe_failed', 'number' => $number, 'sum' => $sum];
            return $out;
        }
        $cook = $theirs['cooks'][$number - 1];
        array_splice($theirs['cooks'], $number - 1, 1);
        $theirs['log'][] = ['k' => 'closed', 'name' => $cook['name']];
        $out->target = $this->put($target, $this->trimmed($theirs));
        $out->notify('self', 'bribe_worked', ['number' => $number, 'name' => $cook['name'], 'sum' => $sum]);
        $out->notify('target', 'cook_closed', ['name' => $cook['name']]);
        $out->result = ['did' => 'bribe_worked', 'number' => $number, 'name' => $cook['name'], 'sum' => $sum];
        return $out;
    }

    private function policeTip(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $p = $this->config['corner']['police'];
        $out = new ActionResult($self, $target);
        if (!self::chance($random, (float)$p['chance'])) {
            $out->notify('target', 'police_hoax');
            $out->result = ['did' => 'police_hoax'];
            return $out;
        }
        $cash = $this->cash($target);
        $fine = min($cash, max((int)$p['least'], (int)floor($cash * (float)$p['fine'] + 1e-9)));
        $out->target = $this->logged($this->withResources($target, ['cash' => $cash - $fine]), ['k' => 'fine', 'sum' => $fine]);
        $out->notify('target', 'police_fined', ['sum' => $fine]);
        $out->result = ['did' => 'police_fined', 'sum' => $fine];
        return $out;
    }

    private function sabotage(EmpireState $self, EmpireState $target, Random $random): ActionResult
    {
        $s = $this->config['corner']['sabotage'];
        $theirs = $this->vendor($target);
        if ($theirs['street'] < 1) {
            throw new GameError('target_no_stand');
        }
        $u = $random->between(0.0, 1.0);
        $out = new ActionResult($self, $target);
        if ($u < (float)$s['works']) {
            $theirs['street'] = 0;
            $theirs['log'][] = ['k' => 'sabotaged'];
            $out->target = $this->put($target, $this->trimmed($theirs));
            $out->effect('target', 'income', (float)$s['poor'], (int)$s['hours'] * 60);
            $out->notify('target', 'sabotaged', ['hours' => (int)$s['hours']]);
            $out->result = ['did' => 'sabotage_worked'];
        } elseif ($u < (float)$s['works'] + (float)$s['fizzles']) {
            $out->notify('target', 'sabotage_fizzled');
            $out->result = ['did' => 'sabotage_fizzled'];
        } else {
            $mine = $this->vendor($self);
            $lost = $mine['style'] > 1;
            $mine['style'] = max(1, $mine['style'] - 1);
            $out->self = $this->put($self, $mine);
            $out->notify('target', 'sabotage_backfired');
            $out->result = ['did' => $lost ? 'sabotage_backfired' : 'sabotage_backfired_safe',
                'style' => $this->styleItems()[$mine['style'] - 1], 'level' => $mine['style']];
        }
        return $out;
    }

    /** Looking a vendor up shows all their figures and tells them. */
    private function lookUp(EmpireState $self, EmpireState $target): ActionResult
    {
        $v = $this->vendor($target);
        $cooks = [];
        foreach ($v['cooks'] as $i => $cook) {
            $cooks[] = ($i + 1) . '. ' . $cook['name'] . ' $' . $cook['rate'] . '/h x ' . $cook['hours'] . ' h'
                . (self::covered($target->resource('permits'), $i + 1) ? ' (permit)' : '');
        }
        $figures = ['sum' => $this->cash($target), 'standing' => $v['street'] > 0 ? 'stand' : 'none',
            'place' => $v['street'] > 0 ? $this->place($v['street']) : $this->place($v['at']),
            'style' => $this->styleItems()[$v['style'] - 1], 'level' => $v['style'], 'permits' => $target->resource('permits'),
            'cooks' => count($v['cooks']), 'hires' => $v['hires']];
        $out = new ActionResult($self, $target);
        $out->result = ['did' => $cooks === [] ? 'lookup_nocooks' : 'lookup', 'detail' => implode('; ', $cooks)] + $figures;
        $out->notify('self', $cooks === [] ? 'lookup_nocooks' : 'lookup_report', ['detail' => implode('; ', $cooks)] + $figures);
        $out->notify('target', 'looked_up');
        return $out;
    }

    /** Buying the diner: the price, the last style item and no cooks. The round ends with this vendor as its winner. */
    private function dine(EmpireState $self): ActionResult
    {
        $price = (int)$this->config['corner']['diner']['price'];
        $v = $this->vendor($self);
        if ($this->cash($self) < $price) {
            throw new GameError('diner_cash', ['need' => $price, 'have' => $this->cash($self)]);
        }
        if ($v['style'] < count($this->styleItems())) {
            throw new GameError('diner_style');
        }
        if ($v['cooks'] !== []) {
            throw new GameError('diner_cooks');
        }
        $out = new ActionResult($this->withResources($self, ['cash' => $this->cash($self) - $price]));
        $out->post('diner_bought', ['sum' => $price]);
        $out->endRound('self', 'diner_bought');
        $out->result = ['did' => 'dine', 'sum' => $price];
        return $out;
    }

    /**
     * What a rival did, kept for the morning report (nightly()).
     * @param array<string,mixed> $entry
     */
    private function logged(EmpireState $state, array $entry): EmpireState
    {
        $v = $this->vendor($state);
        $v['log'][] = $entry;
        return $this->put($state, $this->trimmed($v));
    }

    /**
     * @param array<string,mixed> $v @return array<string,mixed> the vendor with a log no longer than the limit
     */
    private function trimmed(array $v): array
    {
        $v['log'] = array_slice($v['log'], -self::LOG_LIMIT);
        return $v;
    }

    // ------------------------------------------------------------------ the night

    /**
     * The night's business. Each cook earns hours x her asking rate x a roll of `earn` (plus an odd-jobs sum when the
     * vendor has a stand), times the `income` modifier, which a sabotaged stand has halved. Then every rate drifts, the
     * day's hires start again, and the report tells each cook's takings and what rivals did since the last night.
     */
    public function nightly(EmpireState $state, TickContext $context): TickReport
    {
        $n = $this->config['corner']['night'];
        $c = $this->config['corner']['cooks'];
        $random = $context->random;
        $v = $this->vendor($state);
        $income = $this->modifier($state, 'income');
        $cash = $this->cash($state);
        $report = new TickReport($state);
        $total = 0;
        foreach ($v['cooks'] as $i => $cook) {
            $made = $cook['hours'] * $cook['rate'] * $random->between((float)$n['earn'][0], (float)$n['earn'][1]);
            if ($v['street'] > 0) {
                $made += self::roll($random, (int)$n['odd_jobs'][0], (int)$n['odd_jobs'][1]);
            }
            $made = (int)round($made * $income);
            $total += $made;
            $report->add('night_cook', ['number' => $i + 1, 'name' => $cook['name'], 'sum' => $made]);
        }
        foreach ($v['cooks'] as $i => $cook) {
            $rate = (int)round($cook['rate'] * (1 + $random->between(-(float)$c['drift'], (float)$c['drift'])));
            $v['cooks'][$i]['rate'] = max((int)$c['rate_bounds'][0], min((int)$c['rate_bounds'][1], $rate));
        }
        if ($v['cooks'] === []) {
            $report->add('night_quiet');
        } else {
            $report->add('night_total', ['sum' => $total, 'cooks' => count($v['cooks'])]);
        }
        foreach ($v['log'] as $entry) {
            $report->add('night_' . $entry['k'], array_diff_key($entry, ['k' => 1]));
        }
        $v['hires'] = 0;
        $v['log'] = [];
        $report->state = $this->put($this->withResources($state, ['cash' => $cash + $total]), $v);
        return $report;
    }

    // ------------------------------------------------------------------ the admin's player editor

    /**
     * The fields the admin's player editor adds (RealmForge 0.5, docs/RULESETS.md#fields-in-the-admins-player-editor): the
     * stand's street, the style, the day's hires and every cook's name, rate and hours, all kept in the vendor's `extra`.
     * The note and the labels are plain English, since a ruleset hook has no way to the language file. The count of cooks
     * comes before the cooks, so a cook the form removes is not edited in the same save.
     * @return list<array<string,mixed>>
     */
    public function editorFields(EmpireState $state, EditorContext $context): array
    {
        $c = $this->config['corner'];
        $v = $this->vendor($state);
        $fields = [
            ['name' => '', 'type' => 'note', 'group' => 'Stand', 'value' => '',
                'label' => 'Street 0 means no stand. Changing the street or the style here does not touch the cash.'],
            ['name' => 'street', 'label' => 'Street of the stand', 'type' => 'number', 'group' => 'Stand', 'min' => '0',
                'max' => (string)(int)$c['stand']['streets'], 'value' => (string)$v['street']],
            ['name' => 'style', 'label' => 'Style items owned', 'type' => 'number', 'group' => 'Stand', 'min' => '1',
                'max' => (string)count($this->styleItems()), 'value' => (string)$v['style']],
            ['name' => 'hires', 'label' => 'Cooks hired today', 'type' => 'number', 'group' => 'Cooks', 'min' => '0',
                'max' => (string)(int)$c['cooks']['hires_a_day'], 'value' => (string)$v['hires'],
                'note' => 'Set it to 0 to let the vendor hire again today.'],
            ['name' => 'cooks', 'label' => 'Number of cooks', 'type' => 'number', 'group' => 'Cooks', 'min' => '0',
                'max' => (string)(int)$c['cooks']['max'], 'value' => (string)count($v['cooks']),
                'note' => 'More cooks join at the middle rate and hours; fewer means the last ones are let go.'],
        ];
        $hours = array_map('intval', array_values($c['cooks']['hours']));
        foreach ($v['cooks'] as $i => $cook) {
            $n = $i + 1;
            $group = "Cook $n";
            $fields[] = ['name' => "cook_{$n}[name]", 'label' => 'Name', 'type' => 'text', 'group' => $group,
                'max_length' => self::NAME_LENGTH, 'value' => $cook['name']];
            $fields[] = ['name' => "cook_{$n}[rate]", 'label' => 'Rate an hour', 'type' => 'number', 'group' => $group,
                'min' => (string)(int)$c['cooks']['rate_bounds'][0], 'max' => (string)(int)$c['cooks']['rate_bounds'][1],
                'value' => (string)$cook['rate']];
            $fields[] = ['name' => "cook_{$n}[hours]", 'label' => 'Hours a day', 'type' => 'number', 'group' => $group,
                'min' => (string)min($hours), 'max' => (string)max($hours), 'value' => (string)$cook['hours']];
        }
        return $fields;
    }

    /**
     * Set one of the editor's fields. A new cook arrives without dice (see plainCook()).
     * @throws GameError bad_value, no_such_cook, unknown_field
     */
    public function editorSet(string $field, string|int|float|bool $value, EmpireState $state, EditorContext $context): EmpireState
    {
        $c = $this->config['corner'];
        $v = $this->vendor($state);
        $bad = static fn (): GameError => new GameError('bad_value', ['name' => $field]);
        if (preg_match('/^cook_(\d+)\[(name|rate|hours)\]$/', $field, $m) === 1) {
            $number = (int)$m[1];
            if ($number < 1 || $number > count($v['cooks'])) {
                throw new GameError('no_such_cook', ['number' => $number]);
            }
            if ($m[2] === 'name') {
                if (!is_string($value) || preg_match(self::NAME_PATTERN, $value) !== 1) {
                    throw $bad();
                }
                $v['cooks'][$number - 1]['name'] = $value;
            } else {
                $hours = array_map('intval', array_values($c['cooks']['hours']));
                [$low, $high] = $m[2] === 'rate' ? array_map('intval', $c['cooks']['rate_bounds']) : [min($hours), max($hours)];
                if (!is_numeric($value) || (int)$value < $low || (int)$value > $high) {
                    throw $bad();
                }
                $v['cooks'][$number - 1][$m[2]] = (int)$value;
            }
            return $this->put($state, $v);
        }
        $number = is_numeric($value) ? (int)$value : -1;
        switch ($field) {
            case 'street':
                if ($number < 0 || $number > (int)$c['stand']['streets']) {
                    throw $bad();
                }
                $v['street'] = $number;
                $v['at'] = $number > 0 ? $number : $v['at'];
                break;
            case 'style':
                if ($number < 1 || $number > count($this->styleItems())) {
                    throw $bad();
                }
                $v['style'] = $number;
                break;
            case 'hires':
                if ($number < 0 || $number > (int)$c['cooks']['hires_a_day']) {
                    throw $bad();
                }
                $v['hires'] = $number;
                break;
            case 'cooks':
                if ($number < 0 || $number > (int)$c['cooks']['max']) {
                    throw $bad();
                }
                $v['cooks'] = array_slice($v['cooks'], 0, $number);
                while (count($v['cooks']) < $number) {
                    $v['cooks'][] = $this->plainCook($v['cooks']);
                }
                break;
            default:
                return parent::editorSet($field, $value, $state, $context);
        }
        return $this->put($state, $v);
    }

    /**
     * A cook for the editor, with no dice: the middle of the rate, the lower middle of the hours the config lists, and the
     * first name in the list that none of the vendor's cooks has (the list again from the start when every name is taken).
     * @param list<array{name:string, rate:int, hours:int}> $cooks the cooks the vendor has now
     * @return array{name:string, rate:int, hours:int}
     */
    private function plainCook(array $cooks): array
    {
        $c = $this->config['corner']['cooks'];
        $names = array_values($c['names']);
        $free = array_values(array_diff($names, array_column($cooks, 'name')));
        $hours = array_values($c['hours']);
        return ['name' => $free[0] ?? $names[count($cooks) % count($names)],
            'rate' => intdiv((int)$c['rate'][0] + (int)$c['rate'][1], 2), 'hours' => (int)$hours[intdiv(count($hours) - 1, 2)]];
    }

    // ------------------------------------------------------------------ the config section's checks

    /** @return list<string> what is wrong with the `corner` section (and what ties it to the engine's sections) */
    public static function check(array $config): array
    {
        $c = $config['corner'] ?? null;
        if (!is_array($c)) {
            return ['corner must be a section with the vendors\' prices and chances'];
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
                $problems[] = "corner.$name must be a section";
                return [];
            }
            return $c[$name];
        };

        $s = $section('stand');
        if (!isset($s['price']) || !is_int($s['price']) || $s['price'] < 1) {
            $problems[] = 'corner.stand.price must be a whole number of 1 or more';
        }
        if (!isset($s['streets']) || !is_int($s['streets']) || $s['streets'] < 2 || $s['streets'] > 999) {
            $problems[] = 'corner.stand.streets must be a whole number from 2 to 999';
        } elseif (($config['ruleset_actions']['stand']['max_amount'] ?? null) !== $s['streets']) {
            $problems[] = 'ruleset_actions.stand.max_amount must equal corner.stand.streets';
        }
        if (!$share($s['refund'] ?? null)) {
            $problems[] = 'corner.stand.refund must be a number from 0 to 1';
        }
        if (!is_string($s['avenue'] ?? null) || preg_match('/^[A-Za-z][A-Za-z .\']{0,31}$/', $s['avenue']) !== 1) {
            $problems[] = 'corner.stand.avenue must be a name of 1 to 32 letters';
        }

        $st = $section('style');
        $items = $st['items'] ?? null;
        if (!is_array($items) || !array_is_list($items) || count($items) < 2 || count($items) > 50
            || array_filter($items, static fn (mixed $i): bool => !is_string($i) || preg_match(RulesetSchema::ITEM_KEY, $i) !== 1) !== []
            || count(array_unique($items)) !== count($items)) {
            $problems[] = 'corner.style.items must list 2 to 50 different keys';
            $items = [];
        }
        if (!isset($st['price']) || !is_int($st['price']) || $st['price'] < 1) {
            $problems[] = 'corner.style.price must be a whole number of 1 or more';
        }
        if (!isset($st['start']) || !is_int($st['start']) || $st['start'] < 1 || ($items !== [] && $st['start'] > count($items))) {
            $problems[] = 'corner.style.start must be a whole number from 1 to the number of items';
        }

        $p = $section('permits');
        if (!isset($p['price']) || !is_int($p['price']) || $p['price'] < 1) {
            $problems[] = 'corner.permits.price must be a whole number of 1 or more';
        }

        $problems = [...$problems, ...self::checkCooks($config, $section('cooks'), $num, $int, $pair)];

        $j = $section('join');
        foreach (['base', 'style', 'street'] as $k) {
            if (!$num($j[$k] ?? null) || $j[$k] < 0) {
                $problems[] = "corner.join.$k must be a number of 0 or more";
            }
        }
        if (!$share($j['max'] ?? null, true)) {
            $problems[] = 'corner.join.max must be a number above 0, at most 1';
        }

        $n = $section('night');
        if (!$pair($n['earn'] ?? null, static fn (mixed $v): bool => $num($v) && $v > 0)) {
            $problems[] = 'corner.night.earn must be [lowest, highest], numbers above 0';
        }
        if (!$pair($n['odd_jobs'] ?? null, static fn (mixed $v): bool => is_int($v) && $v >= 0)) {
            $problems[] = 'corner.night.odd_jobs must be [lowest, highest], whole numbers of 0 or more';
        }

        $problems = [...$problems, ...self::checkRivals($config, $section('theft'), $section('poach'), $section('bribe'),
            $section('police'), $section('sabotage'), $num, $int, $share, $pair)];

        $d = $section('diner');
        if (!isset($d['price']) || !is_int($d['price']) || $d['price'] < 1) {
            $problems[] = 'corner.diner.price must be a whole number of 1 or more';
        }
        $b = $section('broke');
        if (!isset($b['cash']) || !is_int($b['cash']) || $b['cash'] < 0) {
            $problems[] = 'corner.broke.cash must be a whole number of 0 or more';
        }

        foreach (['stand', 'style', 'permits', 'hire', 'release', 'theft', 'poach', 'bribe', 'police', 'sabotage', 'lookup', 'dine'] as $action) {
            if (!isset($config['ruleset_actions'][$action])) {
                $problems[] = "ruleset_actions.$action is missing";
            }
        }
        foreach (['cash', 'permits'] as $resource) {
            if (!isset($config['resources'][$resource])) {
                $problems[] = "resources.$resource is missing";
            }
        }
        return $problems;
    }

    /**
     * @param array<string,mixed> $config @param array<string,mixed> $k the `cooks` section
     * @return list<string>
     */
    private static function checkCooks(array $config, array $k, callable $num, callable $int, callable $pair): array
    {
        $problems = [];
        if (!$int($k['max'] ?? null, 1) || $k['max'] > 99) {
            $problems[] = 'corner.cooks.max must be a whole number from 1 to 99';
        } else {
            // the `release` and `bribe` actions name a cook by number, one item for each cook that may be hired
            $want = array_map(static fn (int $i): string => "cook_$i", range(1, $k['max']));
            foreach (['release', 'bribe'] as $action) {
                if (($config['ruleset_actions'][$action]['items'] ?? null) !== $want) {
                    $problems[] = "ruleset_actions.$action.items must be cook_1 to cook_{$k['max']}, one for each cook a vendor may have";
                }
            }
        }
        if (!$int($k['hires_a_day'] ?? null, 1)) {
            $problems[] = 'corner.cooks.hires_a_day must be a whole number of 1 or more';
        }
        if (!$pair($k['rate'] ?? null, static fn (mixed $v): bool => is_int($v) && $v >= 1)) {
            $problems[] = 'corner.cooks.rate must be [lowest, highest], whole numbers of 1 or more';
        }
        $hours = $k['hours'] ?? null;
        if (!is_array($hours) || !array_is_list($hours) || $hours === []
            || array_filter($hours, static fn (mixed $h): bool => !is_int($h) || $h < 1 || $h > 24) !== []) {
            $problems[] = 'corner.cooks.hours must list the hours a cook may work, whole numbers from 1 to 24';
        }
        if (!$num($k['drift'] ?? null) || $k['drift'] < 0 || $k['drift'] >= 1) {
            $problems[] = 'corner.cooks.drift must be a number from 0 up to, not including, 1';
        }
        $bounds = $k['rate_bounds'] ?? null;
        if (!$pair($bounds, static fn (mixed $v): bool => is_int($v) && $v >= 1)) {
            $problems[] = 'corner.cooks.rate_bounds must be [lowest, highest], whole numbers of 1 or more';
        } elseif ($pair($k['rate'] ?? null, static fn (mixed $v): bool => is_int($v)) && ($k['rate'][0] < $bounds[0] || $k['rate'][1] > $bounds[1])) {
            $problems[] = 'corner.cooks.rate_bounds must hold the rate a new cook asks';
        }
        $names = $k['names'] ?? null;
        if (!is_array($names) || !array_is_list($names) || $names === []
            || array_filter($names, static fn (mixed $n): bool => !is_string($n) || preg_match(self::NAME_PATTERN, $n) !== 1) !== []) {
            $problems[] = 'corner.cooks.names must list first names of letters';
        }
        return $problems;
    }

    /**
     * @param array<string,mixed> $config @param array<string,mixed> $theft @param array<string,mixed> $poach
     * @param array<string,mixed> $bribe @param array<string,mixed> $police @param array<string,mixed> $sabotage
     * @return list<string>
     */
    private static function checkRivals(array $config, array $theft, array $poach, array $bribe, array $police, array $sabotage,
        callable $num, callable $int, callable $share, callable $pair): array
    {
        $problems = [];
        $sum = 0.0;
        foreach (['take', 'nothing', 'noticed'] as $k) {
            if (!$share($theft[$k] ?? null)) {
                $problems[] = "corner.theft.$k must be a number from 0 to 1";
            } else {
                $sum += $theft[$k];
            }
        }
        if ($sum > 1) {
            $problems[] = 'corner.theft: take, nothing and noticed must add up to at most 1 (the rest are caught)';
        }
        if (!$pair($theft['share'] ?? null, static fn (mixed $v): bool => $num($v) && $v > 0 && $v <= 1)) {
            $problems[] = 'corner.theft.share must be [lowest, highest], numbers above 0, at most 1';
        }

        foreach (['base', 'style', 'street'] as $k) {
            if (!$num($poach[$k] ?? null)) {
                $problems[] = "corner.poach.$k must be a number";
            }
        }
        foreach (['min', 'max'] as $k) {
            if (!$share($poach[$k] ?? null, true)) {
                $problems[] = "corner.poach.$k must be a number above 0, at most 1";
            }
        }
        if ($num($poach['min'] ?? null) && $num($poach['max'] ?? null) && $poach['min'] > $poach['max']) {
            $problems[] = 'corner.poach.min must not be above max';
        }

        if (!$pair([$bribe['min'] ?? null, $bribe['max'] ?? null], static fn (mixed $v): bool => is_int($v) && $v >= 1)) {
            $problems[] = 'corner.bribe.min and max must be whole numbers of 1 or more, min not above max';
        } elseif (($config['ruleset_actions']['bribe']['cost']['cash'] ?? null) !== $bribe['max']
            || count($config['ruleset_actions']['bribe']['cost'] ?? []) !== 1) {
            $problems[] = 'ruleset_actions.bribe.cost must be cash equal to corner.bribe.max, the deposit the order takes';
        }
        if (($config['ruleset_actions']['bribe']['queue'] ?? null) !== 'nightly') {
            $problems[] = 'ruleset_actions.bribe.queue must be nightly: the inspector calls overnight';
        }

        if (!$share($police['chance'] ?? null)) {
            $problems[] = 'corner.police.chance must be a number from 0 to 1';
        }
        if (!$share($police['fine'] ?? null, true)) {
            $problems[] = 'corner.police.fine must be a number above 0, at most 1';
        }
        if (!$int($police['least'] ?? null, 0)) {
            $problems[] = 'corner.police.least must be a whole number of 0 or more';
        }

        $works = $sabotage['works'] ?? null;
        $fizzles = $sabotage['fizzles'] ?? null;
        if (!$share($works) || !$share($fizzles) || $works + $fizzles > 1) {
            $problems[] = 'corner.sabotage.works and fizzles must be numbers from 0 to 1 adding up to at most 1 (the rest backfire)';
        }
        if (!$share($sabotage['poor'] ?? null, true)) {
            $problems[] = 'corner.sabotage.poor must be a number above 0, at most 1';
        }
        if (!is_int($sabotage['hours'] ?? null) || $sabotage['hours'] < 1 || $sabotage['hours'] > 720) {
            $problems[] = 'corner.sabotage.hours must be a whole number from 1 to 720';
        }
        return $problems;
    }
}
