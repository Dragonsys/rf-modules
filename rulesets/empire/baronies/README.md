# Ashen Baronies

*Rebuild a barony from the ashes and take what your neighbours cannot hold.*

| | |
|---|---|
| Key | `baronies` |
| Version | 0.1.1-dev (0.1.0 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (8 a day, each one a year) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Long after the fall, barons scratch new holdings out of the ash. Buy regions from a shared market and choose what
each becomes: salt coasts, ore ridges, sun flats, farmland, river valleys, foundries, cities or labs. Foundries arm
the barony; labs raise its tech level. Send infantry, jets, tanks and bombers to seize a rival's regions, launch
missiles that leave waste behind, hunt the raider gangs for their loot, spend gold on spies to weaken a rival, and sign
treaties to keep the peace or share the roads. Let rations or upkeep run short, and your people's support, and your
army's morale with it, falls. A round lasts four to eight weeks.

### A year in the barony

Each turn is one year, and a baron has 8 a day; a turn not taken that day is lost. The regions produce, the people pay
their tithes (5% of them go to the common fund, see below), every region and troop is paid for, people and troops eat,
the people grow toward the shelter the regions give, and 5% of the rations spoil (less, with tech). A turn is a plain year: what the
foundries and river valleys make is set once, in the barony's settings, and keeps on until you change it.

A new baron starts with 15 regions (2 farmland, 5 sun flats, 5 ore ridges and 3 salt coasts), 100,000,000 people (the
game counts them in tens of thousands), 1,000 rations, 2,000 gold, 100 infantry and a 15% tithe, with protection for
the first 20 years. Regions are the economy and each one pays for itself within a year, so the land you can get is
what holds you back.

### Regions

Every region costs 913 gold a year to hold and shelters 10,000,000 people.

| Region | Gives, each a year |
|--------|--------------------|
| Salt coast | 4,330 gold from visitors, falling to 70%, 40% and 10% as support slips |
| Ore ridge | 3,750 gold; and the foundries make 1% more troops for each 1% of the land in ridges, up to +25% |
| Sun flats | 4,390 gold, which swings with the weather (see below) |
| Farmland | 301 rations |
| River valley | 3,125 gold or 750 rations, as you split it; at the starting fifth in rations, 2,500 gold and 150 rations |
| Foundry | gold (625 in all) and 31.6 infantry, 22.7 jets, 20.9 turrets and 6.2 tanks, as you split it; at the starting 15% to each kind of troop, about 5 infantry, 3 jets, 3 turrets and 1 tank, and 250 gold |
| City | shelter for three times the people |
| Lab | a tech point |
| Waste | nothing, shelters no one and costs nothing to hold; it can be cleared |

**The mix is yours.** Two barony settings split a region's output: the *foundry output* gives each kind of troop a whole
percent of the foundries' work (infantry, jets, turrets, tanks; the rest of the 100 is gold), and the *river valley
harvest* gives rations a percent of the valleys' work (the rest is gold). A change takes hold next year. Ore ridges still
speed the troops, never the gold.

**Weather.** Every few days (3 times a week on average) the weather turns for the whole round for a day: a heatwave lifts
the sun flats' gold by 30%, clear skies by 15%, overcast takes 15% and a dust storm 35% off. The odds balance out over a
week. The news and each baron's notices say when it turns; other kinds of region are left alone.

Tech is measured against the land. A barony's tech level is its tech points for every 50 regions: with 50 regions
the level is the points themselves, with 500 it is a tenth of them, and a new barony of 15 regions counts each point
more than three times. Waste counts as land. Each level point raises output, tithes, attack and defence by 0.05%, cuts
upkeep by 0.025% and cuts the share of the rations that spoil by 0.05%, up to level 1,000 (+50%, -25% and -50%, so
full tech halves the 5% to 2.5%). Since a lab makes a tech point a year, a barony keeps its level up only by
growing its labs along with its land; 400 points are a level of 400 on 50 regions, but only 40 on 500.

Regions come from the wasteland market, shared by every baron. It opens with 2,000 regions and gains 2,500 a day, up to
10,000. A region costs 917 gold plus 33 for each one you already hold. Each baron may buy 150 a day, which starts again
at midnight UTC, so a baron who plays once a day gets a fair share beside those who check in every hour. A protected
newcomer may buy up to 300 regions in all even when the market is empty, still 150 a day at most. The game's own pages call land regions as well, as in the Regions heading and the
"2,000 regions for sale" line.

The tithe is yours to set, up to 50%. Above 15%, each point slows the people's growth by 4% of its rate, and at 40%
and above no one comes at all.

### War

| Troop | Cost | Attack | Defence | Upkeep | Notes |
|-------|------|--------|---------|--------|-------|
| Infantry | 280 | 1 | 1 | 0.4 | cheap, eat the most |
| Jets | 343 | 2 | 0 | 1 | attack only |
| Turrets | 376 | 0 | 2 | 0.5 | defend only |
| Tanks | 2,231 | 4 | 4 | 0.8 | both, cheap to keep |
| Bombers | 1,100 | 6 | 0 | 1.5 | attack only; fly only as far as carriers take them |
| Carriers | 2,800 | 0 | 2 | 1 | each takes 5 bombers into battle |
| Spies | 706 | – | – | 0.5 | for covert work |

Troops sell back for a third of their price. Attacking costs no turns. An **assault** takes a fifth of the target's
regions; a **lightning strike** fights at 110% for half that and is over sooner; a **siege** fights at 85% for a
quarter and goes on longer. A battle goes on, round after round, until either side has lost a share of the troops it
started with: 15% for an assault, 10% for a strike, 20% for a siege. At even strength each side loses about 5% a round,
so an assault runs three rounds. Bombers beyond what the carriers can take (5 for each) stay home: 25 bombers with no
carrier do not fight at all. You may attack 10 times a day after declaring war; a barony takes at most 3 hits a day,
each repeat on the same target takes half as much. Every attack needs a war first, and a war lets you pick any rival, but a
battle won against a barony with less than 30% of your score takes nothing and earns no win points, so the small barons are
not worth a warlord's while.

Every battle you win for land also earns **win points**, which count one for one in the score beside regions, people and
troops: 40 for an assault, 20 for a lightning strike and 50 for a siege, for every 2 regions the target held. Beating a
new barony of 15 regions in an assault earns 300, and beating one of 5,000 earns 100,000, as much as the regions it
takes add. A repeat on the same target takes what the land is cut to, so it earns half, then a quarter. Guerrilla raids, hunts and missiles earn none, and a battle lost earns
nothing. In a group attack the points are shared like the spoils, by committed strength and at three quarters. Win points
show on the barony's page, and no attack or spy can take them. They are not tradable, and sending them as aid
loses them.

A **guerrilla raid** is a band of infantry that slips past turrets and jets: only the target's infantry and tanks fight
it, it ends once a tenth of either side is lost, it fights up to twice as hard against a big army (1% harder for each
troop per region of the target) and, if it wins, carries off 5% of the target's gold and rations instead of land.

**Missiles** cost no battle and no attack slot, and are used up when launched. A **cinder missile** (120,000 gold, 20 a
year to keep; the whole round may train 20 a day) lays waste to 8% of the target's regions, killing a tenth of its
people, but the world condemns the launch and your tithes fall 10% for a day. A **venom missile** (60,000; 40 a day)
kills 15% of the people and nothing else. A **blight missile** (60,000; 40 a day) spoils 40% of the target's rations,
kills 5% of its people and halves its growth for a day. You may launch one cinder missile and two of each other kind a
day. Turrets shoot missiles down: each turret per region of the target adds 2% to the chance of losing a missile, up to
50%, though the launch is still condemned. Missiles are never sold or lent. The land a missile lays waste becomes **waste**, and
**clear waste** turns it back into any kind of region for 500 gold a region, up to 500 at a time, without spending a turn.

**Group attacks.** Up to five barons of a compact may pool their troops in an assault, a strike or a siege. A baron
opens one on a target and commits troops, which leave home at once, and the rest of the compact has three hours to add
theirs. The group fights when the time is up, or sooner if the baron who opened it sends it off with at least two in. A
baron is in one group at a time, and may pull its troops out, or call the whole group off if it opened it.

As the group sets out, every baron is checked again as for an attack of its own. One that is no longer at war with the
target, or is protected, or has used its attacks for the day, drops out and its troops go home, and if fewer than two
are left the group is called off. The rest fight as one army under the opener's morale. The troops lost are shared by
what each baron committed, and the spoils by committed strength, with each baron keeping three quarters of its share.
The target loses everything taken, so a group takes less than the same troops would in one hand, and the price of
safety in numbers is a smaller haul. A group counts as one attack toward the day's limits. Guerrilla raids, hunts and
missiles stay a baron's own.

Three **raider gangs** (the Ash Gang, the Dust Riders and the Iron Warband) belong to no baron. Each sits on loot and
land, gains troops, loot and land every day up to a cap, and has a chance each day (10 to 15%) of striking a baron out of
protection for 3 to 10% of its gold and rations. **Hunt** a gang with your army to take half its loot and land, even
under protection; **scout a gang** (3,000 gold) to see what it holds before you do. Gold in the bank is out of the
raiders' reach.

Covert work costs gold, not turns: **scout** a rival (5,000), **stir unrest** (25,000: their tithes fall 15% and
their growth halves for a day), **buy deserters** (80,000: 5% of their infantry walk off), **sow dread** (80,000: their
troops fight at 85% for a day) or **sabotage the stores** (100,000: 5% of their gold and rations). A mission works
when your spies per region outmatch theirs; a failed one loses a tenth of the spies sent and may tell the target who
sent them.

A barony with no troops left that can defend it (infantry, turrets, tanks or carriers) that loses a battle for land is
**overrun**: every region goes to the attacker and whatever is left of its army (jets, bombers, missiles) is lost. A barony with no land left falls and is listed
in ashes below the living in the rankings. A baron may also abdicate; either way, a fresh barony may start the next
day, once a round.

### Rule and diplomacy

Popular support is a meter from 0 to 100: 90 and over is loyal, 60 and over uneasy, 25 and over rioting, less is civil
war. A year of hunger or of unpaid upkeep costs 45 points (both, 90), and each year gives back 20, so a good year
lifts you one step at a time. Your army's morale is a second meter, with hunger costing 40 points and unpaid upkeep 60;
the troops fight at 50% of their strength with none and at full strength with all 100. A **feast** (10,000 gold)
lifts support by 10 points and a **bounty** (10,000 gold) lifts morale by 10, up to 10 of either at a time, with no
turn spent.

Treaties keep the peace between two barons: a **toll pact** (+2% tithes), **guarded trade** (+2% tithes, and each
sends a tenth of its army to the other's defence), **open roads** (+6% tithes and aid may travel), a **watch pact**
(each is harder to spy on), a **works pact** (+10% tech) and a **shield pact** (aid, and a fifth of each army defends
the other; 3 at most). Up to 5 barons form an alliance, a compact in the game's own words. Rations trade on a shared
market at 20 gold (it buys back at 7), and barons trade with each other through listings and deals.

The baron with the highest net worth leads the round. A region is worth the most on its own (100), but a big army soon
outweighs the land, since every troop counts too, with people and the win points from battles adding a little more; the Hall of Fame also honours the widest barony, the mightiest army and the most people.

### The common fund and the bank

**5% of every baron's tithes** goes into the **common fund**. The rate drifts a point a day between 2% and 8%, and each
day half of what the fund holds is shared out evenly among the barons. The bank turns
gold into **deposits** (1% each way) that no attack takes and no spy steals, and pays 1% a day on them, up to 50,000 a
payment. A **bond** (a three-day holding) pays 8% at the end, and its rate rises half a point for each 100,000 gold in
the common fund, up to 12%.

Where the server installs the **moneylender** module, a baron can also borrow gold (at most 100,000 owed, and ten
loans, repayments or vault moves a day) and keep gold in a vault that no raid reaches. A barony's score is small beside
its gold, so the module's `credit_share` setting should be about 2,000% for loans worth having.

### Colours

The game comes in two colour themes, both in a serif font: **Ember** (soot black and ember orange, the default)
and **Charter** (grey parchment and rust). Players pick one on the Preferences page.

### Pictures

The game has its own pictures, generated by Dragonsys from the prompts in
[docs/images/baronies.md](../../../docs/images/baronies.md): a logo, a banner over the front page, the browser tab's icon,
and a small picture beside each kind of region (waste included), troop, missile, spy mission, attack and store. They
sit beside the names and never replace them. Pictures need RealmForge 0.5 or later.

### Still to come

The balance is still open. The numbers for bombers, carriers and missiles, the raider gangs, the bank, the common fund,
the weather, the new meters, the win points for battles, the land market's stock and daily share, and the share of spoilage that tech cuts are mine, not recorded
from the original, and they wait for a round played by people to correct them. Simulated rounds with twelve computer
barons run clean: nobody starves for long or falls into unrest, and the most warlike barons end with 5 to 15% of their
score in win points. I also played two full rounds through the game's own pages and API, with three barons of my own
beside nine computer ones. In the first, a fixed 1,000 regions a day went to whoever came back most often, and a warlord
at war with everyone stripped a small barony from 313 regions down to 21. The daily share and the score range on wins
fixed both: in the second every barony grew through the round, the smallest ending above 3,000 regions. War still
makes one baron pull ahead, holding about 40% of the round's score, though he stops gaining once everyone else falls
out of his range. Gold piles up unspent once the day's regions are bought (hundreds of millions by the end), and support
and morale stay full all round, so feasts and bounties seldom matter.

## Computer players

The server can run computer barons here. They play through the game's own actions, as a player would: they buy regions,
train troops, trade, raid the gangs and attack, and they favour infantry and turrets before the dearer troops.
`src/BaronyStrategy.php` adds what the engine's own strategy cannot do for this game. A baron holds a feast when its
people slip from loyal and it either holds salt coasts, which fade with their support, or they have fallen to rioting
or worse. It pays a bounty when its troops have lost heart, and it clears waste into the kind of region worth most to
it, each only when the gold allows and never for more than a session's share of it. A baron with spies also scouts a
camp before it raids it, never sends a battle for land at a barony beneath the score range, where a win would take
nothing, and sends an assault on the same target when it has no missile left for the strike the engine would pick.

The engine's own strategy declares the war this game requires before an attack, casts the ops with its spies, and takes
the compact's part in group attacks. A baron joins its allies' group attack on a rival it would attack anyway, opens one
now and then on a stronger rival when enough of its compact could join, and sends its own off early.

Computer barons never make a play that ends a round, and this game has no such play. Their names come from the Ashen
Baronies' own word lists.

## Based on Barren Realms Elite

Ashen Baronies is based on **Barren Realms Elite**, the BBS door game written by Mehul Patel in the 1990s as the
successor to his brother Amit Patel's Solar Realms Elite, and owned and sold since 1998 by John Dailey Software. Like
it, Ashen Baronies is a game of barons rebuilding after a nuclear war, with daily turns, regions as the economy, and
war, espionage and diplomacy between players.

It is a clean-room remake. Its rules and their proportions follow the original as I recorded them by playing it;
every name and line of text is new, and nothing is copied from the original game or its files. Barren Realms Elite is a
trademark of its owner; this project is not affiliated with or endorsed by John Dailey Software.

## State

This is the first release, 0.1.0, tagged `baronies-v0.1.0`. The game is in `config.php` and its class, and it loads on
RealmForge 0.6 and 0.7 (0.6 is the first with group attacks). No round has been played with people yet, so the numbers
may change, the newest most of all, the group attacks' window and share included. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.6 || ^0.7`: 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/baronies/` on your server.
3. Add the tested-version entry for `baronies-v0.1.0`, which the release notes list, to `config/rulesets.php`. A copy
   that does not match a tested version, such as a later `dev`, installs only if you turn off **Install or switch to
   only rulesets whose files match a tested version** in the admin panel's Settings (turn it back on afterwards).
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number |
| `src/BaronyRuleset.php` | The rules of its own: ore ridges speeding the foundries (`region_bonuses`), the tech level, counted per land and also cutting the rations' spoilage (`tech`), win points for battles won (`win_points`, counted in the score and never sent as aid), coasts that fade with support (`support_output`), the tax drag on growth (`tax_drag`), sun flats that swing with the weather (`weather_output`), the army's morale (`army_morale`), guerrilla strength (`army_scaling`), the missiles' damage and the turrets that shoot them down (`missiles`, `interception`), an army-less barony overrun in battle, and a won battle taking nothing from a barony beneath the score range (`combat.min_score_ratio`) |
| `src/BaronyStrategy.php` | How a computer baron plays (RealmForge 0.6 and later): the feast, the bounty, clearing waste, scouting a camp before a raid, no battles for land beneath the score range, and an assault when it has no missile to launch |
| `lang/en.php` | The barony's wording |
| `README.md` | This page |
| `assets/` | The pictures, WebP: `logo.webp`, `banner.webp`, `favicon.png` and one icon for each region, unit, op, attack and resource |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
