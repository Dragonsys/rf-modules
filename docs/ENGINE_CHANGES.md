# Engine changes the add-ons need

The packages here run on [RealmForge](https://github.com/Dragonsys/realmforge), and some of them need changes in the
engine itself. This page records each change, why it is needed, and which package waits on it, so the engine's own
work can pick them up. A change leaves this page once it is in a RealmForge release; a package that needs it then
raises its `engine` range.

Last checked on 2026-12-15 against RealmForge's `dev` branch at 0.4.0-dev (0eeb535), with the 0.4.0 plan's parts 1 to
5 built ([#146](https://github.com/Dragonsys/realmforge/pull/146), [#147](https://github.com/Dragonsys/realmforge/pull/147);
part 3 in [#150](https://github.com/Dragonsys/realmforge/pull/150), [#152](https://github.com/Dragonsys/realmforge/pull/152)
and [#155](https://github.com/Dragonsys/realmforge/pull/155); part 4 in [#156](https://github.com/Dragonsys/realmforge/pull/156)
and [#157](https://github.com/Dragonsys/realmforge/pull/157); part 5 in [#158](https://github.com/Dragonsys/realmforge/pull/158)
and [#159](https://github.com/Dragonsys/realmforge/pull/159)), and the rest of the plan (`docs/ENGINE_PLAN.md` in
RealmForge, [#139](https://github.com/Dragonsys/realmforge/pull/139) and
[#145](https://github.com/Dragonsys/realmforge/pull/145)). The list
covers the whole empire family: `baronies`, `glassfalcon`, `sovereign`, `shires`, and the optional `cornerkings` and
`seventh`. For each ruleset I went back over my notes from playing its original, the original's manuals and help
text, and my screenshots of it (spec work under RealmForge's `docs/CLEAN_ROOM.md`: mechanics and numbers only, no
names, text or data). Where two rulesets need the same thing, it is written once, as a general feature.

Item 30 was checked again on 2026-12-21 against RealmForge's `dev` branch at 0.6.0-dev (24df60e). Items 8, 13, 14, 16, 17, 18, 20
and 24 were checked for `shires` on 2026-12-22 against `dev` at 0.7.0-dev (bd68aaf), whose engine code is 0.6.0's.

Items 32 to 41 were added on 2026-12-16. They are the map gaps that the ideas in [RULESET_IDEAS.md](RULESET_IDEAS.md) (a
LORD II-style explorer, Worldkampf '72, Dunewalker) run into, checked against the 0.5.0 plan's map (batches 3 and 4 in
RealmForge's `docs/ENGINE_PLAN.md`) and the Saga plan's `MapService`. The 0.5.0 map is core and family-neutral (grid,
hex or graph; places and occupants; limits of 2,500 cells, 500 places and 5,000 occupants), and Saga plans its own
`MapService` for grid maps. Each item says which of the two it probably belongs to.

**Required** means the ruleset can't play like its original without it; **optional** means it adds fidelity or
flavour and the ruleset can ship without it. Each open item ends with where the engine's plan puts it, under the
plan's own names, and what a ruleset needs that the plan leaves out.

## Contents

| # | Change | Needed by | Blocks | Engine plan |
|---|--------|-----------|--------|-------------|
| 12 | [A daily clock of minutes](#12-a-daily-clock-of-minutes) | `cornerkings` | The whole game's pace | Built in dev for 0.4.0, [#146](https://github.com/Dragonsys/realmforge/pull/146) |
| 25 | [Rounds that players end](#25-rounds-that-players-end) | `cornerkings`, `seventh` | Buying the diner; the last god standing and the final battle | Built in dev for 0.4.0, [#150](https://github.com/Dragonsys/realmforge/pull/150) |
| 26 | [Defeat, death, abdication and idle empires](#26-defeat-death-abdication-and-idle-empires) | `seventh`, `baronies`, `shires`, `glassfalcon` | Banishing and killing gods, dead baronies, starting over | Built in dev for 0.4.0, [#147](https://github.com/Dragonsys/realmforge/pull/147) |
| 27 | [Offers a player answers, and random events](#27-offers-a-player-answers-and-random-events) | `sovereign`, `glassfalcon` (optional) | Black-market superweapons, mercenary offers, yearly events | Built in dev for 0.4.0, [#156](https://github.com/Dragonsys/realmforge/pull/156) and [#157](https://github.com/Dragonsys/realmforge/pull/157) |
| 29 | [Modules that change an empire](#29-modules-that-change-an-empire) | `cornerkings`, `sovereign`, `baronies` | A casino, a lottery, a bank as a module | Built in dev for 0.4.0, [#158](https://github.com/Dragonsys/realmforge/pull/158) and [#159](https://github.com/Dragonsys/realmforge/pull/159) |
| 30 | [Group attacks and nations](#30-group-attacks-and-nations) | `shires`, `glassfalcon`, `baronies` (optional) | Joint attacks; nations with an elected leader; league play between servers | Built in dev for 0.6.0, [#229](https://github.com/Dragonsys/realmforge/issues/229) and [#228](https://github.com/Dragonsys/realmforge/issues/228); play between servers later |
| 31 | [Smaller things](#31-smaller-things) | several (optional) | Convenience and flavour | Later, each when its code is touched |
| 32 | [Map size](#32-map-size) | LORD II-style explorer, Worldkampf '72, Vampires! The Dark Alleyway | Worlds of more than 2,500 cells | Not planned: 0.5.0 limits a map to 2,500 cells |
| 33 | [Several maps per round, with warps](#33-several-maps-per-round-with-warps) | LORD II-style explorer | A world of linked screens | Not planned: one map per round |
| 34 | [Terrain movement costs and roads](#34-terrain-movement-costs-and-roads) | Worldkampf '72, LORD II-style explorer | Marching speed by terrain; water and walls | Partly: batch 4 has one cost per step and `travelMinutes()` |
| 35 | [Many positions per player](#35-many-positions-per-player) | Worldkampf '72 | Several towns and armies | Not planned: an empire is one place |
| 36 | [Owned tiles](#36-owned-tiles) | Worldkampf '72 | Claiming land tile by tile | Not planned: land is a number |
| 37 | [Battles over time](#37-battles-over-time) | Worldkampf '72 | Volleys while both sides stay on a tile | Not planned: a battle is settled at once |
| 38 | [Cells with contents](#38-cells-with-contents) | LORD II-style explorer, Vampires! The Dark Alleyway | Terrain per cell, hotspots, safe areas | Partly: generated terrain weights; nothing per cell |
| 39 | [Seeing other players on the map](#39-seeing-other-players-on-the-map) | LORD II-style explorer, Vampires! The Dark Alleyway | Who is on your screen | Partly: occupants are empires, camps and items |
| 40 | [Games that score against each other](#40-games-that-score-against-each-other) | MetalDerby and DBWorld (a game war) | Two games on one server | Not planned; likely a non-goal |
| 41 | [Things that move on the map by themselves](#41-things-that-move-on-the-map-by-themselves) | Dunewalker | Caravans and raider bands that travel; weather | Not planned: occupants stand still |

Items 1-11, 13-24 and 28 are done: see [Done in RealmForge releases](#done-in-realmforge-releases).
[What each ruleset does itself](#what-each-ruleset-does-itself) lists what the rulesets build in their own classes, so
the engine doesn't need to; [A suggested order](#a-suggested-order) says what each ruleset still waits on.

## 12. A daily clock of minutes

*Required for `cornerkings`.* **Why.** A vendor's day runs on a clock from about 1 PM to about 10 PM (about 540
minutes). Actions cost minutes: 5 to look or walk, 5 a casino game, 25 for permits, 35 for a theft, 40 for a police
tip, 40-50 to ask a cook, 65 to sabotage, 80 to set up a stand. At nightfall the vendor is done until tomorrow, and
unused minutes are not kept. In DailyTurns turns trickle in and every turn spent runs `tick()`, so the economy would
run on every minute.

**What I need.** A `DailyClock` turn model, or new pace options on DailyTurns: `refill: daily` at a `reset_hour` (the
whole amount at once, nothing banked), `tick_on_spend: false` (the economy runs in item 11's nightly run instead),
costs as a fixed number or a range, a clock display (start time plus minutes used), and a "come back tomorrow" page
once the minutes are gone. The same shape suits Saga's daily fights.

**In the 0.4.0 plan** (part 1, [#134](https://github.com/Dragonsys/realmforge/issues/134)): pace options on DailyTurns,
not a new turn model. A `pace.clock` section: `refill_hour` (when the day's turns arrive), `bank: false` (nothing
kept, the day is exactly `turns_per_day`), `tick: false` (no economy tick on spending; it runs in the nightly run, so
`nightly.hour` is needed), `unit: minutes` (costs and what is left shown as hours and minutes) and `shows_from` (the
story time the day starts at). An attack type's, op's or ruleset action's `turns` may be a number or `[low, high]`.
The empire page shows used and left today and the time to the next refill. Nothing left out: the refill time on the
empire page does what my "come back tomorrow" page would.

**Built in RealmForge's dev branch** ([#146](https://github.com/Dragonsys/realmforge/pull/146)), so it leaves this
page with the 0.4.0 release. `pace.clock` is documented in RealmForge's `docs/RULESETS.md` ("The daily clock"). With
it, DailyTurns plays turns that would be lost with the ruleset's `autoAction()`, which `shires`' unplayed days needed.

## 25. Rounds that players end

*Required.* **Why.**

- `cornerkings`: a vendor wins by holding about $5,000,000, owning the top style item, having no cooks and eating at
  the diner; the owner sells, everyone is told, and the round ends then, with that vendor first whatever the rankings
  say. The original resets monthly.
- `seventh`: the last god with followers wins. When two remain, a final battle runs for some days, both sides losing
  followers each day weighted by followers, respect and best miracle; joining closes when few gods remain, and late
  joiners start small.

`RoundService::end()` is reached only by time or by the admin, and ranks by score.

**What I need.** `endRound($winner, $reason)` from an action result (item 10), ending the round in the same
transaction, putting the winner first in the standings and the Hall of Fame with the reason, and telling every player;
a round hook that runs when N or fewer active empires remain, which can start a final phase with its own daily step;
a setting that closes joining below N empires, with start values for late joiners; optional rounds that end on a set
day of each month.

**In the 0.4.0 plan** (part 3, [#136](https://github.com/Dragonsys/realmforge/issues/136)):
`ActionResult::endRound(?int $winner, string $reason)` (also `end_round` on a `daily()` item or an outcome), which
closes the round at once and puts the winner first in the standings and in the Hall of Fame (category `winner`);
`round.end.remaining` with a hook `fewRemain(array $live, World $world, Random $random)` that may end the round or
start a final phase, which ends it later from `daily()`; `round.join.close_below` and `round.join.close_days_left`;
`round.ends_on_day` with `round.min_days`. Round modifiers, goals, seasons and tournaments came in the same part
([#152](https://github.com/Dragonsys/realmforge/pull/152) and [#155](https://github.com/Dragonsys/realmforge/pull/155)).

**Added to the plan since** ([#144](https://github.com/Dragonsys/realmforge/issues/144)):

- **Start values for late joiners** (`seventh`: a god founded late in the round starts small): `round.join.late`
  (`after_day`, and a `scale` per resource, unit or building with a `floor`), and a hook `lateStart(EmpireState $s,
  int $day)` run after `newEmpire()`.
- **Telling every player** that the round has ended: a `round_ended` notice to every player, however the round ends.

**Built in RealmForge's dev branch** ([#150](https://github.com/Dragonsys/realmforge/pull/150)), so it leaves this
page with the 0.4.0 release; the `round` section and the hooks `fewRemain()` and `lateStart()` are documented in
RealmForge's `docs/RULESETS.md` ("Rounds that end from play"). `cornerkings` (buying the diner) and `seventh` (the last
god standing, the final battle, joining closed and late gods starting small) will use it when they are built.

## 26. Defeat, death, abdication and idle empires

*Required for `seventh`, optional for the others.* **Why.**

- `seventh` (from my play): a god a miracle takes to 0 followers is killed by the caster; at its next login it may
  start again with 100 followers (keeping energy, miracles and enemy, with respect down to 1) or wait for the reset. A
  god whose banishment fails is banished to Hell instead: it drops out of the lists of faiths and of banish targets,
  and comes back at its next login with about 1,000 followers and respect down to 1. Nothing told the winner.
- `baronies`: an empire with no army that loses an attack gives up all its land and what is left of its military,
  and is marked dead in the scores; abdicating lets a baron start again the next day.
- `shires` and `glassfalcon`: abdicating and starting over, and idle counties deleted after 7 days.

**What I need.** Empire states beyond alive: `dead` and a ruleset-named `out` (in Hell), each hidden from target lists
and shown in the scores, with a ruleset hook that decides what the empire comes back with and when; a restart in the
same round (abdicate, or come back after death) with a ruleset-set start; an idle-deletion task with a configurable
number of days; and notices to the empires involved.

**In the 0.4.0 plan** (part 2, [#135](https://github.com/Dragonsys/realmforge/issues/135)): `empires.status` with the
states `dead` and `out` (named by the ruleset as `status.out`); a `defeat` section (`defeat.when` conditions on land,
population, score, a resource, unit or building), a hook `defeated(EmpireState $s)`, and `defeat => [side, state,
reason]` on an action, battle or op outcome for a kill; an `out` empire returns through an action result's `restore`
flag. A fall posts the news `empire_fell` and fires the module hook `empire.defeated`. `defeat.restart` (`allowed`,
`max`, `cooldown_hours`, `keeps`, `protection`) with a hook `restartState(EmpireState $old, array $choices, int
$restarts)`; `defeat.abdicate`; `defeat.idle_days` with `defeat.idle_action` (`dead` or `delete`). `seventh`'s return
from Hell becomes a ruleset action with `restore`, and its killed god's restart keeps energy, miracles and enemy
through `restartState()`; `baronies`' "start again the next day" is `cooldown_hours: 24`.

**Added to the plan since** ([#144](https://github.com/Dragonsys/realmforge/issues/144)): a private `you_fell` notice
to the empire that fell, saying who brought it down, why, and whether and when it may start again.

**Built in RealmForge's dev branch** ([#147](https://github.com/Dragonsys/realmforge/pull/147)), so it leaves this
page with the 0.4.0 release; the `defeat` section is documented in RealmForge's `docs/RULESETS.md` ("Defeat and
starting over"). `baronies` (overrun, abdicating, starting again the next day), `shires` and `glassfalcon`
(abdicating, starting over, idle empires cleared after 7 days) use it; `seventh` will when it is built.

## 27. Offers a player answers, and random events

*Optional.* **Why.** `sovereign`: agents (with more agents than planets) sometimes find a black-market superweapon
for sale, and travelling traders offer goods. `glassfalcon`: random events for the whole round once a game year, and
per-empire offers to accept or decline, such as cheap mercenaries.

**What I need.** A pending offer the tick, the daily run or a task posts to an empire, with a price and an expiry,
accepted on a page (paying) or left to lapse; and a hook for round-wide events once a game year.

**In the 0.4.0 plan** (part 4, [#137](https://github.com/Dragonsys/realmforge/issues/137)): two shared features. An
`offers` section (kind => `price`, `gives`, `hours`, `max_open`, `chance`), offers posted by the daily roll,
`ActionResult::offer()`, an event or the hook `offersFor(World $world, array $empires, Random $random)`, and an Offers
tab to accept or decline. An `events` section (`year_days`, `per_year`, `list` with `weight`, `scope` and what each
gives or takes), with `hook: true` events handed to `worldEvent(string $key, World $world, array $empires, Random
$random)`. `sovereign`'s black-market superweapon for empires with more agents than planets is an `offersFor()` hook;
`glassfalcon`'s yearly events are an `events` section with `year_days` to match its calendar. Nothing left out.

**Built in RealmForge's dev branch** (offers in [#156](https://github.com/Dragonsys/realmforge/pull/156), round-wide
events in [#157](https://github.com/Dragonsys/realmforge/pull/157)), so it leaves this page with the 0.4.0 release; the
`offers` and `events` sections and the hooks `offersFor()` and `worldEvent()` are documented in RealmForge's
`docs/RULESETS.md`. `sovereign` uses offers for its passing freighters and, through `offersFor()`, for its black-market
bombs. `glassfalcon` uses offers for its passing sellswords; its yearly events are not written yet.

## 29. Modules that change an empire

*Built for `cornerkings`' casino and the lotteries; optional for the others.* **Why.** `cornerkings` has six casino games
(blackjack, dice blackjack, craps, roulette with eight bet types paying 1:1 to 36:1 where 0 and 00 always lose, slots,
and a push-your-luck dice duel), the top bet cash ÷ 40, 5 minutes a game, cash only, closed to a broke player. They
would make a good shared `casino` module, also usable by a Saga inn. `sovereign` has a pick-five lottery and a daily
jackpot (growing by less than each ticket costs, the overseer paying 12% of the prize). (`baronies` has its bank in the
engine's own `bank` section, so it needs no module.)
Today modules write only their own tables and have no turn-end or daily hook points, so they can't take
or pay a bet.

**What I need.** A host API a module calls: the stake resource, the bet cap, the turn or minute cost and whether the
player may play now (each with a ruleset filter); `settle($empireId, $stake, $payout)` inside the empire's
transaction; server-side state between moves (blackjack hits and stands); the random source; a log; and module hook
points `empire.turn_ended` and `round.daily`.

**In the 0.4.0 plan** (part 5, [#138](https://github.com/Dragonsys/realmforge/issues/138)): module API 2.
`$this->module->host()->play(int $userId, string $kind, callable $move, array $options)` runs a move in one
transaction, with a `turns` cost (a number or a range) and a `stake`. `Play` gives `stake()`, `resource()`,
`balance()`, `random()`, `state()` and `keep()` (a `module_state` table, kept between moves), and `settle(int $net,
array $notice)`, the one way to pay or take. Limits sit in the ruleset's `modules` section (`resource`, `max_stake`,
`max_stake_share`, `daily`, `turns`, `allow`), with the refusals `module_off`, `stake_too_high` and `daily_limit`. New
hook points: `empire.turn_ended` (each turn, economy tick, calendar slot or nightly step, with an `EmpireChange`) and
`round.daily` (changes through `host()->forEmpire()`), plus `empire.defeated`, `offer.posted` and `offer.accepted`.
`cornerkings`' "top bet cash ÷ 40" is `max_stake_share: 0.025`, and a broke player's cap of 0 closes the casino.

**Added to the plan since** ([#144](https://github.com/Dragonsys/realmforge/issues/144)): `sovereign`'s lottery has
the overseer pay 12% of each prize from its round pool (item 9). A module pays into or out of a round pool with
`Play::pool(string $key, int $amount)`, for the pools its `modules.<name>.allow` names as `pool.<key>`.

**Built in RealmForge's dev branch** (the host and `Play` in [#158](https://github.com/Dragonsys/realmforge/pull/158),
the hook points `empire.turn_ended` and `round.daily` with `EmpireChange` in
[#159](https://github.com/Dragonsys/realmforge/pull/159)), so it leaves this page with the 0.4.0 release.
`sovereign`'s lottery is written, in `modules/empire/lottery`, and so is `cornerkings`' casino, the shared `casino`
module in `modules/empire/casino`, turned on by a `modules.casino` entry (cash, `max_stake_share` 0.025, `turns` 5, which
are 5 minutes on that game's clock). Two small gaps turned up while writing it, neither blocking: a ruleset's `daily`
limit counts every `play()` call, so the hits and rolls that follow a game's first move count against it too (the casino's
entry sets none and leaves the minutes as the limit); and a module can't read what it kept with `Play::keep()` from its own
page, so the casino mirrors what a player may see in its own table.

## 30. Group attacks and nations

*Optional.* **Why.** `shires`: several counties pool armies against one county, or against a whole nation, for a
smaller share each of the spoils; in league play each server is a nation that elects a president, who sets relations
with other nations. `glassfalcon` and `baronies` have group attacks too (also between servers).

**What I need.** A joint attack an alliance member opens, with a join window, pooled units and a split of the gains;
later, an alliance leader chosen by vote and relations set between alliances. Full value comes only with play between
servers.

**Built in RealmForge's dev branch** (group attacks in [#229](https://github.com/Dragonsys/realmforge/issues/229), nations in
[#228](https://github.com/Dragonsys/realmforge/issues/228)), so the part that works inside one server leaves this page with
the 0.6.0 release. `combat.group` lets the members of an alliance pool their armies against one empire or, with nations, a
whole alliance, and `diplomacy.nations` gives each alliance a leader the members elect and lets the leaders set wars and
treaties between alliances. `baronies`, `shires` and `glassfalcon` turn group attacks on, and `shires` turns nations on (its
alliances are the nations), so all three start their range at `^0.6` (now `^0.6 || ^0.7`). What stays here is play *between* servers, with each server a nation
that elects a president and sets relations with the others: the engine only reserves a nullable `home_server` on alliances
and `server` on groups for it, unused for now.

## 31. Smaller things

*Optional.*

- Number fields that accept "3K", "6M", "50%" and "max" (`sovereign`; the plan lists this).
- News switches: show failed ops, hide victims' names, show raider raids, show civil wars that lose over 30% of
  planets (`sovereign`).
- Anonymous messages (`sovereign`).
- One "since your last visit" report summing the ten-minute ticks (`sovereign`).
- Timed effects added by the tick (`empire_effects`) for temporary research bonuses (`sovereign`).
- An op that names a second empire, so that one empire can be framed for an op on another: the original's "false news
  of an attack" op tells the target that a named third empire attacked it. An op has one target, so `sovereign` has no
  such op (`sovereign`).
- One op that spies on every raider camp at once, as the original's free "spy on every team" does; an op with
  `target: raiders` is cast on one camp (`sovereign`).
- A custom pact with a share for each unit kind: the custom term `defend` is one share for all of a side's units, so
  `sovereign`'s marine pact and battlecruiser screen are fixed kinds, not two shares the proposers can set apart
  (`sovereign`).
- Effects that last for the target's turns rather than wall-clock minutes (`glassfalcon`; minutes are close enough
  while a day is a year).
- A dry-run tick for budget, farming and approval forecasts, with an itemised cost list on `TickReport`
  (`glassfalcon`).
- A turn cost for looking at pages (`cornerkings`' original charges 5 minutes to look); I'd rather drop it than build
  it.

**In the engine's plan:** "since your last visit" came in 0.2.0 with the daily and nightly runs, and those runs can set
timed effects, which covers `sovereign`'s temporary research bonuses. The rest is planned for later, each when its code
is touched.

## 32. Map size

*Optional; for the ideas that need a map.* **Why.** The 0.5.0 map is limited to 2,500 cells. A LORD II-style world is
made of screens of 80 x 20 cells (1,600 each), so even 10 screens come to 16,000 cells. Worldkampf '72's planet is 150
x 75, which is 11,250 tiles.

**What I need.** Either a higher limit (with the page still drawing quickly, for instance by showing only the part
near you), or several maps per round, one per region or screen, as in item 33.

**In the engine's plan:** batch 3 sets the limits at 2,500 cells, 500 places and 5,000 occupants. A higher limit is a
core map change; for the explorer, several small maps (item 33) is the smaller change, and probably belongs to Saga's
`MapService`.

## 33. Several maps per round, with warps

*Optional; the LORD II-style explorer.* **Why.** The world is many screens. A place on one screen (a door, a cave, a
castle) leads to a cell on another, and some places lead to a safe town screen.

**What I need.** More than one map per round, each with its own size and kind; a place that names a target map and
cell, which moves the player there (for a turn cost, if the ruleset sets one); a way to list the maps for the admin.

**In the engine's plan:** nothing; the 0.5.0 map has one map per round. Probably Saga's `MapService`, which is for
tile maps of this kind; the core map would need it only for a big empire map in regions.

## 34. Terrain movement costs and roads

*Optional.* **Why.** Worldkampf '72's armies march at a speed set by the terrain of each tile (some terrain slows them
by several times, roads replace the terrain's cost, rails are faster still, rivers add, enemy land costs double). A
LORD II-style world has cells that can't be entered at all (water, ocean, walls).

**What I need.** A cost per terrain type, a road or rail layer that replaces the terrain's cost on a cell, an extra
cost for crossing a river or another side's land, and impassable terrain.

**In the engine's plan:** batch 4 has `rules.travel` (minutes per step, or a cost) and the hook `travelMinutes()`, so a
ruleset can write this in code today. Data for terrain costs and roads would be a core map addition; impassable cells
belong with item 38.

## 35. Many positions per player

*Optional; Worldkampf '72.* **Why.** A realm founds several towns and trains armies that each stand on their own
tile. Today a realm is one place on the map.

**What I need.** Several occupants per empire, each with its own place, a kind (town, army) and its own state (units,
orders), and a way for the empire's own page to list and select them.

**In the engine's plan:** nothing. The occupants already have kinds (`empire`, `camp`, `item`) but an empire holds one
place. Core map.

## 36. Owned tiles

*Optional; Worldkampf '72.* **Why.** A realm claims land tile by tile, and the tiles it holds are the land: its
borders, where its roads run, and what enemy armies pay to cross. In the engine land is a number per empire.

**What I need.** An owner per cell (or a claim list), claiming and losing tiles through actions and battles, and
drawing the borders on the map.

**In the engine's plan:** nothing. Core map, and a change to what "land" means for an empire ruleset.

## 37. Battles over time

*Optional; Worldkampf '72.* **Why.** Armies that meet fight in volleys over game time, for as long as both stay on the
tile, and either may retreat. The engine settles a battle at once, or on arrival.

**What I need.** A battle that lasts: a record of the fight with its rounds, a step in the tick or the daily run that
fires one round, orders to reinforce or withdraw, and a report when it ends.

**In the engine's plan:** nothing. This is core, and sits between the battle hooks and the daily run. It is as much a
change to the engine's model of time as to the map.

## 38. Cells with contents

*Optional; the LORD II-style explorer.* **Why.** Every cell has a terrain type, and the type decides whether you can
enter it. Some cells hold a hotspot that warps you elsewhere (item 33) or runs an event, and some screens are safe,
with no attacks on players.

**What I need.** Terrain per cell with a passable flag, a hotspot per cell (a warp or an event key), and a safe flag per
cell or per map that the attack rules check.

**In the engine's plan:** batch 3 generates terrain from weights, and has places on a map; there is no data per cell
beyond that, and no safe areas. Probably Saga's `MapService` ("tiles, movement, fog of war, map-bound encounters"),
with the safe flag also available to the core map's attack rules.

## 39. Seeing other players on the map

*Optional; the LORD II-style explorer.* **Why.** When the page loads it shows who else is on your screen, with the time
each was last seen there.

**What I need.** Occupants for player characters, not only empires, with a last-seen time; and the fog and target
rules (batch 4) applied to them, so a screen's list is the same on the page and in the API.

**In the engine's plan:** batch 3 has occupants and fog that apply to the page, the API and the target list. Occupant
kinds are the empire family's. Probably Saga's `MapService`; a last-seen time is a small addition to either.

## 40. Games that score against each other

*Probably a non-goal.* **Why.** MetalDerby and DBWorld run as two skins of one game, with a "game war" in which the two
games score against each other.

**What I need.** More than one ruleset or game on one server, and a score they can share.

**In the engine's plan:** nothing, and an install runs one ruleset. I would not build it in RealmForge; a server that
hosts several games together is a different framework (see [RULED_OUT.md](RULED_OUT.md)). The rest of the game fits
Saga without it.

## 41. Things that move on the map by themselves

*Optional; Dunewalker.* **Why.** Computer-run caravans travel between oasis towns on a timetable, and raider bands
roam the desert; a player sees where each one is now and when it arrives. Sandstorms, the time of day and the seasons
change what a journey costs.

**What I need.** Map occupants that the game moves: a route and a speed, a position worked out from the time (or moved
by a scheduled task), and an event when one reaches a place or meets a player. Weather as a round modifier that changes
`map.rules.travel` for a while, over part of the map.

**In the engine's plan:** partly. Batch 3 has occupants (raider camps, holdings) but they stand still, and batch 4 lets
a round modifier change `map.rules.*` for the whole map. Moving occupants and weather over part of the map are not
planned.

## Done in RealmForge releases

These items were open here and are now in a RealmForge release; their text left this page with them.

**RealmForge 0.1.0:**

1. **A battle hook for rulesets:** `attackPower()` and `battleOutcome()` (Dragonsys/realmforge#40, #41).
2. **The new ruleset keys** in the engine's docs and code (#42, #43).
3. **A README in every engine package** (#42, #43).
4. **A ruleset's own config sections**, documented in `docs/RULESETS.md` (#42, #43).

**RealmForge 0.2.0** (the hooks every ruleset needs):

- **5.** Settings a player sets for the empire.
- **6.** Battles that end at a loss threshold.
- **7.** Changing land's type, and land that waits for a type.
- **8.** Output and spending hooks, randomness, and meters.
- **10.** Actions and pages a ruleset defines.
- **11.** A daily and nightly run that sees every empire, and round-wide numbers.
- **14.** Battle detail: the defender's side, units and fronts.
- **15.** Attacks without a battle, and more attack-type options.
- **16.** Ops: an outcome hook, more effects and spell books.
- **22.** Bonuses that add, more modifier names, and daily limits per empire.
- **28.** Sections and units made optional or limited.

**RealmForge 0.3.0** (economy, diplomacy and management):

- **9.** Raiders, a round pool, a bank and a shared tax.
- **13.** Management that uses up a turn or a day.
- **17.** Treaties that are uneven and reach across empires.
- **18.** Trade and protection gaps.
- **19.** Workers a player hires.
- **20.** A building queue, building acres and demolishing.
- **21.** Upkeep debt.
- **23.** Daily titles and an award with powers.
- **24.** Net worth and extra ranking columns.

**Used by `baronies`** (checked on 2026-12-16 against RealmForge dev, ac177f2, 0.5.0-dev; its README's "Still to come" list has
nothing left that waits on the engine, group attacks (30) being on now):

- **5 (settings a player sets):** the foundry output and the river valley harvest are `shares` settings (`foundry_mix`,
  `river_mix`) that the land types read through `mix`, in place of the old yearly focus actions.
- **6 (battles that end at a loss threshold):** `combat.retreat` and the strike's and siege's own `retreat`.
- **7 (changing land's type, and land that waits for a type):** waste land is a land type with `settle: false`, made by
  the cinder missile in `battleOutcome` and cleared by the `clear_waste` action's `convert`.
- **8 (output and spending hooks, and meters):** the `support` and `morale` meters (hunger, unpaid upkeep, a feast, a
  bounty), `landOutput()` for the weather on sun flats, `battleMorale()` for the army's strength and `attackPower()` for
  guerrilla raids. Bombers and carriers use a unit's `escort`.
- **9 (raiders, a round pool, a bank and a shared tax):** three raider camps with the `hunt` attack and `scout_camp`
  op, the `commons` pool with `shared_tax`, and the `bank` (savings deposits, their interest and a bond that floats with
  the pool).
- **15 (attacks without a battle):** the missiles are attack types with `battle: false` and `consumes`.

The numbers each of these needed beyond the original's (the bombers, carriers and missiles, the gangs, the bank, the
shared tax, the weather) are balance, not recorded from the original.

**Used by `sovereign`** (checked on 2026-12-22 against RealmForge dev, bd68aaf, 0.7.0-dev, and the 0.6.0-dev copy; its README's
"Still to come" list is down to the three small gaps in item 31):

- **5 (settings a player sets):** the shipyards' split is a `shares` setting (`shipyard_mix`, the marines the rest) read by
  the shipyard worlds' `mix`, in place of the yearly supply actions, and the draft rate is a `rate` setting (`draft`). The
  draft itself is `extraDefenders()` and `settleExtraDefenders()`, for the invasion only.
- **8 (output and spending hooks, and meters):** the laboratories' discoveries are a roll of the tick's dice
  (`TickContext::$random`) in `produce()`.
- **9 (raiders, a round pool, a bank and a shared tax):** nine raider bands that strike with an invasion, the
  `hunt` attack and the free `scout_pirates` op, the `overseer` pool with `shared_tax` on upkeep and a calm-empire weighting
  in `sharedTaxShare()`, and the `bank` (deposits, interest, a bond that floats with the pool).
- **11 (daily and nightly runs, round-wide numbers):** the fuel worlds' price is `landOutput()` reading the round's `World`,
  and the purse is `daily_prize` paid out of the overseer's pool.
- **14 (battle detail):** `combat.fronts` with `win: most`, the frigates' `first_strike`, and the class's `fight()`, which
  fights every attack but the invasion without fronts (the engine's fronts apply to every attack with a battle) and holds
  back the marines and strikecraft no commander, tender or mothership covers.
- **15 (attacks without a battle):** the three bombs are `battle: false` attack types that `consume` a bomb store, with
  `daily` caps and the battle's dice roll for the dud chance; the guerrilla-style raid has `allies: false`; the hunt is
  `target: raiders`.
- **16 (ops):** `delay_minutes`, `daily_per_target`, the `unrest` and `modifier` effects, `reveals: treaties`, and
  `opOutcome()` for the ransom that also reaches the deposits.
- **17 (treaties):** `defend` as a share for named units, and `custom` terms (`binding_hours`, `defend`).
- **23 and 24 (daily titles, net worth):** the `networth` section and three `daily_titles`.
- **27 (offers):** the black market is `offersFor()`, rolling for each bomb for empires with more agents than planets.
- **28 (sections and units made optional or limited):** the frigates and the mothership are `buyable: false`, `lends: false`,
  and the mothership has `max: 1`.

The numbers each of these needed beyond the original's (the pirate bands, the bombs and their prices, the overseer's
tax, the bank, the discoveries, the draft and the net worth weights) are balance, not recorded from the original.

**Used by `shires`** (checked on 2026-12-22 against RealmForge dev, bd68aaf, 0.7.0-dev; its README's "Still to come" list is
down to what the engine does not do):

- **8 (output and spending hooks, and meters):** morale and the income per head are `meters`, which the empire page shows;
  rousing the folk is a focus action that moves the morale meter, which drifts back a point a day.
- **13 (management that uses up a turn or a day):** `management` has `build`, `train`, `trade` and `treaty` at one day each.
- **14 (battle detail):** the keeps' lift is a modifier on `defence` and, for bowmen and trebuchets, on `defence.<unit>`, taken
  back out with `defencePower()` and `attackPower()` against the attacks the keeps do not hold against.
- **16 (ops):** inciting a revolt is an op that costs `population` (drafted folk) and destroys population, and a won mission lands
  harder with more informers through `opOutcome()`, which gets the informers' ratio.
- **17 (treaties):** the scholars' pact is a treaty with `shares` of the `learning` kind (study is a ruleset action of that kind,
  and each kind of learning a store of points), the fair-day pact's bigger-partner bonus is `treatyModifiers()`, and standing
  aside has `blocks_defend`.
- **18 (trade and protection gaps):** `protection.blocks` lists `trade`.
- **20 (building and demolishing):** the engine's own demolish action, with `construction.refund` at 0.
- **24 (net worth and extra ranking columns):** a `networth` section and a ranking column for worth an acre from
  `rankingColumns()`; the shire roll names the score Worth, and the game keeps no separate net worth to repeat it.

What the engine still lacks for `shires` (its README's "Still to come"):

- **13, declaring war:** `management` has no `war` step, so declaring war costs no day.
- **13, orders:** each order for one kind of building or troop costs its own day, where the original charges one day for a
  whole session. A session that bundles several orders would close this. Informers take a day to train like any troop,
  where the original's are free; that's on purpose, so it needs nothing from the engine.

**Used by `glassfalcon`** (checked on 2026-12-22 against RealmForge dev, bd68aaf, 0.7.0-dev, and its 0.6.0-dev branch; its
README's "Still to come" list is down to play between servers and the yearly events it has not written):

- **8 (meters):** approval and the army's quality are `meters`. Approval sets the unrest ladder through `unrest.meter`
  and `unrest.thresholds`, and the class moves it each month by the county's own rules (`moveMeters()`); quality drifts
  back to 100 at 5 points a month and sets how hard the troops fight through `battleMorale()`. Spells and the pacts
  move approval too.
- **14 (army quality, falling with each attack):** `battleOutcome()` takes 6 points off the attacker's quality for each
  attack, more for a win over a defence more than twice as weak, and half as much with an infirmary; `onTransfer()` blends
  troops that arrive by trade into the army's quality.
- **16 (spell books and spells that move meters):** `op_groups` (three of five books; a people may be barred from one),
  four spells in each book, `charm` (carries people off: a `steal` of `population`), `cheer` and `discord` (approval up
  or down, a `meter` effect) and `lift` (a `dispel` on the caster). A failed spell never names its caster.
- **17 (treaties that are uneven):** the protector's oath has its `proposer` and `acceptor` sides, the protected paying a
  tenth of its silver income as `tribute`; a pledge of no war has `blocks_defend`; `treatyModifiers()` cuts the wages of
  the larger partner in open markets and grows kinship with the partner's size and the days it has held.
- **18 (goods on the road):** `onTransfer()` spoils food, weapons and runes in a deal or aid unless the sender keeps
  wagons, and the troops that come carry `trade: true`.
- **19 (workers a player hires):** the seven trades and the mages are `jobs` with a wage and a skill, so the hire and
  fire pages replace the old months spent hiring; `onHire()` gives an academy's hires a better start and
  `skillShare()` folds in the people's gift for a trade, the improvements, approval and the Falcon's gaze. New people
  wait idle until hired.
- **20 (a building queue and acres):** `construction.slots` is 1; every improvement has `build_turns` and `acres` of the
  housing land, and `capacity()` leaves the acres they stand on out of the room people have. Pulling one down is the
  engine's own demolish, and gives nothing back, since the dwarves build for nothing.
- **21 (upkeep debt):** `upkeep.due_share` 0.25 and `interest` 0.05. Wages come out of the same bill as the upkeep, so
  the class has no wage code of its own.
- **22 (bonuses that add and daily limits):** each people's attacks, spells, books and turns are race modifiers
  (`+attacks`, `+ops`, `+books`, `+turns`); `op_limits` caps the spells at 15 a day with far sight exempt; the drill hall,
  seer's house, mage spire, wandwrights' house and hall of whispers add to them. `pace.max_turns` is 9, so a people's
  extra month a day has room to be kept.
- **23 (daily titles with powers):** the `falcon` title, given to the top county scoring 2,000 or more, carries `+work`,
  `+scholars`, `+approval` and `+sight`, which the class reads in `skillShare()`, `moveMeters()` and `opChance()`.
- **27 (offers):** the `sellswords` offer posts a company of 100 for 1,500 silver; `offersFor()` picks the counties
  with a sellswords' hall, and the offer runs the `hire_sellswords` action, which is on the Actions page too (the engine
  has no action that only an offer can start).

Which improvement adds to which day's limit, how much, and every other number these needed beyond the original's (the
wear on the army, spoilage, tribute, the interest on debt, the sellswords' price and strength, the Falcon's `min`) are
balance, not recorded from the original. The yearly events (27's `events`) are not written, and the holder's faster score
decline stays the class's own to do.

## What each ruleset does itself

So the engine doesn't build them, these live in the rulesets' own classes, with 0.1's hooks or with the items above:

- **`baronies`:** taking everything from a defender with no army (an overrun) and the missiles' damage in `battleOutcome`;
  the weather on sun flats in `landOutput`, the army's morale in `battleMorale` and guerrilla strikes through
  `attackPower` (a RealmForge addition, not in the original). Its last three rules need nothing more from the engine
  either: win points are a `wins` resource that `battleOutcome` pays for a win and the score weights count (`onTransfer`
  keeps them out of aid), tech is counted per land in the modifier hook, and tech cuts food spoilage through the
  `decay.food` modifier, which the engine applies to the resource's `decay`.
- **`glassfalcon`:** approval's monthly moves (hunger, unpaid upkeep, buildings, the Falcon's gaze) and the housing it
  scales; research build-up and its modifiers; each people's gift for a trade and the improvements' effect on it;
  unit-to-unit training buildings; a bank building at 2% a month; race starting buildings, races with no buildings and
  free buildings; capture rules and the army's wear in `battleOutcome`; spoilage and weaker troops on the road in
  `onTransfer`; the uneven pacts' numbers in `treatyModifiers`; the sellswords' offers in `offersFor`; the award
  holder's faster score decline; the "month n of N" calendar in wording.
- **`sovereign`:** output smoothing, pollution and tourism (with item 8); population births, education, emigration and
  crowding in `grow()`; civil war, upkeep and prices; the eight unrest levels' effects; housing limits, command-ship
  growth (as a modifier on the cruisers' attack) and the laboratories' discoveries; the escorts and the mothership in
  `fight()`; the draft's settling; fuel prices in `landOutput()`; the bombs' damage in `battleOutcome`; the ransom of
  deposits in `opOutcome()`; the overseer's calm-empire shares; the black market in `offersFor()`. Still its own:
  battle points in the score and the food market's holdings rule.
- **`shires`:** farming and mining only on their days through `modifier()`; per-head income climbing toward a ceiling;
  tax slowing growth and famine crumbling the county; what morale and the five kinds of learning do; buildings that need a free
  acre (`cannotBuild()`); the keeps' lift and what they add for bowmen and trebuchets (`modifier()`, `attackPower()`,
  `defencePower()`); the four special attacks' damage in `battleOutcome`; how hard a won mission lands (`opOutcome()`); the
  fair-day pact's bigger-partner bonus (`treatyModifiers()`); worth an acre (`rankingColumns()`); a full kind of learning refused
  (`perform()`); auto-play by days of food.
- **`cornerkings`:** cooks and the vendor's state in `extra`; every price and chance in its own config section; daily
  profit as the score; sabotage's poor business as a timed modifier; examining a rival as an item-10 action.
- **`seventh`:** followers, energy and respect as resources; miracle power from followers against the target's, and
  how many followers convert; the devise rule; the final battle's daily losses.

## A suggested order

What each ruleset still waits on:

- **`baronies`, `glassfalcon`, `sovereign` and `shires`:** nothing that blocks play (`shires` lacks a day for declaring war,
  item 13). Offers and events (27) and the lottery (29), both built in RealmForge's dev branch, add fidelity (`glassfalcon`
  uses the offers and has not written its yearly events). Group attacks and nations (30), also built there, are on in
  `baronies`, `glassfalcon` and `shires`; only play between servers is left.
- **`cornerkings`:** nothing in the engine; its casino is written, the shared `casino` module (12, 25 and 29 are built in
  RealmForge's dev branch).
- **`seventh`:** nothing that blocks play (25 and 26 are built in RealmForge's dev branch).
- **A LORD II-style explorer and Worldkampf '72** (ideas, not yet planned as rulesets): the map items 32 to 39. A
  smaller Worldkampf could run on the 0.5.0 map with only items 34 and 35.

Items 12, 25, 26, 27, 29 and 30 are built in RealmForge's dev branch, which makes `seventh` and `cornerkings`
playable, the latter with its casino module.
