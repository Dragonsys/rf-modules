# Engine changes the add-ons need

The packages here run on [RealmForge](https://github.com/Dragonsys/realmforge), and some of them need changes in the
engine itself. This page records each change, why it is needed, and which package waits on it, so the engine's own
work can pick them up. A change leaves this page once it is in a RealmForge release; a package that needs it then
raises its `engine` range.

Last checked against RealmForge's `dev` branch at 0.1.1-dev (after the 0.1.0 release), on 2026-12-11. The list covers
the whole empire family: `baronies`, `glassfalcon`, `sovereign`, `shires`, and the optional `cornerkings` and
`seventh`. For each ruleset I went back over my notes from playing its original, the original's manuals and help
text, and my screenshots of it (spec work under RealmForge's `docs/CLEAN_ROOM.md`: mechanics and numbers only, no
names, text or data). Where two rulesets need the same thing, it is written once, as a general feature.

**Required** means the ruleset can't play like its original without it; **optional** means it adds fidelity or
flavour and the ruleset can ship without it.

## Contents

| # | Change | Needed by | Blocks |
|---|--------|-----------|--------|
| 5 | [Settings a player sets for the empire](#5-settings-a-player-sets-for-the-empire) | `baronies`, `glassfalcon`, `sovereign` | Foundry mix and specialisation, research sliders, supply output, the draft rate |
| 6 | [Battles that end at a loss threshold](#6-battles-that-end-at-a-loss-threshold) | `baronies` (optional) | Fighting to a loss share instead of a set number of rounds |
| 7 | [Changing land's type, and land that waits for a type](#7-changing-lands-type-and-land-that-waits-for-a-type) | `baronies`, `shires` | Waste land and its clean-up; re-settling captured land |
| 8 | [Output and spending hooks, randomness, and meters](#8-output-and-spending-hooks-randomness-and-meters) | all but `cornerkings` | Land output that changes, paid support and morale, approval and morale as percentages |
| 9 | [Raiders, a round pool, a bank and a shared tax](#9-raiders-a-round-pool-a-bank-and-a-shared-tax) | `baronies`, `sovereign` | Raider gangs, bank interest and bonds, the shared tax and the overseer |
| 10 | [Actions and pages a ruleset defines](#10-actions-and-pages-a-ruleset-defines) | all six | Nearly all of `cornerkings` and `seventh`; the side systems of the others |
| 11 | [A daily and nightly run that sees every empire, and round-wide numbers](#11-a-daily-and-nightly-run-that-sees-every-empire-and-round-wide-numbers) | `sovereign`, `glassfalcon`, `cornerkings`, `baronies` | Overnight income, the overseer, the daily award, prices that depend on the whole round |
| 12 | [A daily clock of minutes](#12-a-daily-clock-of-minutes) | `cornerkings` | The whole game's pace |
| 13 | [Management that uses up a turn or a day](#13-management-that-uses-up-a-turn-or-a-day) | `shires`, `glassfalcon` | The rhythm where every choice costs a day |
| 14 | [Battle detail: the defender's side, units and fronts](#14-battle-detail-the-defenders-side-units-and-fronts) | `baronies`, `sovereign`, `shires`, `glassfalcon` | Forts, carriers and bombers, army quality, three-front invasions |
| 15 | [Attacks without a battle, and more attack-type options](#15-attacks-without-a-battle-and-more-attack-type-options) | `baronies`, `sovereign`, `seventh` | Missiles, superweapons, banishing, raids on raiders |
| 16 | [Ops: an outcome hook, more effects and spell books](#16-ops-an-outcome-hook-more-effects-and-spell-books) | `glassfalcon`, `shires`, `sovereign`, `baronies`, `seventh` | Half the spells and spy ops, spell books, miracles in tiers |
| 17 | [Treaties that are uneven and reach across empires](#17-treaties-that-are-uneven-and-reach-across-empires) | `glassfalcon`, `shires`, `sovereign`, `baronies`, `seventh` | Protector pacts, technology pacts, defence pacts by unit, custom treaties |
| 18 | [Trade and protection gaps](#18-trade-and-protection-gaps) | `baronies`, `shires`, `sovereign`, `glassfalcon` | Trading units, protection that blocks trade, goods spoiling in transit |
| 19 | [Workers a player hires](#19-workers-a-player-hires) | `glassfalcon` | The whole economy |
| 20 | [A building queue, building acres and demolishing](#20-a-building-queue-building-acres-and-demolishing) | `glassfalcon`, `shires` | The building tree as the original plays; tearing buildings down |
| 21 | [Upkeep debt](#21-upkeep-debt) | `glassfalcon` | The turn screen and the budget |
| 22 | [Bonuses that add, more modifier names, and daily limits per empire](#22-bonuses-that-add-more-modifier-names-and-daily-limits-per-empire) | `glassfalcon`, `baronies`, `sovereign` | Race and building bonuses such as "+1 attack a day" |
| 23 | [Daily titles and an award with powers](#23-daily-titles-and-an-award-with-powers) | `glassfalcon`, `sovereign` | The daily award, three daily titles, tournaments |
| 24 | [Net worth and extra ranking columns](#24-net-worth-and-extra-ranking-columns) | `sovereign`, `cornerkings` | Net worth beside score; cooks in the rankings |
| 25 | [Rounds that players end](#25-rounds-that-players-end) | `cornerkings`, `seventh` | Buying the diner; the last god standing and the final battle |
| 26 | [Defeat, death, abdication and idle empires](#26-defeat-death-abdication-and-idle-empires) | `seventh`, `baronies`, `shires`, `glassfalcon` | Banishing and killing gods, dead baronies, starting over |
| 27 | [Offers a player answers, and random events](#27-offers-a-player-answers-and-random-events) | `sovereign`, `glassfalcon` (optional) | Black-market superweapons, mercenary offers, yearly events |
| 28 | [Sections and units made optional or limited](#28-sections-and-units-made-optional-or-limited) | `cornerkings`, `seventh`, `sovereign` | Games with no people or unrest; units only research gives |
| 29 | [Modules that change an empire](#29-modules-that-change-an-empire) | `cornerkings`, `sovereign`, `baronies` | A casino, a lottery, a bank as a module |
| 30 | [Group attacks and nations](#30-group-attacks-and-nations) | `shires`, `glassfalcon`, `baronies` (optional) | Joint attacks; nations with an elected leader |
| 31 | [Smaller things](#31-smaller-things) | several (optional) | Convenience and flavour |

Items 1-4 are done: see [Done in RealmForge 0.1.0](#done-in-realmforge-010).
[What each ruleset does itself](#what-each-ruleset-does-itself) lists what the rulesets build in their own classes, so
the engine doesn't need to; [A suggested order](#a-suggested-order) says which items unblock a first playable version
of each.

## 5. Settings a player sets for the empire

*Required.* **Why.**

- `baronies`: each baron splits the foundries' work between the six kinds of troop (15% each by default, the rest
  making gold; one foundry at 100% makes about 31.6 infantry, 22.7 jets, 20.9 turrets, 2.2 bombers, 6.2 tanks or 1.8
  carriers, or 2,500 gold). The original also has a one-time, permanent choice to specialise industry in one unit,
  which then comes faster and every other kind slower.
- `glassfalcon`: scientists' output is split by percentage sliders over six research areas (100% on upkeep at first).
- `sovereign`: supply planets' output is split between unit types (yearly yields from 1 soldier to 12 cruisers per
  planet), and the player sets a draft rate of 0-30%.

A land type's `produces` is fixed for everyone today, and the only player-set number is the tax rate.

**What I need.** Empire settings a ruleset declares, changed by the player on a page and through the API, like the tax
rate:

- **Shares:** named targets, each 0-100%, adding up to at most 100%, with defaults, the rest going to a named default
  (gold, say). Config such as a `mix` on a land type, building or job.
- **Rates:** a single number within bounds (the draft rate).
- **One-time choices:** a pick from a list that can't be undone (specialisation).
- Stored per empire, validated by the ruleset (`validateSetting()`), and read in `produce()` or `modifier()`.

## 6. Battles that end at a loss threshold

*Optional* (lowered from required: playing the original again showed that its three attack styles were offered only
between linked servers; local play has one regular attack, which fights until 15% losses).

**Why.** The original's attacks fight until one side has lost a set share: 15% for a normal attack, 8% for a quick
strike (at 110% strength, half the land), 20% for an extended battle (85% strength, 125% of the land).
`Engine\Battle` always fights `combat.rounds` rounds at `combat.loss_rate`.

**What I need.** An optional `retreat` share on `combat` and on an attack type: fight in small slices until either
side's losses, as a share of the force it started with, reach it. The winner is still the side with more power over
the battle. Without the setting, battles work as now.

## 7. Changing land's type, and land that waits for a type

*Required.* **Why.**

- `baronies`: a nuclear hit leaves waste land, which costs upkeep until the baron pays to clean it up; clean-up turns
  20% of the waste a turn back into usable land, for well under the price of new land. A baron may also abandon land.
- `baronies`: all land taken in battle arrives unsettled; the player gives every region a type on a "regions left to
  settle" page.
- `shires`: building turns an unused acre into a typed one (housing, farm, mine, shop, fort), if those are modelled as
  land types (otherwise item 20 covers it).

Turning land into waste in a battle is already possible in `battleOutcome`, but nothing changes land from one type to
another afterwards, and captured land keeps the target's types.

**What I need.**

- An action effect `convert`: `from`, `to` (a type, or the player's choice), a `share` or `acres` per use, a `cost`.
- A pending-land store per empire: acres waiting for a type, with a page to settle them. An attack type option
  `captured: unsettled` sends captured land there.
- An action to abandon land of a type.

## 8. Output and spending hooks, randomness, and meters

*Required.* **Why.**

- `baronies` overrides `ConfigRuleset::produce()` to scale coast output by popular support, copying the engine's
  production loop to do so, which breaks if that loop changes. Rivers yield gold some years and food in others
  (decided by the people), and desert gold swings with the weather.
- `sovereign` smooths planet output over time, and tourism falls with unrest and pollution; it also has research
  breakthroughs, accidents, plague, storms and duds, all random.
- `glassfalcon` has random silver finds and a race building that brings random good fortune.
- `shires` lets population drift at random.
- Paid actions: `baronies` lets a baron pay gold to lift support or the army's morale; `sovereign` takes donations to
  the overseer and pays to build the command ship faster.
- **Meters.** Several originals keep a 0-100% figure rather than one step on a ladder. `baronies` shows popular support
  and army morale as two separate percentages (low support drags morale down). `shires` has morale (+1% a day, +5% on
  a rally day, multiplying battle strength). `glassfalcon` has approval, drifting toward 70% and setting the population
  cap. The engine has one `unrest` ladder, and morale only as `combat.morale[unrest level]`.

**What I need.**

- `landOutput(EmpireState $s, string $landType, array $produces, TickContext $c): array`, called by `produce()` for
  each land type; the default returns `$produces`.
- A seeded random source on `TickContext`, and passed to every hook that may need one (`attackPower`,
  `battleOutcome`, op hooks, item 10's actions, item 11's daily run), so tests stay repeatable.
- Actions that cost resources instead of, or as well as, turns, with an effect on a meter or a timed modifier.
- Named meters a ruleset declares (`meters`: key, start, min, max, drift toward a value per tick), stored per empire,
  shown on the status page, changeable by actions, ops and battle outcomes, and usable for morale in battle (see
  item 14's `morale()` hook) and as the source of the unrest level.

## 9. Raiders, a round pool, a bank and a shared tax

*Raiders and the shared tax required; the bank optional.* **Why.**

- **Raiders.** `baronies`: nine neutral gangs, raided with infantry, jets and tanks; raids are allowed during
  protection and don't count against the daily attack or hit caps; a win takes their equipment and land, a loss costs
  a few troops; at income time gangs steal a few units at random. `sovereign`: nine pirate teams of rising strength,
  resupplied hourly, growing from captured planets, remembering who hit them and striking back, and a free "spy on
  every team" action.
- **Shared tax.** `baronies`: a planetary tax due each turn like upkeep (5.0% at the default setting), its rate
  drifting at random, the pool paid back out on each baron's first play of the day. `sovereign`: an overseer's tax,
  pooled and paid back out daily, more to empires that behaved well.
- **Bank.** `baronies`: savings paying 5.0% per ten days (up to 20%), paid every turn; investments at 3.5% per ten
  days with at least a two-day term, the rate floating between half and double its base with how much the whole
  server has invested; gold left at the end of a turn deposited automatically; deposits safe from sabotage.
  `sovereign` (registered-only in the original): loans whose rate rises with demand, better credit for anti-pollution
  planets, the overseer's bonds (8,500 now, 10,000 back after a term set by the interest rate), bonds players issue,
  deposits a ransom op can reach while investments are safe.

**What I need.**

- **Neutral raider camps** the engine runs: targets with an army and loot, refilled on a schedule, growing from what
  they take, striking at random or back at whoever hit them, plus attack-type options from item 15 (`counts: false`,
  allowed during protection).
- **A round pool:** a named store per round that ticks can pay into and that item 11's daily run reads and shares
  out, also usable for a floating interest rate.
- **Bank pieces:** a free action that moves resource A to resource B (deposit, withdraw), timed holdings that pay out
  after a term, and interest on a schedule. These can live in the ruleset once the move action, timed holdings and the
  round pool exist, or in a module once item 29 exists.

## 10. Actions and pages a ruleset defines

*Required.* **Why.** Much of what a player does is particular to one game, and today the engine's action list is
fixed: config `actions` are only focus actions a turn is spent on, and a ruleset class has no routes, API actions or
timed tasks (a module has all three).

- `cornerkings`: almost everything: set up a stand at a street (75 × n², the old one sold back), buy the next style
  item (5,000 × n², in order), buy permits ($10 each) and give them to a cook, hire a cook (a stand needed, 4 a day,
  20 in all, refused if style and street are too poor) or let one go, move street, steal cash or poach a cook (the thief
  may be caught and lose all their own cash), tip the police, sabotage, examine a rival (who is told), eat at the
  diner (the win), and the bribed inspector, which resolves overnight on one chosen cook.
- `seventh`: show respect (only to a stronger god who isn't your enemy: they gain respect, you gain a few
  followers), devise a new miracle (only after enough followers have been gained since the last one), let time pass,
  work with your ally (both gain).
- `sovereign`: research status, donations to the overseer, bonds, the lottery.
- `baronies`: settling captured land (item 7), the bank's deposit and withdraw (item 9).

**What I need.**

- `RulesetInterface::rulesetActions()`: key, parameters (an optional target empire, an item, an amount), a cost in
  turns (fixed or a range, `[40, 50]`) and resources, and where it is offered (a page or place).
- `perform($key, $self, $target, $params, ActionContext $c)`, with the random source and the time, returning: new
  states for both sides; private notices for each side (the target may or may not learn who did it); public news;
  timed effects; and optionally "end the round" (item 25).
- The engine checks and pays the cost, locks both empires in one transaction, applies protection and round checks,
  lists the actions in the API and under `/empire/act/{action}`, and lets the ruleset give each page a template.
- An option to **queue** an action until the next nightly run (item 11) or a set time, resolved there with both
  states before incomes (`cornerkings`' inspector).
- Routes and timed tasks for a ruleset class, as modules have, for pages that aren't actions (research status, a
  bond market).

## 11. A daily and nightly run that sees every empire, and round-wide numbers

*Required.* **Why.**

- `cornerkings`: the stands earn overnight (each cook's hours × a rate drifting daily at 35-90% of her asking rate,
  plus $826-939 of odd jobs), hire counts reset, queued actions resolve, and the player sees "last night" and a profit
  report at the next visit.
- `sovereign`: the overseer pays out daily, the interest rate drifts, and three titles are given out (item 23); oil
  planets earn by their share of all planets in the galaxy (from 700 to 100,000 a planet; about one in ten keeps it
  near 2,500-3,000).
- `glassfalcon`: the daily award (item 23); merchants' profit falls as merchants grow across the whole round; treaty
  and approval effects compare empire sizes.
- `baronies`: the shared tax paid back out (item 9).

`dailyReset()` sees only scores and can only hand out resources, and the tick has no database access, so nothing in a
ruleset can see the rest of the round.

**What I need.**

- A `world` value on `TickContext`: totals per land type, unit and job, the number of empires, average land and score,
  total net worth, the round pool (item 9). Worked out once per batch and cached.
- `daily(array $world, array $empires): array` that returns changes for each empire (states, timed effects, flags,
  notices), run by the scheduler in batches. It replaces or extends `dailyReset()`.
- A nightly run at a set hour that runs a `nightly()` step for every empire (as `ContinuousWithActions` does its
  economy), with `TickContext` saying so; the events are stored as that empire's report and shown once at its next
  visit.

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

## 13. Management that uses up a turn or a day

*Required for `shires`, optional for `glassfalcon`.* **Why.** In `shires`' original, giving build orders takes one
day however many orders you give; so do a training session, each trade deal or aid shipment, each treaty proposal and
each research day (training spies is free). An attack takes two days of the attacker's time. In 0.1 building,
training, trade deals, aid and proposals are instant and free in every turn model; only focus actions, orders, attacks
and ops can be planned for a day, and a planned attack takes one slot.

**What I need.**

- A turn or day-slot cost per management service in config: `build.turns`, `train.turns`, `trade.turns`,
  `aid.turns`, `treaty.turns` (0 by default).
- In WorldCalendar, plan kinds that carry a batch (a build or train list, a deal, a proposal) and run at the end of
  their day like orders, or an "act now, using today's slot" mode.
- A `days` cost on an action, attack type or op that fills that many slots in a row.

## 14. Battle detail: the defender's side, units and fronts

*Required.* **Why.**

- `shires`: forts strengthen every defender, archers and catapults most, but only against the regular land-taking
  attack, not the four special attacks; morale (item 8) multiplies battle strength on both sides.
- `glassfalcon`: army quality starts at 50%, drops with each attack (more when far more troops are sent than needed;
  one building halves the loss), recovers each month at home, and falls to 50% when troops are traded.
- `baronies`: jets normally take no losses and only bombers can destroy them; one carrier is needed per 100 jets
  ("0 usable jets" without carriers); a headquarters makes tanks far better, scaling with how many are owned. Bombers
  cost 2,533, headquarters 5,211, carriers 5,942.
- `sovereign`: an invasion is fought on three fronts at once (soldiers against soldiers, fighters against defence
  stations, cruisers against cruisers) and the attacker must win two of three; every 50 soldiers need a general and
  every 100 fighters a carrier (or the one mothership, which carries 100,000); the command ship can double the heavy
  cruisers; light cruisers get five free rounds before the battle; the draft turns a million people into 100 extra
  defending soldiers, most lost afterwards.

`attackPower()` sees one summed power per round, `Battle::fight()` applies `modifier($defender, 'defence')` without
the attack type, and morale comes only from the unrest ladder.

**What I need.**

- `defencePower($type, $power, $attacker, $defender)`, mirroring `attackPower()`.
- The units sent and the defender's units passed to both hooks.
- A `morale(EmpireState)` hook both sides use instead of the ladder lookup.
- Per-unit modifiers (`attack.<unit>`, `defence.<unit>`), with building modifiers that can scale with the number owned.
- Unit settings: `loss_weight` (0 for units that take no losses except from named units), `escort` (needs one of
  unit Y per N sent, else the extra stay home), `first_strike` rounds.
- `combat.fronts`: groups of units that fight each other, with "win most fronts".
- A hook that adds defenders before the battle (the draft).
- Or, covering all of the above for the rulesets that need more: a hook that may replace `Battle::fight()` outright,
  returning the same battle result.

## 15. Attacks without a battle, and more attack-type options

*Required.* **Why.**

- `baronies`: nuclear missiles turn land to waste, chemical ones waste less land but kill people, biological ones
  spare land but kill people and troops. They are paid in gold, with no army sent; interception (turrets against
  nuclear, tanks against chemical) is the ruleset's business.
- `sovereign`: nuclear (25% of planets, at most 300), chemical and psionic strikes that can't be stopped but may be
  duds, each using up a bomb the empire holds; a guerrilla raid that brings no treaty help; raids on pirates outside
  the daily cap; an option to drop protection early to attack.
- `seventh`: banishing uses no units: the ruleset supplies the strength (followers, respect, best miracle). A failure
  against a far stronger god banishes the attacker instead.

`CombatService::checkUnits` refuses an attack with no units, and attack types cost only turns.

**What I need.** Attack-type options:

- `battle: false`: no units sent, no battle; `battleOutcome` is called with an empty battle, the random source and
  the attacker's state, and may change the attacker too (a backfire).
- `cost` in resources, and `consumes` (an item or unit used up).
- `daily`: a cap per attack type.
- `allies: false` (no treaty help), `counts: false` (outside the daily attack and hit caps).
- `in_protection: true` for attacks allowed while protected (raids on raiders), and a setting to let an empire leave
  protection early.

## 16. Ops: an outcome hook, more effects and spell books

*Required.* **Why.**

- `glassfalcon`: spells capture people, kill part of the workforce, make food for the caster, remove hostile effects,
  raise or lower approval, destroy random buildings and housing, and hide who cast a failed spell; the daily award
  holder's scrying spell always works. Spells are cast by mages, who are workers (item 19), and success is mages per
  acre on each side. At most three of five spell books can be learned, for good (races change that from -1 to +2; one
  building adds one; some races may never learn one book); a book unlocks its four spells, and the scrying spell is in
  every book.
- `shires`: spies make peasants desert, lower morale, drive people to emigrate, burn food or housing, kill spies, and
  a special op drafts the caster's own civilians to stir revolt, killing a share of the target's people until the
  drafted civilians are all dead.
- `sovereign`: several ops run only after a 12-hour delay, several are limited to once a day per target, the chance
  is shown beforehand on an eight-step scale, only spying is allowed while protected; ops raise unrest, reveal a
  target's treaties, take a ransom from cash and bank deposits, plant false attack news blaming one empire to another,
  and keep a bribed spy for sure reports.
- `baronies`: stirring revolts lowers support (a meter, item 8); a set-up makes two other barons each think the other
  declared war, ending any treaty between them; spying on relations reveals a baron's treaties; bribery and exposure
  give near-total immunity to one baron's ops for 24 hours; bombing does random damage across the barony.
- `seventh`: 25 miracles learned in order, one tier at a time; the power grows with the caster's followers against
  the target's (a weak god's miracle does nothing to a far larger one; a large god's top miracle can take a small one
  to 0); the outcome is random and often nothing; a miracle needs a declared enemy.

The four built-in effects (reveal, steal, destroy, modifier) cover units, buildings and resources only, `ratio()`
counts only units, and limits are per caster.

**What I need.**

- `opChance($op, $ratio, $caster, $target)` to override the success chance and whether the caster is revealed, and
  `opOutcome($op, $success, $ratio, $caster, $target)` returning new states, effects and notices, like
  `battleOutcome`.
- Built-in effects: `population` and `workers` as steal or destroy targets; `grant` (the caster gains);
  `dispel` (remove hostile `empire_effects`); a meter or unrest step up or down; reveal `treaties`.
- Costs paid in population; an op's `agent` may name a job.
- `delay_minutes`, `daily_per_target`, `in_protection`, and a chance-band preview built on `ratio()`.
- Op **groups** (spell books): a `group` on each op, a setting for how many groups an empire may pick (changed by
  modifiers), a page to pick them for good, and a `mayCast(EmpireState, $op)` hook like `mayTrain`.
- Op **tiers**: ops learned in order, with a ruleset-decided unlock (`seventh`'s devise action, item 10) and a lost
  tier possible, stored per empire.

## 17. Treaties that are uneven and reach across empires

*Required.* **Why.**

- `glassfalcon`: a protector pact where the protector lends 20% of its defence and the protected pays 10% of its
  monthly income (at most one such pact, whichever side); free trade that lowers wages only for the larger partner and
  costs it approval; a cultural pact worth more with a larger partner and growing the longer it lasts; a
  non-aggression pact that cancels a military alliance's help against that partner.
- `shires`: free trade (limit 2) raising the income ceiling, more with a bigger partner; a technology pact (limit 2)
  giving a fifth of each research day the partner spends; non-intervention (limit 3), under which the two never fight
  and which overrides a military alliance; after a war, peace must be signed before any other treaty; an ally sends
  20% of its army.
- `sovereign`: one defence pact lends only soldiers, at a higher share, another only heavy cruisers; a custom treaty
  where the two players set the soldier and cruiser shares; light cruisers never count; the proposer picks the length
  in days; trade only between treaty partners, carried by carriers both ways.
- `baronies`: a technology agreement passing on part of the partner's tech; free trade spreading low morale between
  partners; protective trade making deals cheaper and safer.
- `seventh`: one sworn enemy and one sworn ally at a time, changed freely; the enemy can't also be the ally, and a
  miracle or banishment needs a declared enemy.

Treaty `modifiers` are fixed and the same for both sides, `helpers()` doesn't look at the helper's own treaty with the
attacker, signing any treaty ends a war, and the tick knows nothing about partners.

**What I need.**

- Treaty roles (proposer and acceptor) with settings per role, and a tribute share of income moved each tick.
- Limit groups (one limit across several treaty types).
- `treatyModifiers($type, $role, $me, $partner, $hoursHeld)`, and partner summaries (type, land, score, today's
  action) on `TickContext`.
- `shares`: a share of the partner's action of a kind (research), added to mine.
- `blocks_defend` (one treaty overrides another's help) and `requires` (peace after a war before any other).
- `defend` as unit => share, and a unit flag `lends: false`.
- Custom treaties with proposer-set shares and length, within bounds.
- `trade.requires_treaty` and `trade.transport` (unit => carrying capacity).
- A limit on declared wars (one sworn enemy at a time), with the declaration in the news.

## 18. Trade and protection gaps

*Required unless marked.* **Why and what I need.**

- **Units in trade deals and player listings** (`baronies`: the original's market lists every unit type, and
  specialisation assumes barons trade units). `TradeService` and the player market take resources only.
- **Protection that blocks more than attacks** (`shires`: protection stops a new county attacking, trading and being
  attacked, 60 turns by default; `sovereign`: protected empires may not trade, and only spying is allowed). Protection
  is checked only in `CombatService` and the land market. A `protection.blocks` list in config: attack, ops, trade,
  aid.
- **A transfer hook** (`glassfalcon`: food, weapons and runes in a deal decay in transit unless the receiver has one
  building; troops traded fall to 50% quality). `onTransfer()` for trade deals and aid, changing the goods or the
  receiver's state.
- **The land market's per-turn cap in ContinuousWithActions** (`sovereign`): the cap resets only when `turns_used`
  changes, and buying costs no turns there, so it needs a time window instead.
- *Optional:* listings that can't be withdrawn (`glassfalcon`); a limited military market with a daily supply
  (`baronies`' "buy military: limited" setting).

## 19. Workers a player hires

*Required for `glassfalcon`.* **Why.** The whole economy runs on eight jobs, filled from the people. Unemployed
people still eat but draw no wage (15 silver for the employed). A new hire starts at skill 5.0 (7.0 for the starting
workers, and with one building), rising each month to 10.0; output scales with skill (5.0 makes half). Moving a
worker to another job resets their skill. Jobs are in the schema, the state and `produce()`, but no service, page or
API action lets a player assign workers.

**What I need.** A worker service with a page and API action to hire and fire, capped at the people free to hire;
workers trimmed when the population falls (famine, capture, disease); optional `jobs.<key>.skill` settings (`start`,
`first_start`, `max`, `rise`), stored per job and multiplying output; an `onHire` hook to change the starting skill.

## 20. A building queue, building acres and demolishing

*Required.* **Why.** `glassfalcon` builds one improvement at a time, each taking time and taking acres off the
housing land (those acres can't be captured). `shires` builds on unused acres only (explore adds about ten a day),
and both originals let a player tear a building down to free its acres. Building is instant in 0.1 and there is no
demolish action.

**What I need.** A per-building `build_turns`; `construction.slots` (unlimited by default, so building stays instant
without it), the queue advancing in the tick; a per-building `acres`, taken from free land; a demolish action with an
optional `refund` share, a page and an API action.

## 21. Upkeep debt

*Required for `glassfalcon`.* **Why.** Each month 25% of the expenses (silver and food) is due at once, and missing
it causes unrest; the rest may be paid now or later from a page, unpaid debt gaining interest each month; an auto-pay
toggle pays it all.

**What I need.** In `payUpkeep()`: `due_share` and `interest` settings, debt stored per resource, a "pay debt" page
and API action, an auto-pay setting per empire, and `unpaid` set only when the due share is missed.

## 22. Bonuses that add, more modifier names, and daily limits per empire

*Required.* **Why.** `glassfalcon` is full of "+1 a year" and "+2 approval points" bonuses that multipliers can't
express, and its races and buildings change the daily limits: attacks a day (7, races -2 to +3, one building +1, a
hostile spell cuts them for a while), spells a day (15 across all spells, races -3 to +4, buildings +2 or +3, one race
building unlimited, the scrying spell exempt), turns a day (races ±1), and at most one earthquake a day on a target.
It also needs modifiers for wages only (races 0% to 110%; one treaty lowers wages), storage that stops decay (about 3%
a month without it), market prices per empire, one unit only, magic defence apart from magic attack, one spell book,
and spells failing in secret. `baronies` and `sovereign` need per-unit modifiers too (item 14).

**What I need.**

- Additive keys alongside the multipliers: `+attacks`, `+ops`, `+turns`, `+books`, and ruleset-named stats.
- New modifier names: `wage`, `decay.<res>`, `price.<res>`, `attack.<unit>`, `defence.<unit>`, `magic_defence`,
  `magic.<group>`, `exposure`.
- `combat.max_attacks` and a new `ops.max_per_day` (with exempt ops) read through each empire's modifiers; a
  per-target daily cap for an op; a per-empire bonus to turn accrual (TurnService accrues turns in one set-based update
  today).

## 23. Daily titles and an award with powers

*Required.* **Why.**

- `glassfalcon`: each day the top score holds the award, or nobody if no one is good enough. The holder gets +10%
  for all workers and +30% for scientists, approval rising each month, a scrying spell that always works, and a score
  that falls faster, so the award changes hands.
- `sovereign`: each day the top score, most planets and top net worth win a title, worth 5, 1 and 1 points; a
  tournament mode with fixed dates ranks the round by points, hidden until the end.

`daily_prize` gives resources to the top empires by score, once a day.

**What I need.** Several daily categories (score, land, net worth, any ranking column); a minimum to qualify; a
holder flag on `EmpireState`, taken from the last holder, with timed effects for the holder; a points tally per round,
and an option to rank the round's end by points; the holder on the front page; a Hall of Fame honour for days held.

## 24. Net worth and extra ranking columns

*Required for `sovereign`, optional for `cornerkings`.* **Why.** `sovereign` keeps score (population, planets,
battle wins and losses) and net worth (assets) apart: net worth sets a daily title, drives upkeep in one price mode,
and shows in the rankings and spy reports. `cornerkings`' rankings show daily profit (the score) and the number of
cooks.

**What I need.** A `networth()` hook, stored and ranked like score, and `rankingColumns(EmpireState)` returning
labelled numbers for the rankings page.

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

## 27. Offers a player answers, and random events

*Optional.* **Why.** `sovereign`: agents (with more agents than planets) sometimes find a black-market superweapon
for sale, and travelling traders offer goods. `glassfalcon`: random events for the whole round once a game year, and
per-empire offers to accept or decline, such as cheap mercenaries.

**What I need.** A pending offer the tick, the daily run or a task posts to an empire, with a price and an expiry,
accepted on a page (paying) or left to lapse; and a hook for round-wide events once a game year.

## 28. Sections and units made optional or limited

*Required, small.* **Why and what I need.**

- **`population` and `unrest` optional** (`cornerkings` has no people, food, tax or unrest; `seventh`'s followers
  are its population but it has no unrest). `RulesetSchema` requires `population` (start at least 1) and
  `unrest.levels`, so these games would show a tax page and an unrest ladder that mean nothing. Let both be left out,
  as `land`, `units` and `buildings` may: the tick skips feeding, growth, tax and unrest, and the pages hide them.
- **Unit `buyable: false`** (`sovereign`'s light cruisers and mothership come only from research), a switch to turn
  off buying military (the original's "build only with supply planets"), and a unit `max` (one mothership).
- **Releasing land for nothing** (`sovereign`'s planets can't be sold, only released).

## 29. Modules that change an empire

*Required for `cornerkings`' casino, optional for the others.* **Why.** `cornerkings` has six casino games
(blackjack, dice blackjack, craps, roulette with eight bet types paying 1:1 to 36:1 where 0 and 00 always lose, slots,
and a push-your-luck dice duel), the top bet cash ÷ 40, 5 minutes a game, cash only, closed to a broke player. They
would make a good shared `casino` module, also usable by a Saga inn. `sovereign` has a pick-five lottery and a daily
jackpot (growing by less than each ticket costs, the overseer paying 12% of the prize). A `baronies` bank could also
be a module. Today modules write only their own tables and have no turn-end or daily hook points, so they can't take
or pay a bet.

**What I need.** A host API a module calls: the stake resource, the bet cap, the turn or minute cost and whether the
player may play now (each with a ruleset filter); `settle($empireId, $stake, $payout)` inside the empire's
transaction; server-side state between moves (blackjack hits and stands); the random source; a log; and module hook
points `empire.turn_ended` and `round.daily`.

## 30. Group attacks and nations

*Optional.* **Why.** `shires`: several counties pool armies against one county, or against a whole nation, for a
smaller share each of the spoils; in league play each server is a nation that elects a president, who sets relations
with other nations. `glassfalcon` and `baronies` have group attacks too (also between servers).

**What I need.** A joint attack an alliance member opens, with a join window, pooled units and a split of the gains;
later, an alliance leader chosen by vote and relations set between alliances. Full value comes only with play between
servers.

## 31. Smaller things

*Optional.*

- Number fields that accept "3K", "6M", "50%" and "max" (`sovereign`; the plan lists this).
- News switches: show failed ops, hide victims' names, show raider raids, show civil wars that lose over 30% of
  planets (`sovereign`).
- Anonymous messages (`sovereign`).
- One "since your last visit" report summing the ten-minute ticks (`sovereign`).
- Timed effects added by the tick (`empire_effects`) for temporary research bonuses (`sovereign`).
- Effects that last for the target's turns rather than wall-clock minutes (`glassfalcon`; minutes are close enough
  while a day is a year).
- A dry-run tick for budget, farming and approval forecasts, with an itemised cost list on `TickReport`
  (`glassfalcon`).
- A turn cost for looking at pages (`cornerkings`' original charges 5 minutes to look); I'd rather drop it than build
  it.

## Done in RealmForge 0.1.0

These were items 1-4 here and are in RealmForge 0.1.0:

1. **A battle hook for rulesets:** `attackPower()` and `battleOutcome()` (Dragonsys/realmforge#40, #41).
2. **The new ruleset keys** in the engine's docs and code (#42, #43).
3. **A README in every engine package** (#42, #43).
4. **A ruleset's own config sections**, documented in `docs/RULESETS.md` (#42, #43).

## What each ruleset does itself

So the engine doesn't build them, these live in the rulesets' own classes, with 0.1's hooks or with the items above:

- **`baronies`:** nuclear and chemical damage in `battleOutcome`; taking everything from a defender with no army; win
  points added to the score; tech measured against land, and tech cutting food spoilage; bank interest per turn on a
  savings resource (once item 9's move action exists); guerrilla strikes through `attackPower` (a RealmForge addition,
  not in the original).
- **`glassfalcon`:** approval as a meter (item 8) mapped onto the ladder; research build-up and its modifiers; race job
  output; unit-to-unit training buildings; a bank building at 2% a month; race starting buildings, races with no
  buildings and free buildings; capture rules in `battleOutcome`; the award holder's faster score decline; the
  "month n of N" calendar in wording.
- **`sovereign`:** output smoothing, pollution and tourism (with item 8); population births, education, emigration and
  crowding in `grow()`; civil war, upkeep and prices; the eight unrest levels' effects; housing limits, command-ship
  growth and research breakthroughs; superweapon damage and the overseer's sanctions in `battleOutcome`; battle points
  in the score; the food market's holdings rule.
- **`shires`:** farming and mining only on their days through `modifier()`; per-head income climbing toward a ceiling;
  tax slowing growth and famine crumbling the county; morale (item 8); five research areas; buildings that need a free
  acre (`cannotBuild()`); the four special attacks' damage in `battleOutcome`; auto-play by days of food.
- **`cornerkings`:** cooks and the vendor's state in `extra`; every price and chance in its own config section; daily
  profit as the score; sabotage's poor business as a timed modifier; examining a rival as an item-10 action.
- **`seventh`:** followers, energy and respect as resources; miracle power from followers against the target's, and
  how many followers convert; the devise rule; the final battle's daily losses.

## A suggested order

What unblocks a first playable version of each ruleset, so the engine can plan its releases:

- **`baronies`** (already playable): 5, 7, 8, 15 and 14, then 18 and 16, then 9; 6 last.
- **`glassfalcon`:** 19, 20, 21, 22 and 16, then 11 and 23, then 17 and 14.
- **`sovereign`:** 10, 11 and 14, then 15, 16, 17 and 24, then 5, 9 and 23.
- **`shires`:** 13, 14 and 16, then 17, 18 and 20.
- **`cornerkings`:** 10, 11, 12, 25 and 28, then 29 for the casino.
- **`seventh`:** 10, 15, 16, 25, 26 and 28.

Items 8, 10, 11, 14 and 16 are needed by four or more rulesets each, so they unblock the most.
