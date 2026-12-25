# Sovereign Stars

*Settle planets, run a star empire and send fleets across the void.*

| | |
|---|---|
| Key | `sovereign` |
| Version | 0.1.1-dev (0.1.0 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (5 a day, each one a year) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Rule a star empire one planet at a time. Every world does one job: mining, resorts, fuel, farming, cities, academies,
laboratories, capitols, shipyards or clearing pollution. Tax your people, feed them from your farm worlds or the food
market, keep your bills paid and your people calm, and build a fleet of marines, strikecraft, orbital forts and
battlecruisers to take planets from your rivals. Operatives work in the shadows; a flagship grows each year. Nine
pirate bands roam the galaxy, a faceless overseer takes a cut of everyone's bills, and a few empires find their way
to bombs no honest dealer sells.

### A year in the empire

Each turn is a year, and an empire gets 5 a day; the ones you don't use are lost. Each year your worlds yield credits
and food, each laboratory builds a frigate, and your people pay tax. Then the bills come due: every planet costs 980
credits to keep, and every craft 1% of its price. Your people and marines eat, people are born, arrive, die and leave,
and order on your worlds settles or slips.

A new empire starts with 27 planets (9 mining, 9 resort, 3 city, 3 academy, and a farm, laboratory and capitol
world), 40 million people taxed at 23%, 10,000 credits and no food, with protection for its first 30 years (six days).

### Worlds

| World | Yields each year |
|-------|------------------|
| Mining | 2,555 credits, whatever happens |
| Resort | 2,920 credits from visitors, falling with unrest and pollution |
| Fuel | credits that depend on how many fuel worlds the whole galaxy holds (below), and a point of pollution |
| Farm | 53 megatons of food |
| City | 210 credits of trade, and 4.2 million births |
| Academy | 17 million new arrivals, fewer as the worlds fill and as tax rises above 23% |
| Laboratory | a frigate, 0.5% more from every world's credits and food (up to 25%), and now and then a discovery (below) |
| Capitol | room for 50 commanders or 300 operatives; with one for every 10 planets, unpaid bills don't stir unrest |
| Shipyard | 15 units' worth of craft, split over six kinds as you set the shipyards (below) |
| Scrubber | clears 4 points of pollution |
| Ruin | nothing: it shelters no one and costs nothing to hold; a bomb makes it, and you can reclaim it |

Every world holds 12 million people. Planets cost 1,031 credits plus 30 for each one you hold, from a market shared by
every empire that opens with 300 and gains 100 a day (a newcomer under protection may always take 100 more). A small
empire pays what the original asked, 1,841 at 27, but the price climbs faster as you grow: 10,031 at 300 and 25,031 at
800, where the original's 1,409 plus 16 for each planet came to 14,209. The steeper climb is my balance. In test rounds
the computer rulers ended up with 25 to 35 million credits each and nothing to spend them on, because the market only
sells 100 planets a day and the original's price was too low to take a big empire's income. The engine's price is a
straight line in the planets you hold, so a steeper slope is how a big empire is made to pay more. At 40 for
each planet a poor empire in one test round spent itself into unpaid bills, so the slope stops at 30. They can't be sold. Craft cost 0.4% more and every bill 0.2% more for each planet past 27, so a growing empire
pays more for everything. The game's pages use the word planets for land as well, as in the Planets heading, "300 planets for sale" and "Bought 1 planet of
Mining world".

**Fuel prices.** A fuel world earns 280 credits divided by the share of all the galaxy's planets that are fuel worlds:
2,800 when one planet in ten is fuel, more as fuel gets scarce and less as every empire sinks wells, never under 1,400
or over 100,000. The floor sits above the 980 a planet costs a year, so wells never lose money in an empire of up to
about 240 planets, however many the galaxy sinks; the original's 700 did, and in a test round it left the computer rulers
bankrupt with ruined resorts. Before a round has any numbers a fuel world earns 2,400.

**The shipyards.** An empire has two settings of its own. The *shipyard output* gives each kind of craft but marines a
whole percent of what a shipyard world makes (the marines get what is left), and starts nearly even: 17% each for
marines, strikecraft, forts and commanders, and 16% each for tenders and battlecruisers. Put it all on one and 20 shipyard worlds make about 300 marines, 230 strikecraft, 176 orbital forts, 43 commanders,
32 tenders or 25 battlecruisers a year. A change takes hold next year. The *draft rate* (0 to 30%, starting at 5%)
is what the people give when you are invaded, below.

**Ruins.** Reclaiming turns ruined worlds back into any kind of planet for 600 credits each, up to 300 at a time,
without spending a turn.

### People

Each million people pays 3 credits a year for each percent of tax. People eat 0.375 megatons a million a year. Each
year 1% of the people and 4.2 million for each city world are born, 1% die, and a tenth of the people times how full
the worlds are leave, more under pollution. Unrest cuts births and arrivals and drives more people away.

The food market opens with 70,000 megatons at about 50 credits and gains 25,000 a day; food gets dearer as the market runs low and for an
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
| Mothership | found by laboratories only, one at most | 0 | 0 |
| Operatives | 2,047 | 0 | 0 |

Craft sell back for a third. Marines eat a megaton for every 33. You may attack 20 times a day.

**An invasion** takes a tenth of the target's planets and credits, and is fought on three fronts at once: marines
against marines, strikecraft against orbital forts, and battlecruisers and frigates against the same. Win two of the
three and you win the invasion. A front where you send nothing is lost, so marines alone can never take a planet.
Only the marines that have a commander for every 50, and the strikecraft that have a tender for every 100, go; the
mothership carries as many strikecraft as you have. The flagship grows 5% a year by itself and, when complete,
doubles the battlecruisers' strength. Frigates get five rounds of fire at the start of their front before anything
fires back, and are never lent to an ally's defence.

**The draft.** When an empire is invaded, its people are called up: each million people the draft rate takes makes
100 extra marines for that battle only. At the starting 5% of 40 million people that is 200 marines. A tenth of those who
live stay in the ranks; the rest go home. The people who died or stayed (a million for each hundred) leave the
population, rounded up.

**A raid by marines** needs no commanders, no treaty helps the target, and it is fought as one plain battle. It takes
nothing, but costs the target a twentieth of its marines and a step of order.

**Hunting a pirate band** takes half its loot and planets, even under protection, and doesn't count against the day's
attacks. It is one plain battle, and needs the same commanders and tenders as an invasion.

**Giving up protection early** to attack is allowed.

**Superweapons** are bombs you hold, used up when thrown, and need no battle or attack slot. Nothing stops them, but
some are duds, and the bomb is spent all the same. A **nova bomb** (one a day) lays waste to a quarter of the target's
planets, 300 at most, and kills a tenth of its people; 1 in 10 are duds. A **toxin bomb** (two a day) kills 15% of the
people and spoils 30% of the food; 15% are duds. A **mind bomb** (two a day) drives a tenth of the marines to desert,
pushes order down two steps, and makes the target's craft fight at 80% for a day; 15% are duds. You cannot build them:
only the black market has any. An empire with more operatives than planets may be offered each, for a day, now and
then: a nova bomb for 600,000 credits (a 3% chance each day), a toxin or mind bomb for 250,000 (6% each). Bomb stores
can't be taken or sold.

### Pirates

Nine bands, from the Dust Jackals to the Redmoon Syndicate, belong to no empire. Each sits on loot and planets, gains
craft and loot every hour up to a cap, and each day (a chance of 5% to 14%, rising with the band) strikes an empire
out of protection, with an invasion, for 3% to 10% of its credits, food and planets. It keeps half of what it takes and
grows 3%. A band remembers who hunted it last, and is likelier to strike back at that empire. Bank deposits and bomb
stores are out of its reach. An operation that costs nothing spies on one band at a time, showing its craft, loot and
planets. The bands, from the weakest to the strongest, are my balance.

### Covert work

Operatives gather intelligence, read a rival's accords, arm the rebels (a step of unrest), sow desertion among
marines, break an army's spirit for a day, bribe their staff (their operatives guard half as well for a day), burn food
stores and seize hostages for ransom. All but the intelligence ops work once a day on each target, and arming the
rebels, sowing desertion, breaking their spirit and the bribe take twelve hours to bite after you cast them. Seizing
hostages takes 5% of the credits and also 5% of the bank deposits that nothing else can reach. Naming a second empire
to frame for the work is not possible yet (see below).

### Diplomacy

A non-aggression accord, an open lanes accord (3% more income), a mutual aid pact (10% of each side's craft defend
the other), a full defence pact (25%), a marine defence pact (30% of each side's marines only), a battlecruiser
screen (20% of its battlecruisers only), and a chosen pact (15% to start, and both sides set it from 5% to 40%). Each
binds for three days unless whoever proposes it picks from one day to ten. Frigates never count in a pact. The day's
leading empire receives the Sovereign's Purse of 25,000 credits, out of the overseer's fund.

### The overseer and the bank

An overseer who answers to no empire takes 3% of every empire's upkeep on top of its bills. The rate drifts half a
point a day, from 1% to 6%, into a fund that starts the round with 50,000 credits. Each day 30% of the fund
goes back out, shared by how calm each empire is: a calm one counts for 1, and a restless one for less, down to a
twentieth under a junta. The
bank turns credits into **deposits** (1% each way), which no attack, pirate or bomb takes, and pays 1% a day on them, up to
50,000 a payment. It also sells three holdings that lock credits away, out of everybody's reach, until their term ends: a
**treasury note** for three days, a **bond** for five and a **long bond** for seven. They pay little, about a seventh of a
percent a day, which is 0.4%, 0.7% and 1% at the end of the term, and a little more for each 100,000 credits in the fund
(up to 0.6%, 1% and 1.5%). They are a safe place to put spare credits and not a way to earn more: a bond that paid
10% in five days would be a money machine once the computer rulers hold a hundred million credits in bonds. All the
numbers here are my balance.

### Net worth and titles

An empire's net worth counts 18 for each planet, a hundredth of each credit in the treasury or the bank, and each craft
at about a hundredth of its price (a mothership is worth 5,000). It is ranked beside the score and shown in a spy report.
Three titles go out each day: the top score is worth 5 points, the most planets and the highest net worth 1 point each.
The score itself is 10 for each planet, a fortieth for each million people, and a little for every craft: a hundredth
of a point for a marine or a strikecraft, 0.015 for an orbital fort, a twentieth for a battlecruiser or a frigate. Planets
still count for most, but an armed empire now ranks above a bare one.
A tournament round that ranks by points is a server setting.

### Laboratories

Each laboratory world has a 0.4% chance each year of a discovery. It is one of four, picked by weight: new frigates
(4 of them), a better harvest (300 megatons), a trade secret (15,000 credits), or, in 1 find in 10, the mothership.
No empire can hold more than one mothership, and while you have it, it is never found again. These numbers are my
balance.

### Passing freighters

Freighters passing through hail your empire with offers that stay open for a day, on the Passing freighters page. Each day a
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

### Looks and pictures

The game comes in two colour themes: **Deep space** (the dark between stars, in cyan, the default) and **Bridge** (a
ship's amber console, in a fixed-width font). Players pick one on the Preferences page. It also has its own pictures,
generated by Dragonsys from the prompts in [docs/images/sovereign.md](../../../docs/images/sovereign.md): a logo, a
banner over the front page, the browser tab's icon, and a small picture beside each kind of planet (ruins included),
craft, operation, attack and store, the three bombs among them. They sit beside the names and never replace them. The
pirate bands have no picture, because the engine has no place for one yet. Pictures need RealmForge 0.5 or later.

### Still to come

Almost all of what this list held is built now. Three things still need the engine (RealmForge's changes for them are
listed in this repository's [docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- framing a rival: planting false news of an attack on a third empire takes an op that names two empires, and the
  engine's ops name one;
- spying on every pirate band in one go: an op on the pirates picks one band, so the original's free look at all nine
  is nine ops here;
- a pact whose two sides set the marines' share and the battlecruisers' share separately: a chosen pact has one share
  for every craft, so the marine pact and the battlecruiser screen stay fixed kinds of their own.

Test rounds with computer rulers have set the fuel floor, the supply of planets and of food, the six days of
protection, the score's weight on craft, the steeper price of planets and the three bank holdings (the numbers named
above). The balance of the rest waits for more rounds: the pirate bands, the bombs and their prices, the overseer's tax,
the discoveries, the draft and the net worth weights are mine, not recorded from the original.

## Computer players

From RealmForge 0.6 the server can run computer rulers here (older engines ignore the `computer` section of
`config.php`). They play through the game's own actions: they buy planets, train craft, reclaim ruins, trade, send
agents and attack. Their names are star names. They set the shipyards to the craft that fight and carry (15% to
strikecraft, 10% each to forts and commanders, 5% to tenders, 20% to battlecruisers and the rest to marines) and the
draft to a tenth of the people. Nothing here needs more than the engine's own strategy, since attacks need no declared
war in this game and its agents are the unit the ops name. Spare credits go to the bank: the strategy buys each holding
of seven days or less that it does not hold yet, half of what is spare each time, so a rich computer ruler keeps a note,
a bond and a long bond running and most of its hoard sits in them, safe from raids, with a reserve of several
years' bills left in the treasury. It also keeps buying planets, which are dearer as it grows. They hunt the pirate bands without spying on them first
(the marines and strikecraft that no commander or tender covers stay home, as they do for anyone), and they may take
what the black market offers. No play in this game ends a round.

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

This is the first release, 0.1.0, tagged `sovereign-v0.1.0`. The game lives in `config.php` and its class, and it
loads on RealmForge 0.6 and 0.7. It has had test rounds with computer rulers, and the numbers may still change. The start, prices, tax, upkeep, yields and the first two years' population follow
the original, except the fuel floor and the climb in the price of planets, which the test rounds showed had to change. Combat, covert work, pollution, the
ladder's effects, the pirate bands, the bombs, the bank, the overseer, the supply of planets and food, the protection
and the craft in the score are my balance. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version fits the manifest's `engine` range (`^0.6 || ^0.7`, so 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/sovereign/` on your server.
3. Add the tested-version entry for `sovereign-v0.1.0`, which the release notes list, to `config/rulesets.php`. A copy
   that does not match a tested version, such as a later `dev`, installs only if you turn off **Install or switch to
   only rulesets whose files match a tested version** in the admin panel's Settings (turn it back on afterwards).
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number, the empire's own rules included (`inflation`, `earnings`, `people`, `pollution`, `fuel_prices`, `research`, `command`, `housing`, `escorts`, `mothership`, `engagements`, `callup`, `superweapons`, `black_market`, `ransom`, `overseer_share`, `ladder`) |
| `src/SovereignRuleset.php` | The rules of its own: inflation, resort and city earnings, population, pollution, fuel prices, research and its discoveries, the flagship, housing, the fleets' escorts and the three fronts, the draft, the superweapons, the black market, the ransom of deposits, the overseer's shares, and civil war |
| `lang/en.php` | The star empire's wording |
| `assets/` | The pictures: `logo.webp`, `banner.webp`, `favicon.png` and one WebP for each planet, craft, operation, attack and store |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
