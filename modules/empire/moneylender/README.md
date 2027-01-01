# Moneylender

*A lender and a vault for empire games: borrow against what the empire is worth, pay interest every day, and keep part
of the money where attacks and thieves cannot reach it.*

| | |
|---|---|
| Name | `moneylender` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Module API | 2 |
| Category | Economy (the group it sits in on the admin's Modules page) |
| Engine | RealmForge 0.6 or later |
| Families | empire |
| Rulesets | all (`*`), but it loads only where the ruleset has a `modules.moneylender` entry |
| License | CC BY-NC-SA 4.0 or later |

## What it does

The engine's own bank (accounts, interest, term investments; a ruleset's `bank` section) is left as it is. This module
adds what the bank lacks: borrowing, and a safe place for money. It works in one resource, the one the ruleset names for
the module. Its page is `/m/moneylender`, and the menu links to it for a signed-in player.

### Loans

- **Borrowing.** An empire may owe up to a share of what it is worth, and never more than the ruleset's `max_stake` for
  the module. The money is paid to the empire at once.
- **What the empire is worth.** Its net worth when the ruleset works one out (a `networth` section, so the empire's
  saved net worth is above 0), and its score when it does not. The limit is that worth times the `credit_share` setting
  (a percent), rounded down, then held to `max_stake` when the ruleset sets one. The limit covers everything owed,
  interest included: borrowing is refused when the empire already owes up to it. The worth is read from the empire as it
  was last saved, so it moves as the empire grows. Worth counts what the empire holds and owns, not its vault.
- **One loan.** An empire has one loan account. Borrowing more adds to it and does not move its due date. The loan falls
  due `term` days after the empire started owing, and repaying it in full clears the date.
- **Interest.** At every daily run, after the game's own daily run is done, the account gains `interest` hundredths of a
  percent of everything owed, rounded up (so 1% of 3,030 is 31, never 30). A day is added once, however often the daily
  run fires. A loan taken after a day's run first pays at the next run. An empire that is out of the game stops paying.
- **Repaying.** Any part, any time, from the page: a sum, or "repay all I can", which pays the lesser of the debt and what
  the empire holds. Asking for more than is owed pays what is owed. A part payment leaves the due date where it was.
- **Collection.** At the daily run once the loan is due, after the day's interest, the lender collects: it takes what is
  owed from what the empire holds, down to nothing, and then from the empire's vault, down to nothing. The vault is not
  a way out of a debt. **What the lender could not take stays as debt**: it keeps gaining interest, and it is collected
  again at each following daily run from whatever the empire has then. Nothing is written off. Each collection starts a
  ban: the empire cannot borrow until `ban_days` days after the latest one, which is true even once the debt is paid. A
  loan that is due but not yet collected (the daily run has not come yet) also blocks borrowing.

### The vault

- Money put in leaves the empire (it is taken through the module host) and is kept in the module's own table, so attacks,
  covert ops and thieves cannot touch it. It is not part of the empire's score or net worth either.
- Each deposit pays a fee of `vault_fee` hundredths of a percent of the amount put in, rounded up. The fee is lost, not
  paid to anyone. A deposit too small to leave anything after its fee is refused.
- A vault holds at most `vault_cap`. A deposit whose remainder does not fit is refused, and the refusal says the
  largest sum that would.
- Taking money out is free, and always allowed, whatever the switches say.
- Only an overdue loan reaches the vault (see Collection). When a round ends, what is left in vaults is left behind with
  the round.

### What the admin controls

All of it in the module's settings (below): the rates, the limit, the term, the ban, the fee and the cap, and two
switches, one for loans and one for the vault. Switching loans off stops new loans only: loans already made still gain
interest, fall due, get collected and can be repaid. Switching the vault off stops deposits only: money can still be taken
out.

## What a game needs

The module runs only in a game whose ruleset gives it limits, in its `modules` section (RealmForge's
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md#the-host)). It sets
`needs_ruleset_entry`, so where the ruleset has no `modules.moneylender` entry it does not load at all: no menu link, no
page and no daily run. `baronies` has one:

```php
'modules' => [
    'moneylender' => ['resource' => 'gold', 'max_stake' => 100000, 'daily' => 10, 'allow' => ['gold', 'notice']],
],
```

- `resource` is what is lent, repaid, put in the vault and collected.
- `max_stake` is the most any one empire may owe at a time, whatever its worth allows. Leave it out for no cap but the
  worth. `max_stake_share` is not used.
- `daily` is how many moves (a loan, a repayment, a deposit or a withdrawal) a player may make in a UTC day. A refused
  move does not count.
- `turns` is optional: the turn cost of a move. The module asks for none of its own, so the ruleset's value, or 0, applies.
- `allow` must list the resource (the daily run collects it) and `notice` (the daily run tells the empire about interest
  and collections). Without the resource nothing is collected from the empire (only from the vault); without `notice`
  the daily run is silent.

A ruleset that wants loans worth having gives the empire a worth in the same units as its money, with a `networth` section,
or sets `credit_share` for the size of its scores: where the score is small beside the money (Sovereign Stars scores about
270 for an empire holding 10,000 credits), 50% of the score is nothing, so `credit_share` is raised to suit.

### Wording the notices

The module posts news through the host, as `module.moneylender.<event>`. The ruleset words each one in its language file
as `news.module.moneylender.<event>`, with these parameters (every notice posted by a move also has `net`, `stake`,
`kind` and `resource`):

| Line | When | Parameters |
|------|------|------------|
| `news.module.moneylender.borrowed` | A loan is made | `amount`, `owed` (now), `days` (the term), `resource` |
| `news.module.moneylender.repaid` | A repayment | `amount`, `owed` (what is left), `resource` |
| `news.module.moneylender.interest` | The day's interest is added | `amount`, `owed` (now), `resource` |
| `news.module.moneylender.collected` | The lender collects an overdue loan | `taken` (from the empire), `vault` (from the vault), `left` (still owed), `ban` (days), `resource` |
| `news.module.moneylender.deposited` | Money goes in the vault | `amount` (paid), `fee`, `vault` (what it holds now), `resource` |
| `news.module.moneylender.withdrawn` | Money comes out | `amount`, `vault` (what it holds now), `resource` |

## Settings

On the admin panel's **Modules** page. Rates are in hundredths of a percent: 100 is 1%.

| Setting | Default | What it is |
|---------|---------|------------|
| `loans` | on | Offer loans. Off: no new loans, but existing ones carry on |
| `vault` | on | Offer the vault. Off: no deposits, but withdrawals still work |
| `credit_share` | 50 | The most an empire may owe, in percent of its worth (1 to 100,000) |
| `interest` | 100 | Interest added to what is owed at each daily run, per 10,000 (0 to 10,000) |
| `term` | 7 | Days from the day an empire starts owing until the loan falls due (1 to 365) |
| `ban_days` | 3 | Days an empire cannot borrow after a collection (0 for no ban) |
| `vault_fee` | 100 | Fee on each deposit, per 10,000 of the amount put in (0 to 5,000) |
| `vault_cap` | 100,000 | The most one vault may hold, in the ruleset's resource |

## State

This is version 0.2.1, released on 2027-01-01 and tagged `moneylender-v0.2.1`. It changes only the `engine` range, to
`^0.6 || ^0.7 || ^0.8 || ^0.9`: version 0.2.0 had dropped RealmForge 0.6, and this one takes it again and adds 0.9. It is
tested on RealmForge 0.6, 0.7 and 0.8, and on 0.9 from RealmForge's dev branch. Its checks
are in `tests/empire/moneylender.php`: the rules on their own, and the module in a game of `sovereign` (given a
`modules.moneylender` entry and a simple net worth for the test) on a test database.

## Installing

1. It needs RealmForge 0.6 or later (module API 2, with its pictures) and a ruleset with a `modules.moneylender` entry; a
   ruleset with no entry leaves the module out.
2. Copy this folder to `modules/moneylender/` on your server (without the `empire` folder it sits in here).
3. On RealmForge 0.6, if its tested-version check is on, add the entry from the release's notes to
   `config/modules.php` first; RealmForge 0.7 and later need no entry.
4. On the admin panel's **Modules** page, **Install** it, then **Switch on**.

From RealmForge 0.7 the module's own `module.json` decides whether it fits: the module is offered when its engine range
(`^0.6 || ^0.7 || ^0.8 || ^0.9`) takes your RealmForge and its game families and rulesets match your game, with no
list of tested versions to keep. RealmForge 0.6 reads no engine range and keeps that list (step 3).

To upgrade, replace the folder with the new version's files and choose **Upgrade** on the Modules page. Removing the
module offers to keep its tables (`mod_moneylender_...`), so installing it again finds its accounts and ledger.

## Files

| File | What it holds |
|------|---------------|
| `module.json` | The manifest: name, title, version, category, API, class, families, rulesets, hooks and settings |
| `Moneylender.php` | The module's class: loans, repayments and the vault through the host, the daily interest and collection on `round.daily`, the menu link and the page |
| `Rules.php` | The rules with no database: worth, the credit limit, interest and fees rounded up, the vault's largest deposit, the order of a collection, reading a typed amount |
| `migrations/0001_moneylender.sql` | Its tables: `mod_moneylender_accounts` (what each empire owes and keeps in its vault), `mod_moneylender_ledger` (what happened) and `mod_moneylender_days` (the latest daily run seen) |
| `views/moneylender.php` | The page's template |
| `assets/` | The pictures: the banner across the top and one each for loans and the vault, generated by Dragonsys (the prompts are in `docs/images/modules.md`) |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. The author is Dragonsys. All names and text
are new.
