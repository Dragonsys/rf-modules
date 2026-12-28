# Changelog

Each package here is versioned and released on its own, with a tag of the form `<key>-v<version>`. This file keeps
every release in one place, newest first, and each GitHub release carries the same notes. The 0.1.0 releases
also list each package's tested-version entry, which only RealmForge 0.6 needs.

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
