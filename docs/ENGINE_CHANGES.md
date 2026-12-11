# Engine changes the add-ons need

The packages here run on [RealmForge](https://github.com/Dragonsys/realmforge), and some of them need changes in the
engine itself. This page records each change, why it is needed, and which package waits on it, so the engine's own
work can pick them up. A change leaves this page once it is in a RealmForge release; a package that needs it then
raises its `engine` range.

Last checked against RealmForge's `feature/ruleset-addons` branch (Dragonsys/realmforge#32), on 2026-12-11.

| # | Change | Needed by | Blocks |
|---|--------|-----------|--------|
| 1 | [A battle hook for rulesets](#1-a-battle-hook-for-rulesets) | `baronies`, `sovereign` | Guerrilla and nuclear strikes |
| 2 | [The new ruleset keys in the engine's docs and code](#2-the-new-ruleset-keys) | all rulesets | Nothing; the docs are wrong until then |
| 3 | [A README in every engine package](#3-a-readme-in-every-engine-package) | `demo`, `chronicle` | Nothing |
| 4 | [Document a ruleset's own config sections](#4-a-rulesets-own-config-sections) | `baronies` | Nothing; it works today, undocumented |
| 5 | [PHP 8.4 on the test site](#5-php-84-on-the-test-site) | every package | Reviewing any ruleset on the test site |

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

**Until then.** `baronies` ships assaults and raids only; its README lists guerrilla and nuclear strikes as still to
come.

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

**Why.** `baronies` keeps the numbers of its region bonuses in a config section of its own, `region_bonuses`, which
its class (`src/BaronyRuleset.php`) checks. This works because `RulesetSchema::validate()` ignores top-level
sections it doesn't know. Nothing says so, so a later, stricter schema could refuse the package.

**What to change.** In `docs/RULESETS.md` ("Own rules"), say that a ruleset with a class may add config sections of
its own, that its class checks them (throwing `InvalidRulesetException` with a path for each problem), and that the
engine leaves unknown top-level sections alone. A test in `RulesetSchemaTest` should keep that true.

## 5. PHP 8.4 on the test site

Not an engine change, but it blocks reviewing every package. The test site, http://192.168.1.10/rf/, answers 503
with "RealmForge requires PHP 8.4 or newer; this is PHP 8.3.37". The NAS's web server needs PHP 8.4 for that site
before a ruleset can be played there.
