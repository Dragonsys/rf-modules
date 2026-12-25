# Ruleset ideas

Games that could become RealmForge add-ons later, beyond the rulesets already planned in RealmForge's
[REALMFORGE_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md) (empire),
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md) (character RPGs) and
[TRADERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/TRADERS_PLAN.md) (space trading). Nothing here
is scheduled. An idea moves into one of those plans when I decide to build it.

Every ruleset is a clean-room remake (RealmForge's `docs/CLEAN_ROOM.md`): its mechanics come from the original's rules,
help and play, never its code, and every name and line of text is new. Open-source code is no exception: its licence
covers the code, which we don't copy. Where no original can be studied, a game here is a new design on the same
premise, and its README says so instead of "Based on". Games I looked at and set aside are in
[RULED_OUT.md](RULED_OUT.md), with the reason and the kind of framework that would suit them.

Last reviewed 2026-12-24. After the table come game families that RealmForge doesn't have yet, feature ideas for the
RPG and Traders families, and then what a world built as data, as in LORD II, would look like in RealmForge.

## The ideas

| Idea | Family | Based on | Source code | What it adds | Fit |
|------|--------|----------|-------------|--------------|-----|
| OpenDominion | empire | *Dominion* (Kamikaze Games, about 2000–2012), as remade by [OpenDominion](https://github.com/OpenDominion/OpenDominion) | yes, AGPL-3.0, active | the world ticks hourly and orders take 9–12 hours; realms of players with an elected monarch who declares war; seven land types; capped castle upgrades; 21 races; research, wonders and heroes; 12-day rounds | its own ruleset |
| Space Merchant Realms | traders | [Space Merchant Realms](https://www.smrealms.de/) | yes, [smrealms/smr](https://github.com/smrealms/smr), AGPL-3.0, active | trade routes between ports, races with their own ships, gangs holding planets, alliances and fleets, a universe generator for new games | its own ruleset, or modes of `traders` (see below) |
| Dark Galaxy | empire, on a map | *Dark Galaxy*, as carried on by [Infinite Conflict](https://www.infiniteconflict.com/) | no (the game is online only); [dgro](https://sourceforge.net/p/dgro), a public-domain copy of the old Dark Galaxy, is unchecked | one turn an hour over 90-day rounds; worlds on a hex map of systems, up to about 100 each with their own queues; fleets that travel turn by turn; a research tree; combat with no luck; alliances timing landings on one turn | its own ruleset; many numbers will be my own |
| Deep Space: Eternal Conflict | empire, on a map | [Deep Space](https://universes.deep-space.app/), an OGame-style game | no | planets, research and ships in the OGame style | a mode of the Dark Galaxy ruleset |
| Once A Day Dynasty | empire | [Once A Day Dynasty](https://onceadaydynasty.com/) | no | one turn a day, each a year; orders sealed during the day and resolved for everyone at midnight; a regent plays for you when you're away | a turn mode for any empire ruleset first |
| Imperia Borealis | empire | [Imperia Borealis](https://dev.apparatengames.com) (Visby Wild Crew AB) | no | a medieval estate with a running economy; parishes on a map that alliances conquer; three-month seasons | a mode of `shires`, or a new design |
| Solarister and Torn | traders (Solarister), saga (Torn) | [Solarister](https://solarister.com/), which is inspired by [Torn](https://www.torn.com/) | no | Solarister: hauling between planets in real time (Earth to Mars 80 minutes), contracts, police checks, pirates, a daily dungeon. Torn: a crime RPG | Solarister as a mode of `traders`; Torn as a later saga idea |
| Dragon Knight | saga | *Dragon Warrior* (NES), as remade by [Dragon Knight](https://github.com/renderse7en/dragon-knight) | yes, MIT, abandoned in 2006 | explore, fight, heal, towns and spells, kept small | a mode of `wyrmhaven`, or a starter ruleset |
| World of Phaos | saga | [World of Phaos](https://github.com/CarnosOS/PhaosRPG) | yes (licence file not read) | towns with an inn, blacksmith, bank, market and arena; travel by ship; clans | ideas for `halvenreach`'s towns and for clan modules |
| MetalDerby and DBWorld | saga | [MetalDerby](https://metalderby.mistyfrog.studio/) and [DBWorld](https://dbworld.mistyfrog.studio/), one game with two skins | no known source code | one character's stats and gear (parts and equipment bought and upgraded); duels against real players for their cash; jobs for money; training; a casino with dice and a daily draw at a set hour (the lottery module already does a daily draw); teams with team wars scored every three days, and an individual war every three days; long-term challenges with tiers; buildings that give permanent bonuses for experience; a bank that protects cash from rivals; 90-day seasons where everyone starts from zero and the best go to a hall of fame | Saga, one ruleset with a theme of my own (DBWorld's borrows from a famous anime, so I take mechanics only). The cross-game "game war", where two games on one server score against each other, doesn't fit, because an install runs one ruleset; see [RULED_OUT.md](RULED_OUT.md) |
| A LORD II-style explorer | saga, with maps | *LORD II: New World* (Seth Robinson, 1992, a BBS door game) | no | a world of screens of terrain cells (grass, rocky, forest, water, ocean, walls); one step per click, spending the day's turns; places on cells that warp you or run an event (shops, inns, castles); safe screens with no PvP, and PvP settled in one request; owned castles and landmarks; a bounty board; the daily reset; who is on your screen when the page loads | Saga's tile maps, and needs the map gaps in [ENGINE_CHANGES.md](ENGINE_CHANGES.md) (size, several maps, cell contents). What would carry over is in [Building a world as data](#building-a-world-as-data-ideas-from-the-lord-ii-explorer). An original world and my own events, with none of its scripts copied. Walking live by keypress is in [RULED_OUT.md](RULED_OUT.md) |
| Worldkampf '72 | empire, on a map | [Worldkampf '72](https://worldkampf.com/) | no | a 150 x 75 tile map of a planet (11,250 tiles); realms claim tiles, found several towns and train armies that march tile by tile at a speed set by each tile's terrain (mountains x4, swamp x2, forest x1.3, roads x0.5 in place of the terrain, rails x0.2, rivers add, enemy land x2); declarations of war and rights of passage; battles fought in volleys over game time; vassals and treaties; expeditions and colonies on other planets | only with big engine changes (the map gaps in [ENGINE_CHANGES.md](ENGINE_CHANGES.md)); a smaller version could run on the 0.5.0 map and its rules (batches 3 and 4) |
| Terra: Return to Earth | traders | [Terra](https://www.terrareturntoearth.com/), inspired by *Minethings* | no | an idle MMO on a post-apocalyptic Earth: timed mines of a dozen kinds bring up fragments that players collect into sets (melds); thirteen professions to switch between (miner, trader, pirate, highwayman, guard, bounty hunter, pilot and more); an open market where every price is a player's; hauling between ten cities by land and sea, with pirates and highwaymen on the routes and sea fights for the cargo; an oil field that players build and contest every hour; factories and banks | `traders`: cities as places on a graph map, hauling and robbery on the routes, a player market; professions are a new idea (a role a player can switch). The hourly contest fits an hourly tick |
| Dagen Life | saga | [Dagen Life](https://dagen.io/en/news/dagen-life-idle-evolution-free-trial/) | no | an idle creature-raising game: a creature grows from a single cell while you are away; organs (fins, horns, tails) that change how it looks, moves and fights, worn and swapped; short automatic battles with the odds shown; a player market for organs with buy orders; chapters (lake, then sea) that open new areas; no penalty for being away | `saga`, one creature instead of one hero: growth that accrues offline, parts as gear in slots, automatic battles. A live commercial game, so ideas only (organs as gear, odds shown before a battle, buy orders on the market) |
| Dunewalker | traders, on a map | [Dunewalker](https://dunewalker.eu/) | no | a persistent desert world: oasis towns, wells that run dry, salt mines, caravan wrecks and ruins with treasure; journeys that take real time on a grid map, during which you may leave; computer-run caravans and raider bands that move across the map; water, time of day, seasons and sandstorms; prices moved by the players; a new world each season with a hall of fame | `traders` on the 0.5.0 grid map with travel time (batch 4). Things that move on the map by themselves (caravans, raiders) and weather need [ENGINE_CHANGES.md](ENGINE_CHANGES.md) item 41 |
| Vampires! The Dark Alleyway | saga, with maps | [Vampires! The Dark Alleyway](https://quiz.ravenblack.net/bloodhowto.html) (RavenBlack) | no | a city of 100 by 100 streets, with blocks of buildings you cross by alleyways and squares too crowded to enter; up to 50 action points, one back every half hour (fewer while low on blood, more as blood grows); a step, a drink or a word costs a point; humans in the street to drink from, for one to three pints and their money; a pint from another vampire, once until they move; transit stations, pubs, shops and hidden buildings; powers bought or found (points back sooner, more points, robbing, finding a rival, sending a message from afar, discounts, a neutral stance that trades fighting for safety); a vampire who stays still for days fades from sight; the player who brings in a new player gains blood | Its own Saga ruleset on a map, and the base for a vampire ruleset that the rows below feed. A 100 by 100 city needs [ENGINE_CHANGES.md](ENGINE_CHANGES.md) item 32 (0.5.0 maps stop at 2,500 cells), and buildings and other vampires in a square need items 38 and 39. A smaller city fits 0.5.0 |
| Reign of Blood | saga | [Reign of Blood](https://reignofblood.net/) (a one-person game, since 2006, never reset) | no | a text vampire RPG: hunting and battles against players and the computer, quests in daily, monthly and seasonal sets, covens that wage coven wars, ranks to climb, achievements, play at your own pace | ideas for the vampire ruleset: daily quest sets, and covens as its clans |
| BiteFight and Lamentosa | saga | [BiteFight](https://gameforge.com/en-GB/games/vampire-vs-werewolf-game.html) (Gameforge, 2006) and [Lamentosa](https://pt2.lamentosa.com/), which grew from it | no | vampires against werewolves, a side chosen for good. Lamentosa adds: PvP in rounds (four attacks, then 20 minutes' wait), a win takes 5 to 10% of the loser's gold, battle reports to learn from, PvP points that buy and raise spells from level 10, a master chosen at level 10 who teaches skills, a daily boss fought as a group, clan wars with sabotage, a tournament each month (from the 1st, for ten days), and a leader each side elects every month, who gets strong items and may send others off a battlefield | a two-sided mode of the vampire ruleset (vampires against werewolves); the monthly election could be a module any family uses. Lamentosa's daily live group battle is in [RULED_OUT.md](RULED_OUT.md) |
| Vampire Wars | saga | *Vampire Wars* (Zynga, on Facebook, 2008 to 2012) | no; the game is closed | energy that refills on a timer pays for missions in tiers; stamina pays for fights with players near your level; a bank that keeps blood safe for a 10% fee; minions that bring in blood; abilities with upkeep; clans whose members can't attack each other; three kinds of vampire that trade how fast energy comes back against other strengths | ideas only, for the vampire ruleset: tiered missions, the bank's fee (the moneylender module is close), upkeep, kinds of vampire |
| Blood Wars | saga | *Blood Wars* (BW Team, Poland, 2006), in several languages and realms | no | vampires fighting over the last city after a nuclear war; I haven't yet read how it plays | to read before deciding; a ruleset would need another name, since a card game shares this one |
| The Reincarnation | empire | [The Reincarnation](https://wiki.the-reincarnation.org/), with servers of different paces (Arch, Guild, Solo and others) | no | a mage rules a kingdom; turns build up while you are away (one every 7 minutes on the faster servers) to a cap of 150 to 200, spent once or twice a day; five orders of magic (colours), chosen for good at the start, each with its own spells and units; buildings, resources, exploring for land and recruiting; spells to research, items and enchantments to run, track and dispel; battles with stack sizes, initiative and accuracy, and limits on attacks; guilds and allies; a chronicle of who attacked when; heroes, an arena and a black market; rounds of a few months that reset, or end early when seven mages cast the last spell together; a hall of the best mages | Its own empire ruleset, on the ContinuousWithActions turn model (turns that build up, as in `sovereign`). Compare it with `glassfalcon`, which also has spells, before deciding. The early end by a shared spell could be a round goal |
| Ardeneth | traders and saga | [Ardeneth](https://ardeneth.com/) | no; in development, with nothing playable yet (its roadmap of 14 December 2026) | a sci-fi MMO with no classes: careers as ways to play (trader, fleet officer, bounty hunter, company owner, hauler, faction leader); trained stats for fighting on foot and separate piloting skills; crime that spends Nerve and can end in jail; player-made bounty and transport contracts; mining, research and factories in one supply chain, with computer-run shops for basic goods only; protected trade lanes and riskier outer systems; piracy, and boarding that turns into a fight on foot; factions that contest districts, cities and planets and tax the markets they hold; timed activities instead of an energy bar | Ideas only, for now. For `starlane`: player-made contracts and escorts, protected and risky lanes, and a production chain. For Saga: careers instead of classes. To look at again once it can be played |

## Ruleset or game mode

A **ruleset** is a whole game with its own setting. A **game mode** or **modifier** changes how one ruleset plays for a
round, and a server picks it when the round starts. `starlane` has pluggable modes and modifiers already
(TRADERS_PLAN.md: Blitz, Citadel Control, Pirate Havens, Smuggling, Scarcity and more). The empire family has modules,
which can add a mode. An idea earns its own ruleset when its setting and its core loop both differ; otherwise it's a
mode.

**Better as `starlane` modes or modifiers (the Trade Wars 2002 and bnt-enhanced remake):**

- **Solarister** → a *Haulage* mode: flights in real time instead of turns, hauling and bounty contracts, police
  checks. `starlane` already has the law, bounties and contraband, so the mode is mostly the clock and the contracts.
- **Space Merchant Realms** → it plays much like `starlane`. Its races with their own ships, gang-held planets and
  alliance wars could each be a `starlane` mode or modifier. It earns its own ruleset only if, read in full, its loop
  turns out clearly different.
- **Dark Galaxy and Deep Space** don't fit as `starlane` modes: their game is building planets, not trading. But their
  map, travel and planets are closer to the Traders engine's sectors and travel than to the empire engine, so they
  could run on the Traders engine as their own ruleset, if that is less work than giving the empire engine a map.

**Better as empire modes or modules:**

- **Once A Day Dynasty**'s sealed orders resolved at midnight is a turn model more than a game: a "one turn a day,
  resolved together" mode that `sovereign` (a year a turn) or `glassfalcon` could offer. It can become its own
  ruleset later.
- **Imperia Borealis**'s parishes held by alliances fit `shires` as a mode: a map of parishes that alliances fight
  over.
- **OpenDominion**'s realms (players grouped, a monarch, wars between realms) could be a module any empire ruleset
  offers. OpenDominion itself stays its own ruleset, because its hourly world and seven land types change the core
  loop.

**One vampire ruleset, not five:**

- **Vampires! The Dark Alleyway** is the base: its city, action points and blood are the core loop. **Reign of Blood**,
  **BiteFight**, **Lamentosa** and **Vampire Wars** play much alike (one vampire, PvP for blood or gold, clans), so
  they feed that ruleset instead of each becoming its own. Vampires against werewolves is a mode of it, and a
  side's monthly elected leader is a module. **Blood Wars** joins the same ruleset unless, once read, its loop is
  clearly different.

**Rulesets already built or planned:**

- **`frontier`** (Planets: TEOS) → a mode of `starlane`; TRADERS_PLAN.md already leaves that open.
- **Dragon Knight**, if done, → a mode of `wyrmhaven` (a smaller, classic dragon quest), not its own ruleset.
- **`baronies` and `sovereign`** (Barren Realms Elite and Solar Realms Elite, by the same author) share a design but
  differ in setting, turn length and nearly every system, so they stay separate rulesets.
- **`glassfalcon` and `shires`** are both medieval counties, but their races, spells, building trees and way of
  spending a day differ, so they stay separate. `shires` is where medieval modes (parishes) would go.
- **`cornerkings` and `seventh`** have no near neighbour and stay rulesets.

## Possible new families

RealmForge plans three engine families: empire, saga and traders. Most games still fit one of them: crime and
energy RPGs (Torn, Vampire Wars) and idle or creature-raising games (Dagen Life) are Saga; markets of goods are
Traders; farm and town builders are Empire. These three kinds of game would each need a family of their own. None is
planned; each would get its own plan in RealmForge, as Saga and Traders did, if I decide to build it.

| Family | What it is | Games of the kind | Why it fits RealmForge | What would be new |
|--------|------------|-------------------|------------------------|-------------------|
| Manager | Run a sports club: a squad of players with skills that grow with training and age, a youth team, transfers bought and sold between players, a ground and its income, and matches the server plays out a few times a week in leagues with promotion and relegation | online football managers such as *Hattrick*, and managers for other sports | A visit or two a day to set the line-up and training, then the results at a set hour. A league season is a round, and a season's table goes to the Hall of Fame | Simulating a match from two line-ups and tactics; leagues and divisions with fixtures, promotion and relegation; a squad of many people for each player; a transfer market with bids and deadlines |
| Orders | Everyone writes sealed orders for their units on a map during the day, and the server resolves them all together at a fixed hour, so no one gains from logging in first | the play-by-mail tradition: *Diplomacy*, *Atlantis*, *Olympia*, *VGA Planets* | One turn a day fits short sessions best of all. The 0.5.0 map, rounds and news already exist, and the empire family's daily run already happens at a fixed hour | Orders written per unit and kept until the turn is resolved; moves that clash or bounce, resolved all at once; a turn report for each player; a deadline, with idle players' units holding still. Once A Day Dynasty's sealed orders (above) is a small step towards it |
| Tabletop | Turn-based board and card games played in matches: each player moves when they log in, and a match lasts days. Many matches run at once, with ladders and tournaments | correspondence chess and other board games by mail, and asynchronous card duels | Each move is one short visit, and the engine's accounts, messages, ranking and seasons carry over | A match as the unit of play instead of a round-long world; a rules engine for each game; turns between two or a few players; matchmaking, ladders and tournaments. Its fit is the weakest of the three |

## Feature ideas for the RPG and Traders families

These are features for the Saga (RPG) and Traders families, not games. The first three were written as feature ideas
for my own games. Those designs are mine, so they can be reused as designs; names from the original LotGD and BlackNova
Traders are not. The rows marked "seen in" are features common to the genre that I noticed in another game. They are
written here as general ideas, and anything built from them takes nothing from that game: none of its names, text or
numbers. Each would be a module that a server can turn off, so any ruleset in the family can offer it.

| Idea | From | Saga (RPG) | Traders |
|------|------|------------|---------|
| Daily contracts | [LotGD Resurrection Enhanced #39](https://github.com/Dragonsys/lotgd-resurrection-enhanced/issues/39) | Three small goals each game day, reset at the new day, for a reward: win a hard fight, bank gold before the day ends, find a forest event. The goals, rewards and count are settings | The same daily goals in trading terms: trade at a given port, sell a load at a profit, scan a sector |
| Courier contracts board | [bnt-enhanced #78](https://github.com/Dragonsys/bnt-enhanced/issues/78) | Deliveries between towns or places, for rulesets with travel (`halvenreach`, `wastes`) | A board at ports with jobs such as "deliver 500 ore to sector N within T turns". Contracts can be accepted, delivered, expire or fail (with a penalty or alignment loss). NPCs and players can post them, and a player's reward is held in escrow until delivery |
| Bounty and notoriety board | [LotGD Resurrection Enhanced #40](https://github.com/Dragonsys/lotgd-resurrection-enhanced/issues/40) | A board at the inn listing the realm's most wanted: players who attack others at the inn, and players hoarding gold. It is ranked by a notoriety score the module keeps from PvP and inn attacks | A notoriety score on top of the public bounty board TRADERS_PLAN.md already has, ranking the most wanted captains |
| Roaming bosses | seen in [Nullvald](https://www.nullvald.com/) | A few strong monsters that move from one hunting area to another on a timer. A notice says when one has appeared and where, and the realm counts how many each player has beaten | A raider flagship that moves between sectors, announced on the news when it is sighted |
| The winner's choice | seen in Nullvald | After beating another player, the winner chooses: take the loser's carried gold, send them to the temple to heal (out of play for a while), or let them go for extra experience | After winning a fight in space: seize the cargo, tow the ship to a port for a ransom, or let it go for reputation |
| Shield after a robbery | seen in Nullvald | For a while after being robbed, what a player still carries can't be taken again, so one player can't be stripped by several in a row | After losing cargo to an attack, the rest of the hold is safe for a few turns |
| Guild armory | seen in Nullvald | A guild keeps spare weapons and armour that members borrow for a day's missions and give back. The guild also has a shared chest for helping members | An alliance hangar that lends spare ships or fittings to members |
| Meals that boost you | seen in Nullvald | The inn sells meals that make you stronger against monsters for a few minutes, a small spend before a hunt | Port services (a tune-up, a better crew) that help in the next few fights or trades |
| Training preview | seen in Nullvald | Before spending energy on training, the page shows what each choice will give | Before buying an upgrade, the page shows the ship's numbers before and after |

In both families, claiming a bounty or a contract reward is a confirmed form handled on the server, so it can't be paid
twice. The courier board is also the contracts half of the Solarister *Haulage* mode above.

## Building a world as data: ideas from the LORD II explorer

I studied *LORD II: New World* from its world-building docs and its stock world, and played part of it. Its engine is
fixed. A world is data: screens of terrain cells, hotspots on those screens, an item list and short scripts for the
events. Its authors could build whole new worlds without touching the engine, and could share add-ons (IGMs) that put
in screens and scripts and take them out again. That is the shape a Saga ruleset with maps would take. These are the
ideas worth keeping, written as general designs: anything built from them uses none of the game's names, text, maps or
scripts.

**What fits RealmForge well:**

| Idea | How it would work in RealmForge |
|------|---------------------------------|
| A world as data | A ruleset package of data plus a few classes. Each screen is a map record (name, cells, hotspots, a safe flag, an encounter table), kept in config or a migration, with the items in a ruleset item list |
| Typed hotspots | Each hotspot either warps (map, x, y) or runs an event (a key). A warp is a place with a target map and cell ([ENGINE_CHANGES.md](ENGINE_CHANGES.md) item 33); an event is a handler. This is the feature that makes a world feel big, and it is all data |
| Shops as lists | A shop is a list of item keys and a price rule, and the engine does the buying. The same pattern covers banks, healers (price by missing HP), inns (a safe room at a set price) and travel offices (tickets as items) |
| Quest state as named flags and counters | The original gives each player 99 numbered values and 99 flags, and every quest is built from them. A per-character store of flags and counters with named keys is as expressive and much easier to write |
| Daily limits | Turns, one level-up duel, a few delivery jobs, a gamble limit, one shrine visit: each is a counter reset by the daily run. This fits the daily-turns model Wyrmhaven already uses |
| The level-up duel | To level up, the player duels a scripted opponent. Win and the stats rise by a set amount; lose and no other try that day. A Saga ruleset hook |
| Encounter tables by zone | A chance per move of meeting a monster from the zone's weighted table (HP, attack, defence, experience, gold), plus a smaller chance of a roadside event. Harder zones further out give the difficulty curve |
| Delivery jobs | A job giver hands out a parcel with a destination, a deadline day and a bonus for same-day delivery. A Saga module with its own table (module API 2, `needs_ruleset_entry`), or a ruleset feature. It matches the courier board above |
| Owned castles and landmarks | A place with a price, a treasury, a visitor password and a sell-back value, which mails the owner on every deposit or withdrawal. Fits owned places with a treasury and notices |
| Bounties and safe screens | A bounty is money held and paid to the killer. "Safe" is a flag that the attack rules check ([ENGINE_CHANGES.md](ENGINE_CHANGES.md) item 38). Both are small and clean in a turn-based game |
| Sleeping players | A player who logs off stays where they stopped, and others can attack them there. Inns are the safe place to sleep. This is the duelling of sleeping players that Wyrmhaven describes |
| Endings through quest chains | Two endings, reached through chains of conversations gated by items and alignment. A good model for a ruleset's endgame: one quest ledger, a stage per chain. Winning doesn't reset the world, which suits a server that runs for a long time |
| Add-ons that clean up after themselves | The original's add-ons keep their state in their own store and never edit stock files. That is RealmForge's module contract with its own migrations. "Uninstall puts the original back" is worth offering too |
| A daily news log and mail | Every system event writes to the day's news, and mail also carries notices (bounties, gifts, castle events). This maps to "since your last visit" and mail |
| Gems for permanent stats | A rare currency earned from daily jobs and traded at one NPC for a stat potion. It caps how much power side content can give |

**What fits only partly:**

- **Walking.** In the original, each step costs a turn and happens live. Here a move is a click, or a short route at a
  cost per step, and the screen is a page. A day's thousands of turns would have to shrink, or one click would move
  several cells along a path.
- **Seeing other players.** It works as "who was here and when" ([ENGINE_CHANGES.md](ENGINE_CHANGES.md) item 39), not
  as live movement.
- **Encounter chances.** The chance per step becomes one roll per move.
- **Roadside events with choices.** These become pages in several steps, with their state saved between requests. That
  needs a small format for events.
- **Terrain that blocks or allows passage.** This needs per-cell data on the map ([ENGINE_CHANGES.md](ENGINE_CHANGES.md)
  items 34 and 38).

**What to leave out:**

- Real-time play on the map: polled positions, live hailing, one-to-one chat. This is already in [RULED_OUT.md](RULED_OUT.md);
  "on this screen now" lists and mail replace it.
- Text-mode screen drawing (ANSI colours and cursor tricks). HTML views replace it.
- DOS and BBS plumbing: file locking between nodes, door files, node setup, the registration scheme and the parts it
  locks.
- The script language itself. RealmForge keeps typed data and hooks, not an interpreter. An interpreter would be a
  second place for bugs and a security risk for third-party content.
- Numbered slots for stats (slot 7 for alignment, say). Use named stats.
- The original's adult scenes and its clean-mode switch. RealmForge's content rules decide; if the content is never
  written, the switch isn't needed.

**A possible package layout:**

- `ruleset.json` and the config: reset times, daily limits, the level table (the original's needs 100 × level² experience),
  the stat gains on levelling, death penalties (the original takes half the gold carried and a fifth of the experience,
  and locks the player out for the day), healing and inn prices.
- A `maps/` folder with one data file per screen: its cells, hotspots, safe flag and encounter-table key.
- Data for zones (monster tables), items, shops and quests (steps, flags, rewards, gates).
- `src/` for the few real behaviours: the level-up duel, the arena opponent, roadside event pages, castle ownership,
  the delivery-job generator and the bounty board.
- Modules for the optional extras that the original shipped as separate add-ons: a casino with a daily gamble limit,
  the bounty board, fishing and castles.

The world itself would be new, with its own names and map. Only the screens-and-hotspots shape and the mechanics'
numbers carry over.
