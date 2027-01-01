# Changelog

Each package here is versioned and released on its own, with a tag of the form `<key>-v<version>`. This file keeps
every release in one place, newest first, and each GitHub release carries the same notes. A release of a package that
takes RealmForge 0.6 also carries its tested-version entry on GitHub, which a 0.6 server with the tested-version check
on needs in `config/rulesets.php` or `config/modules.php`; RealmForge 0.7 and later keep no such list. The 0.2.0 and
0.1.x releases of 2026-12-29 took no 0.6, so they have none.

## 2027-01-01: every released package, for RealmForge 0.8

RealmForge 0.8.0 is out, and all eleven released packages go out again with it. Nothing in the games or the modules
changed. What changed is how their engine ranges work: a package now keeps every RealmForge version it still runs on,
and each range only grows. So every package takes 0.9, the current `dev` minor, as well as 0.8, and the ones that still
run on 0.6 take it back. Taking more engine versions breaks nothing, so these are patch releases. Each one was tested
on 0.6.0, 0.7.0, 0.8.0 and the engine's `dev` branch, wherever its range takes that engine. The GitHub release of
each package that takes 0.6 carries its tested-version entry for a 0.6 server.

- **Ashen Baronies** (`baronies-v0.2.1`), **Corner Kings** (`cornerkings-v0.2.1`), **The Glass Falcon**
  (`glassfalcon-v0.2.1`), **Shires of Arcady** (`shires-v0.2.1`) and **Sovereign Stars** (`sovereign-v0.2.1`) take
  RealmForge 0.6 to 0.9 (`^0.6 || ^0.7 || ^0.8 || ^0.9`).
- **Seventh Day** (`seventh-v0.1.2`) and **Once A Day Dynasty** (`dynasty-v0.1.1`) take 0.7 to 0.9
  (`^0.7 || ^0.8 || ^0.9`). Seventh Day's final battle needs 0.7, and so does the Orders family Dynasty plays in.
- **Staff list** (`staff-v0.2.1`), **Casino** (`casino-v0.2.1`), **Pick-five lottery** (`lottery-v0.2.1`) and
  **Moneylender** (`moneylender-v0.2.1`) take RealmForge 0.6 to 0.9 (`^0.6 || ^0.7 || ^0.8 || ^0.9`).

## 2026-12-29: Once A Day Dynasty and the empire rulesets, for RealmForge 0.7

RealmForge 0.7.0 is out, and these go out with it, all tested on 0.7 and 0.8. Once A Day Dynasty is the first game of
the Orders family. The five empire rulesets that still took RealmForge 0.6 now take only 0.7 and 0.8, which breaks a 0.6
server, so they move to 0.2.0; Seventh Day already needed 0.7 and gets its fixes as 0.1.1. None of these releases lists a
tested-version entry, since RealmForge 0.7 keeps no such list.

- **Once A Day Dynasty** (`dynasty-v0.1.0`). Five dynasties fight over the holdfasts of a kingdom of 52 provinces. Each
  writes a sealed order for every banner it has (hold, move or support, even a rival's), and at 20:00 UTC all the orders
  are settled at once. Every fourth turn a reckoning sets a dynasty's banners against the holdfasts it claims, and it
  raises or disbands the difference. The first dynasty to claim more than three fifths of the holdfasts in play (two or
  three seats taken) or more than half (four or five) takes the crown, and nobody can take it while fewer than two
  dynasties play. Computer dynasties raise, disband and go for the holdfasts like a person would, and the map tints each
  claimed holdfast in its dynasty's colour. It has two themes, Parchment and Candlelight.
- **Seventh Day** (`seventh-v0.1.1`). A new god now gets a news line of its own, the founding page, the notices and the
  home page use the game's own words where the engine would have said "realm", and it runs on the released RealmForge
  0.7.0 instead of a build of the `dev` branch. Its engine range gained 0.8.
- **Ashen Baronies** (`baronies-v0.2.0`), **The Glass Falcon** (`glassfalcon-v0.2.0`) and **Sovereign Stars**
  (`sovereign-v0.2.0`). No change to the games: they take RealmForge 0.7 and 0.8 and drop 0.6.
- **Corner Kings** (`cornerkings-v0.2.0`). The Daylight theme's colours now reach 4.5:1 contrast, and the founding page,
  the notes and the home page speak of the street where the engine would have said "realm". It drops 0.6 like the others.
- **Shires of Arcady** (`shires-v0.2.0`). The Meadow theme's colours now reach 4.5:1 contrast, and it drops 0.6.

## 2026-12-29: the four modules, 0.2.0

RealmForge 0.7 refuses a module whose manifest names no engine range, and the 0.1.0 modules have none, so 0.7 would not
load them. Each module's `module.json` now says `^0.7 || ^0.8`, which also drops RealmForge 0.6. The modules themselves
are unchanged, and they are tested on 0.7 and 0.8.

- **Staff list** (`staff-v0.2.0`), **Casino** (`casino-v0.2.0`), **Pick-five lottery** (`lottery-v0.2.0`) and
  **Moneylender** (`moneylender-v0.2.0`).

## 2026-12-24: the four modules, 0.1.0

The first release of the modules, the same day as the empire rulesets. Each needs RealmForge 0.6 or later and is
tested on 0.6 and 0.7. The three empire modules switch on only in a game whose ruleset has an entry for them.

- **Staff list** (`staff-v0.1.0`). A public list of the people who run the server, each with a role and a way to reach
  them, kept on its own admin page and linked from the footer or the top bar. It works in every game family.
- **Casino** (`casino-v0.1.0`). Six games against the house for cash, with a top bet: blackjack, dice blackjack, craps,
  roulette, slots and a dice duel. Corner Kings turns it on.
- **Pick-five lottery** (`lottery-v0.1.0`). A daily draw with a jackpot that grows with every ticket. Sovereign Stars
  turns it on.
- **Moneylender** (`moneylender-v0.1.0`). Loans against what an empire is worth, with daily interest and collection,
  and a vault that attacks and thieves can't reach. Ashen Baronies turns it on.

Each module comes with its generated pictures, in the shared neutral style the modules keep to.

## 2026-12-24: the six empire rulesets, 0.1.0

The first release of all six empire games. Five of them run on RealmForge 0.6 and 0.7. Seventh Day needs 0.7, which
is not out yet, so until it is, Seventh Day runs only on an engine built from RealmForge's `dev` branch.

- **Ashen Baronies** (`baronies-v0.1.0`). Rebuild a barony from the ashes of the old world. It has raider gangs,
  weather, a land market shared out by the day, a moneylender, group attacks, and wars kept within the score range,
  so a big baron can no longer strip a small one bare.
- **Corner Kings** (`cornerkings-v0.1.0`). Rival street-food vendors in one city. You hire cooks, buy permits and
  style, sabotage the stands next door, and try to buy out the famous diner.
- **The Glass Falcon** (`glassfalcon-v0.1.0`). Fantasy counties, with twenty peoples, spells, books and treaties,
  and a daily prize for whoever holds the falcon's gaze.
- **Seventh Day** (`seventh-v0.1.0`). Young gods win followers with miracles, make allies and enemies among the
  other gods, and fight a final battle at the end of the round. Its computer gods know which rival is which.
- **Shires of Arcady** (`shires-v0.1.0`). Medieval shires where every order costs days of the month, with
  fellowships, informers, pacts and a market.
- **Sovereign Stars** (`sovereign-v0.1.0`). Settle planets, run a star empire and send fleets across the void, with
  passing freighters to trade with.

Every ruleset comes with its generated pictures, logo and favicon, and with computer players that play by the same
rules as people do. The numbers come from simulated and played test rounds, but a round with real players may still
change them; each README says what is still open.

The modules (Casino, Lottery, Moneylender and Staff) and the Saga and Traders rulesets are not part of this release.
