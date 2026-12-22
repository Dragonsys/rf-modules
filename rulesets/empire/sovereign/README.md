# Sovereign Stars

*Settle planets, run a star empire and send fleets across the void.*

| | |
|---|---|
| Key | `sovereign` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (5 a day, each one a year) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Rule a star empire one planet at a time. Every world does one job: mining, resorts, fuel, farming, cities, academies,
laboratories, capitols, shipyards or clearing pollution. Tax your people, feed them from your farm worlds or the food
market, keep your bills paid and your people calm, and build a fleet of marines, strikecraft, orbital forts and
battlecruisers to take planets from your rivals. Operatives work in the shadows; a flagship grows each year.

### A year in the empire

Each turn is a year, and an empire gets 5 a day; the ones you don't use are lost. Each year your worlds yield credits
and food, each laboratory builds a frigate, and your people pay tax. Then the bills come due: every planet costs 980
credits to keep, and every craft 1% of its price. Your people and marines eat, people are born, arrive, die and leave,
and order on your worlds settles or slips.

A new empire starts with 27 planets (9 mining, 9 resort, 3 city, 3 academy, and a farm, laboratory and capitol
world), 40 million people taxed at 23%, 10,000 credits and no food, with protection for its first 20 years.

### Worlds

| World | Yields each year |
|-------|------------------|
| Mining | 2,555 credits, whatever happens |
| Resort | 2,920 credits from visitors, falling with unrest and pollution |
| Fuel | 2,800 credits, and a point of pollution |
| Farm | 53 megatons of food |
| City | 210 credits of trade, and 4.2 million births |
| Academy | 17 million new arrivals, fewer as the worlds fill and as tax rises above 23% |
| Laboratory | a frigate, and 0.5% more from every world's credits and food (up to 25%) |
| Capitol | room for 50 commanders or 300 operatives; with one for every 10 planets, unpaid bills don't stir unrest |
| Shipyard | 15 units' worth of craft, split over six kinds by weight; a year's order makes three times as much of one |
| Scrubber | clears 4 points of pollution |

Every world holds 12 million people. Planets cost 1,409 credits plus 16 for each one you hold (1,841 at 27), from a
market shared by every empire that opens with 300 and gains 300 a day; they can't be sold. Craft cost 0.4% more and
every bill 0.2% more for each planet past 27, so a growing empire pays more for everything. The game's
pages use the word planets for land as well, as in the Planets heading, "300 planets for sale" and "Bought 1 planet of
Mining world".

### People

Each million people pays 3 credits a year for each percent of tax. People eat 0.375 megatons a million a year. Each
year 1% of the people and 4.2 million for each city world are born, 1% die, and a tenth of the people times how full
the worlds are leave, more under pollution. Unrest cuts births and arrivals and drives more people away.

The food market opens with 70,000 megatons at about 50 credits; food gets dearer as the market runs low and for an
empire that already holds plenty, and the market buys back at a third.

### Order

From calm, an empire can slide through murmurs of dissent, scattered riots, mass protests, open factional strife,
armed uprisings and revolution to a military junta. A hungry year pushes it two steps down, unpaid bills one, and a
tax above 50% one; a quiet year lifts it one. Resorts earn less at every step and nothing under a junta, and city
trade falls too. From armed uprisings down, civil war costs 2% of every kind of planet and of the people a year at
the first step, 4% at the next and 6% under a junta.

### War

| Craft | Price | Attack | Defence |
|-------|-------|--------|---------|
| Marines | 140 | 1 | 1 |
| Strikecraft | 190 | 2 | 0 |
| Orbital forts | 260 | 0 | 2 |
| Commanders | 392 | 0 | 0 |
| Tenders | 714 | 0 | 0 |
| Battlecruisers | 966 | 6 | 6 |
| Frigates | from laboratories only | 6 | 6 |
| Operatives | 2,047 | 0 | 0 |

Craft sell back for a third. Marines eat a megaton for every 33. An **invasion** takes a tenth of the target's
planets and credits; only the marines that have a commander for every 50, and the strikecraft that have a tender for
every 100, go. The flagship grows 5% a year by itself and, when complete, doubles the battlecruisers' strength. A
**raid by marines** needs no commanders and takes nothing, but costs the target a twentieth of its marines and a
step of order. You may attack 20 times a day.

### Covert work

Operatives gather intelligence, arm the rebels (less income and growth for a day), sow desertion among marines, break
an army's spirit for a day, burn food stores and seize hostages for ransom. All but intelligence work once a day on
each target.

### Diplomacy

A non-aggression accord, an open lanes accord (3% more income), a mutual aid pact, a full defence pact, a marine
defence pact and a battlecruiser screen, each binding for three days. The day's leading empire receives the
Sovereign's Purse of 25,000 credits.

### Passing freighters

Freighters passing through hail your empire with offers that stay open for a day, on the Offers page. Each day a
grain freighter has a 1 in 5 chance of turning up to sell you 100 megatons of food for 2,500 credits, half the
market's price. A food hauler, with a 1 in 10 chance, will pay 3,000 credits for 100 megatons, nearly twice what the
market pays. A merchant convoy, also at 1 in 10, will lift your tax and your worlds' credits by 5% for a day if you
pay it 10,000 credits. Only one offer of each kind is open at a time. These numbers are my balance.

### The lottery

With the lottery module (`modules/empire/lottery` in this repository) installed, the Stellar Draw runs every day. A
ticket costs 2,500 credits for five different numbers from 1 to 20, which you pick yourself or leave to a quick pick,
and you may buy 3 a day. After each day's run five numbers are drawn. Three matches pay 2 times the price, four pay 20
times, and five share the jackpot, which starts at 250,000 credits and gains 1,500 for every ticket sold, so it grows
by less than the tickets cost. Each ticket gets a notice, and a jackpot win is posted for the whole galaxy. These
numbers are my balance, and the module's [README](../../../modules/empire/lottery/README.md) has the rest.

### Colours

The game comes in two colour themes: **Deep space** (the dark between stars, in cyan, the default) and **Bridge** (a
ship's amber console, in a fixed-width font). Players pick one on the Preferences page.

### Still to come

These need features the engine does not have yet (RealmForge's changes for them are listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- setting the shipyards' split and the draft rate yourself, and the draft calling up marines when you are invaded
  (item 5);
- fuel prices set by how many fuel worlds the whole galaxy holds, and the overseer's daily funding (item 11);
- three battle fronts at once (marines, strikecraft against forts, cruisers against cruisers) won two out of three,
  and frigates' opening volleys (item 14);
- superweapons, pirate raids and spying on the pirates (item 15);
- arming rebels stirring unrest, framing a rival, bribing their staff and seeing their treaties, with the twelve-hour
  delays (item 16);
- pacts that send only marines or only battlecruisers, and treaties of your chosen length (item 17);
- the nine pirate bands, the bank, bonds and the overseer's tax (item 9);
- net worth beside the score and the three daily titles (items 23 and 24);
- laboratories' chance discoveries and the rare carrier mothership (items 8 and 28).

## Computer players

From RealmForge 0.6 the server can run computer rulers here (older engines ignore the `computer` section of
`config.php`). They play through the game's own actions: they buy planets, train craft, order supplies, trade, send
agents and attack. The only thing that comes from this game is their names, which are star names, because the engine's
own strategy covers everything else (attacks need no declared war here, and the agents are the unit the ops name). No
play in this game ends a round.

## Based on Solar Realms Elite

Sovereign Stars is based on **Solar Realms Elite**, the BBS door game written and published by Amit Patel in the
early 1990s, whose later sibling Barren Realms Elite is the base of this repository's Ashen Baronies. Like it,
Sovereign Stars is a game of star empires where a turn is a year: planets that each do one job, a tax and a food
market, upkeep that grows with the empire, an eight-step ladder of unrest and civil war, invasions that need
commanders and carriers, covert operatives, and treaties.

It is a clean-room remake. Its rules and their proportions follow the original as I recorded them by playing it and
reading its manual and help text; every name and line of text is new, and nothing is copied from the original game or
its files. Solar Realms Elite belongs to its author; this project is not affiliated with or endorsed by
Amit Patel.

## State

This is the build for the first release, `sovereign-v0.1.0`, on the `feature/sovereign` branch. The game lives in
`config.php` and its class, and it loads on RealmForge 0.6 and 0.7. It has not had a test round yet, so the numbers
may change. The start, prices, tax, upkeep, yields and the first two years' population follow the original, while
combat, covert work, pollution and the ladder's effects are my balance. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version fits the manifest's `engine` range (`^0.6 || ^0.7`, so 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/sovereign/` on your server.
3. Add the release's tested-version entry, which its release notes list, to `config/rulesets.php`. Until the first
   release there is no such entry. To try the package before then, turn off **Install or switch to only rulesets whose
   files match a tested version** in the admin panel's Settings, and turn it back on afterwards.
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number, the empire's own rules included (`inflation`, `earnings`, `people`, `pollution`, `research`, `command`, `housing`, `escorts`, `ladder`) |
| `src/SovereignRuleset.php` | The rules of its own: inflation, resort and city earnings, population, pollution, research, the flagship, housing, the fleets' escorts, raids and invasions, and civil war |
| `lang/en.php` | The star empire's wording |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
