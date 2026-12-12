# Engine changes the add-ons need

The packages here run on [RealmForge](https://github.com/Dragonsys/realmforge), and some of them need changes in the
engine itself. This page records each change, why it is needed, and which package waits on it, so the engine's own
work can pick them up. A change leaves this page once it is in a RealmForge release; a package that needs it then
raises its `engine` range.

Last checked against RealmForge's `feature/ruleset-addons` branch (Dragonsys/realmforge#32), on 2026-12-11.

| # | Change | Needed by | Blocks |
|---|--------|-----------|--------|
| 1 | [A battle hook for rulesets](#1-a-battle-hook-for-rulesets) | `baronies`, `sovereign` | Guerrilla strikes and missiles |
| 2 | [The new ruleset keys in the engine's docs and code](#2-the-new-ruleset-keys) | all rulesets | Nothing; the docs are wrong until then |
| 3 | [A README in every engine package](#3-a-readme-in-every-engine-package) | `demo`, `chronicle` | Nothing |
| 4 | [Document a ruleset's own config sections](#4-a-rulesets-own-config-sections) | `baronies` | Nothing; it works today, undocumented |
| 5 | [Production a player divides](#5-production-a-player-divides) | `baronies` | Foundries with a mix each baron sets |
| 6 | [Battles that end at a loss threshold](#6-battles-that-end-at-a-loss-threshold) | `baronies` | The attack styles as the original plays them |
| 7 | [Changing a region's type](#7-changing-a-regions-type) | `baronies` | Waste land and its clean-up; choosing what captured land becomes |
| 8 | [Hooks for output and spending](#8-hooks-for-output-and-spending) | `baronies` | Paid support and morale; rivers and sun flats that change from year to year |
| 9 | [Raiders, a bank and a shared tax](#9-raiders-a-bank-and-a-shared-tax) | `baronies`, `sovereign` | Raider gangs, bank interest and investments, a planetary tax |

## 1. A battle hook for rulesets

**Why.** Some attacks can't be described by an attack type's settings (`attackers`, `defenders`, `bonus`, `takes`,
`share`):

- a **guerrilla** strike, whose damage grows with the size of the target's army, so a small barony can hurt a large
  one (`baronies`, and later `sovereign`);
- a **nuclear** strike, which destroys the target's land and people rather than taking them, and puts sanctions on the
  attacker (`baronies`; `sovereign` has nuclear and chemical strikes that anger an overseer who cuts the attacker's
  funds).

RealmForge's plan says these are "left to the rulesets that need them, as ConfigRuleset subclasses", but a subclass
has nothing to override. `Engine\Battle::fight()` works out the battle from `attackTypes()`, `combat()`, `units()`
and the `attack` and `defence` modifiers; `CombatService::take()` applies the gains. `RulesetInterface` has no method
either of them asks about a battle.

**What I need.** Two hooks on `RulesetInterface`, implemented in `ConfigRuleset` to change nothing:

- `attackPower(string $type, float $power, EmpireState $attacker, EmpireState $defender): float`: called each round
  on the attack's power, so a guerrilla strike can scale it by the defender's army.
- `battleOutcome(string $type, array $result, EmpireState $attacker, EmpireState $defender): array`: called after the
  battle and before the gains apply. It returns what the attack does: the gains as now, or land, people and resources
  destroyed rather than taken, plus timed effects (`empire_effects`) on either side, such as sanctions on the
  attacker's income.

**Until then.** `baronies` ships assaults, lightning strikes and sieges only; its README lists guerrilla strikes and missiles
(nuclear, chemical and biological) as still to come.

## 2. The new ruleset keys

**Why.** On 2026-12-11 I renamed the rulesets after their own games rather than the games they are based on
(Dragonsys/rf-modules#2): `barren` → `baronies`, `falcon` → `glassfalcon`, `solar` → `sovereign`, `arcadia` →
`shires`, `corner` → `cornerkings`. The engine's docs and a few comments still use the old keys.

**What to change.**

- `CLAUDE.md` and `README.md`: the ruleset tables.
- `docs/RULESETS.md`: the list of game rulesets in the add-ons repository.
- `docs/REALMFORGE_PLAN.md`: the "Ruleset: <key>" headings, the add-ons section, the turn models ("DailyTurns
  (barren, falcon)" and the rest), the shared systems, the build phases (phase 9 is `baronies`) and the open
  questions.
- `src/Engine/EmpireFamily.php`: the class comment listing the add-ons.
- `src/Rulesets/RulesetSchema.php`, `tests/rulesets/bare.php` and `tests/php/RulesetSchemaTest.php`: the comments and
  the message that name `corner`.
- Optional: `tests/php/CoreUnitTest.php` and `tests/php/DatabaseTest.php` use `falcon` and `solar` as sample keys.
- `docs/CHANGELOG.md` keeps its history as written.
- Still to decide: the key for Seventh Day (`seventh`), which is not in this repository yet.

## 3. A README in every engine package

**Why.** Every ruleset and module here has its own `README.md` (what it is, its state, the engine versions it needs,
how to install it, its files, its license). The packages that ship with the engine should follow the same rule.

**What to change.**

- Add `rulesets/demo/README.md` and `modules/chronicle/README.md`.
- `docs/RULESETS.md` ("A ruleset's package") and `docs/MODULES.md` ("A module's folder"): list `README.md`.
- The tested-version entries hash every file, so re-run `scripts/ruleset_hashes.php rulesets/demo` and the module
  hashes, and update `config/rulesets.php` and `config/modules.php`.

## 4. A ruleset's own config sections

**Why.** `baronies` keeps the numbers of its own rules in config sections of its own (`region_bonuses`, `tech`,
`support_output`, `tax_drag`), which its class (`src/BaronyRuleset.php`) checks. This works because `RulesetSchema::validate()` ignores top-level
sections it doesn't know. Nothing says so, so a later, stricter schema could refuse the package.

**What to change.** In `docs/RULESETS.md` ("Own rules"), say that a ruleset with a class may add config sections of
its own, that its class checks them (throwing `InvalidRulesetException` with a path for each problem), and that the
engine leaves unknown top-level sections alone. A test in `RulesetSchemaTest` should keep that true.

## 5. Production a player divides

**Why.** In `baronies` a foundry region builds troops, and each baron decides what share of the foundries' work goes
to each kind of troop, the rest making gold. A land type's `produces` is fixed for everyone today, so `baronies` ships
a fixed split plus one action a turn that triples one kind.

**What I need.** An empire-level setting the player changes on a page, like the tax rate: a share per target for a
land type (or building), checked to add up to at most 100%, that `produce()` applies. Config: a `mix` on the land
type naming the targets it may make and the default shares.

## 6. Battles that end at a loss threshold

**Why.** The original's three attack styles differ by when a side gives up: a normal attack fights until either side
has lost 15%, a quick strike retreats at 8%, an extended battle fights on to 20%. `Engine\Battle` always fights
`combat.rounds` rounds at `combat.loss_rate`.

**What I need.** An optional `retreat` share on an attack type (and in `combat`): the battle stops once either side's
losses reach it, and the side that stopped short of winning is the loser. Without it, battles work as now.

## 7. Changing a region's type

**Why.** Two things in `baronies` turn land of one type into another: a nuclear hit leaves waste land, which costs
upkeep until a baron pays to clean it back into usable land (a share of it each turn); and land taken in battle is
re-settled, each region becoming the type its new owner picks. The engine has no way to change land from one type to
another, and captured land keeps the target's types.

**What I need.** An action effect `convert` (`from`, `to` or the player's choice, `share` or `acres`, a `cost`), and an
option on an attack type for captured land to arrive as a type the attacker picks.

## 8. Hooks for output and spending

**Why.** `baronies` overrides `ConfigRuleset::produce()` to scale a land type's output by popular support (salt coasts
earn from visitors, who stay away when the barony riots). It copies the engine's production loop to do so, which
breaks if that loop changes. Rivers that bring gold some years and food in others, and sun flats that swing with the
weather, also need output that changes per land type from turn to turn, which needs a random number the tick can use
(`TickContext` has none). And the original lets a baron pay gold to lift support or the army's morale.

**What I need.**

- `landOutput(EmpireState $s, string $landType, array $produces, TickContext $c): array` on `ConfigRuleset`, called
  by `produce()` for each land type, returning what that land type makes this turn; the default returns `$produces`.
- A seeded random source on `TickContext`, so tests stay repeatable.
- An action that costs resources instead of (or as well as) turns and moves the unrest ladder a step, or lifts a
  morale modifier for a while.

## 9. Raiders, a bank and a shared tax

**Why.** The original has raider gangs that steal equipment and can be raided for equipment and land, a bank whose
savings and investments pay interest every ten days, and a planetary tax that every baron pays and that is shared
back out each day so that sizes even out. `sovereign`'s original has the same kind of bank and pirates.

**What I need.** Neutral raider camps the engine runs (targets with an army and loot, refilled daily, which also
strike at random), a bank module (savings and an investment rate that can float, interest on a schedule), and a daily
tax pooled across the round and paid back out.
