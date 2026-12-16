# Ruleset ideas

Games that could become RealmForge add-ons later, beyond the rulesets already planned in RealmForge's
[REALMFORGE_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md) (empire),
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md) (character RPGs) and
[TRADERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/TRADERS_PLAN.md) (space trading). Nothing here
is scheduled. An idea moves into one of those plans when I decide to build it.

Every ruleset is a clean-room remake (RealmForge's `docs/CLEAN_ROOM.md`): its mechanics come from the original's rules,
help and play, never its code, and every name and line of text is new. Open-source code is no exception: its licence
covers the code, which we don't copy. Where no original can be studied, a game here is a new design on the same
premise, and its README says so instead of "Based on".

Last reviewed 2026-12-15. The last section lists feature ideas for the RPG and Traders families.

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
| Dragon Knight | saga | *Dragon Warrior* (NES), as remade by [Dragon Knight](https://github.com/renderse7en/dragon-knight) | yes, MIT, abandoned in 2006 | explore, fight, heal, towns and spells, kept small | a mode of `wyrm`, or a starter ruleset |
| World of Phaos | saga | [World of Phaos](https://github.com/CarnosOS/PhaosRPG) | yes (licence file not read) | towns with an inn, blacksmith, bank, market and arena; travel by ship; clans | ideas for `honor`'s towns and for clan modules |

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

**Rulesets already built or planned:**

- **`frontier`** (Planets: TEOS) → a mode of `starlane`; TRADERS_PLAN.md already leaves that open.
- **Dragon Knight**, if done, → a mode of `wyrmhaven` (a smaller, classic dragon quest), not its own ruleset.
- **`baronies` and `sovereign`** (Barren Realms Elite and Solar Realms Elite, by the same author) share a design but
  differ in setting, turn length and nearly every system, so they stay separate rulesets.
- **`glassfalcon` and `shires`** are both medieval counties, but their races, spells, building trees and way of
  spending a day differ, so they stay separate. `shires` is where medieval modes (parishes) would go.
- **`cornerkings` and `seventh`** have no near neighbour and stay rulesets.

## Feature ideas for the RPG and Traders families

These are features for the Saga (RPG) and Traders families, not games. The first three were written as feature ideas
for my own games. Those designs are mine, so they can be reused as designs; names from the original LotGD and BlackNova
Traders are not. The rows marked "seen in" are features common to the genre that I noticed in another game. They are
written here as general ideas, and anything built from them takes nothing from that game: none of its names, text or
numbers. Each would be a module that a server can turn off, so any ruleset in the family can offer it.

| Idea | From | Saga (RPG) | Traders |
|------|------|------------|---------|
| Daily contracts | [LotGD Resurrection Enhanced #39](https://github.com/Dragonsys/lotgd-resurrection-enhanced/issues/39) | Three small goals each game day, reset at the new day, for a reward: win a hard fight, bank gold before the day ends, find a forest event. The goals, rewards and count are settings | The same daily goals in trading terms: trade at a given port, sell a load at a profit, scan a sector |
| Courier contracts board | [bnt-enhanced #78](https://github.com/Dragonsys/bnt-enhanced/issues/78) | Deliveries between towns or places, for rulesets with travel (`honor`, `wastes`) | A board at ports with jobs such as "deliver 500 ore to sector N within T turns". Contracts can be accepted, delivered, expire or fail (with a penalty or alignment loss). NPCs and players can post them, and a player's reward is held in escrow until delivery |
| Bounty and notoriety board | [LotGD Resurrection Enhanced #40](https://github.com/Dragonsys/lotgd-resurrection-enhanced/issues/40) | A board at the inn listing the realm's most wanted: players who attack others at the inn, and players hoarding gold. It is ranked by a notoriety score the module keeps from PvP and inn attacks | A notoriety score on top of the public bounty board TRADERS_PLAN.md already has, ranking the most wanted captains |
| Roaming bosses | seen in [Nullvald](https://www.nullvald.com/) | A few strong monsters that move from one hunting area to another on a timer. A notice says when one has appeared and where, and the realm counts how many each player has beaten | A raider flagship that moves between sectors, announced on the news when it is sighted |
| The winner's choice | seen in Nullvald | After beating another player, the winner chooses: take the loser's carried gold, send them to the temple to heal (out of play for a while), or let them go for extra experience | After winning a fight in space: seize the cargo, tow the ship to a port for a ransom, or let it go for reputation |
| Shield after a robbery | seen in Nullvald | For a while after being robbed, what a player still carries can't be taken again, so one player can't be stripped by several in a row | After losing cargo to an attack, the rest of the hold is safe for a few turns |
| Guild armory | seen in Nullvald | A guild keeps spare weapons and armour that members borrow for a day's missions and give back. The guild also has a shared chest for helping members | An alliance hangar that lends spare ships or fittings to members |
| Meals that boost you | seen in Nullvald | The inn sells meals that make you stronger against monsters for a few minutes, a small spend before a hunt | Port services (a tune-up, a better crew) that help in the next few fights or trades |
| Training preview | seen in Nullvald | Before spending energy on training, the page shows what each choice will give | Before buying an upgrade, the page shows the ship's numbers before and after |

In both families, claiming a bounty or a contract reward is a confirmed form handled on the server, so it can't be paid
twice. The courier board is also the contracts half of the Solarister *Haulage* mode above.
