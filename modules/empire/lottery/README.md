# Pick-five lottery

*A daily lottery for empire games: pick five numbers, match them in the draw, and chase a jackpot that grows with every
ticket.*

| | |
|---|---|
| Name | `lottery` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Module API | 2 |
| Category | Economy (the group it sits in on the admin's Modules page) |
| Engine | RealmForge 0.6 or later |
| Families | empire |
| Rulesets | all (`*`), but it loads only where the ruleset has a `modules.lottery` entry |
| License | CC BY-NC-SA 4.0 or later |

## What it does

A ticket holds five different numbers from 1 to 20. The player picks them on the lottery page, or lets the game pick
them (a quick pick). Each day, when the game's daily run is done, five numbers are drawn and every waiting ticket is
paid by how many of its numbers were drawn:

| Matches | Prize |
|---------|-------|
| 3 | 2 times the ticket's price |
| 4 | 20 times the ticket's price |
| 5 | the jackpot, shared evenly between all the tickets with five matches |
| 0 to 2 | nothing |

Of each ticket's price, 60% goes into the jackpot, so the jackpot grows by less than the tickets cost. It starts each
round at the seed and goes back to the seed when it is won; what does not divide evenly between winners stays in it.
Of all 15,504 possible tickets, 1,050 match three numbers, 75 match four and 1 matches five. At the seed, a ticket is
worth under a quarter of its price on average; it would take a jackpot of 11,904 times the price to make it worth its
price. The lottery is a way to spend money, not to earn it.

Every player holding a ticket gets a notice for it (`won` or `lost`), and a win of the jackpot is also posted on the
public news (`jackpot`). The page, `/m/lottery`, shows the jackpot, the price, the player's tickets waiting for the next
draw, and the last draw's numbers and winners. The menu links to it for a signed-in player.

A day is drawn once, however often the daily run fires, and a day with no ticket waiting is not drawn. An empire that
cannot be paid (it fell out of the game since it bought its ticket) is skipped, its prize is not paid, and the draw goes
on; a jackpot share that cannot be paid stays in the jackpot.

## What a game needs

The module runs only in a game whose ruleset gives it limits, in its `modules` section (RealmForge's
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md#the-host)). It sets
`needs_ruleset_entry`, so where the ruleset has no `modules.lottery` entry it doesn't load at all: no menu link, no
page and no daily draw (RealmForge's [MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md),
"Off for this ruleset").
`sovereign` has one:

```php
'modules' => [
    'lottery' => ['resource' => 'credits', 'max_stake' => 2500, 'daily' => 3, 'allow' => ['credits', 'notice']],
],
```

- `resource` is what a ticket costs and a prize is paid in.
- `max_stake` is the most a ticket may cost; the price setting below must not be higher.
- `daily` is how many tickets a player may buy in a day (UTC).
- `turns` is optional: the turn cost of a ticket. The module asks for none of its own, so the ruleset's value, or 0, applies.
- `allow` must list the resource (the draw pays prizes in it) and `notice` (the draw tells each holder how the ticket did).

The ruleset words the notices in its language file, with these parameters:

| Line | Parameters |
|------|------------|
| `news.module.lottery.won` | `numbers` (the draw), `ticket` (the player's numbers), `matches`, `prize`, `resource` |
| `news.module.lottery.lost` | `numbers`, `ticket`, `matches` |
| `news.module.lottery.jackpot` | `empire`, `prize`, `resource`, `numbers` |

## Settings

On the admin panel's **Modules** page:

| Setting | Default | What it is |
|---------|---------|------------|
| `price` | 2,500 | The price of a ticket, in the ruleset's resource for the module. The ruleset's cap on a stake also applies |
| `seed` | 250,000 | The jackpot at the start of a round and after it is won |
| `share` | 60 | The percent of a ticket's price that goes into the jackpot (0 to 99) |

## State

This is version 0.2.1, released on 2027-01-01 and tagged `lottery-v0.2.1`. It changes only the `engine` range, to
`^0.6 || ^0.7 || ^0.8 || ^0.9`: version 0.2.0 had dropped RealmForge 0.6, and this one takes it again and adds 0.9. It is
tested on RealmForge 0.6, 0.7 and 0.8, and on 0.9 from RealmForge's dev branch. Its checks are in
`tests/empire/lottery.php`: the rules on their own, and the module in a game of `sovereign` on a test database.

## Installing

1. It needs RealmForge 0.6 or later (module API 2, with its pictures) and a ruleset with a `modules.lottery` entry.
2. Copy this folder to `modules/lottery/` on your server (without the `empire` folder it sits in here).
3. On RealmForge 0.6, if its tested-version check is on, add the entry from the release's notes to
   `config/modules.php` first; RealmForge 0.7 and later need no entry.
4. On the admin panel's **Modules** page, **Install** it, then **Switch on**.

From RealmForge 0.7 the module's own `module.json` decides whether it fits: the module is offered when its engine range
(`^0.6 || ^0.7 || ^0.8 || ^0.9`) takes your RealmForge and its game families and rulesets match your game, with no
list of tested versions to keep. RealmForge 0.6 reads no engine range and keeps that list (step 3).

To upgrade, replace the folder with the new version's files and choose **Upgrade** on the Modules page. Removing the
module offers to keep its tables (`mod_lottery_...`), so installing it again finds its tickets and draws.

## Files

| File | What it holds |
|------|---------------|
| `module.json` | The manifest: name, title, version, category, API, class, families, rulesets, hooks and settings |
| `Lottery.php` | The module's class: buying a ticket through the host, the draw on `round.daily`, the menu link and the page |
| `Rules.php` | The game's rules with no database: picks, quick picks, matches, prizes, the jackpot's split and growth, the odds |
| `migrations/0001_lottery.sql` | Its tables: tickets, draws and jackpots |
| `views/lottery.php` | The page's template |
| `assets/` | The pictures: the banner across the top, one for buying tickets and one for the last draw, generated by Dragonsys (the prompts are in `docs/images/modules.md`) |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. The author is Dragonsys. All names and text
are new.
