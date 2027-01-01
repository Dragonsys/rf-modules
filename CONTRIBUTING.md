# Contributing

This page lists what a package has to meet before I accept it here: a ruleset, a module, or any other add-on. The
[README](README.md) describes the layout, installing and releases; RealmForge's own
[RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) and
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md) describe the two formats, and I do not
repeat them. Where this page and the engine's documents differ, the engine's documents and code win, and I fix this page.

## Every package

- **Place.** A package sits in its game family's folder (`empire`, `orders`, `saga`, `traders`), as the README's
  "Layout" shows: `rulesets/<family>/<key>/`, `modules/<family>/<name>/`, `modules/<family>/<key>/<name>/` for one game, and
  `modules/all/<name>/` for every game of every family. The family and game folders exist only here: on a server the
  package goes straight into the engine's own folder.
- **A README of its own.** It says what the package is, its state, the engine versions it needs, how to install it, what
  its files hold, and its license. Copy the shape of a finished package: `rulesets/empire/cornerkings/README.md` for a
  ruleset and `modules/empire/lottery/README.md` for a module. Everything in it must be true of the code at that version.
- **License.** Creative Commons BY-NC-SA 4.0 or later, like RealmForge and the rest of this repository. The manifest says
  `"license": "CC BY-NC-SA 4.0"`, and the README links the license.
- **Clean room.** A package that remakes a game follows its mechanics only. Every name, line of text, number and picture is
  new, and nothing is copied from the original game or its files (RealmForge's
  [CLEAN_ROOM.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/CLEAN_ROOM.md)).
- **Versions.** [Semantic Versioning](https://semver.org/spec/v2.0.0.html). A package that has not had its first release
  is `0.1.0-dev`, and its first release is 0.1.0 (the six empire rulesets had theirs together). Each package is released
  on its own and tagged `<key>-v<version>`, with the package's key or name. After a release, the package's version on
  `dev` becomes its next `-dev` version. Every release gets a dated entry in [CHANGELOG.md](CHANGELOG.md), newest
  first.
  A package's manifest carries everything an engine needs to decide whether it fits (`engine` in `ruleset.json` and
  `module.json`, plus `api`, `families` and `rulesets` for a module). RealmForge 0.7 and later keep no lists of tested
  versions or file hashes. RealmForge 0.6 does: with its tested-version check on, a server loads a ruleset or module
  only if its entry, a SHA-256 of every file made by the engine's `scripts/ruleset_hashes.php` or `module_hashes.php`, is
  in `config/rulesets.php` or `config/modules.php`. So the GitHub release of a package whose range includes `^0.6` comes
  with its 0.6 entry, made with RealmForge 0.6's script against the released commit, and a package that takes only 0.7
  and later has none.
  A range that drops an engine version breaks the package for servers on it, so it raises the minor before 1.0: the
  empire rulesets and modules that dropped RealmForge 0.6 went from 0.1.x to 0.2.0. A range that takes another engine
  version breaks nothing and raises only the patch, as 0.2.1 did when it took 0.6 again and added 0.9.
- **Checks.** Every package has a file of checks, `tests/<family>/<key>.php` (`tests/all/<name>.php` for a module in
  `modules/all/`), written with `tests/lib/check.php`. It is run with:

  ```
  php tests/<family>/<key>.php <path to realmforge>
  ```

  CI runs every `tests/<family>/*.php` it finds against RealmForge's `dev` branch, so a new file needs no registration.
  The checks pass against `dev` with no notice, warning or deprecation: the engine's own tests fail on any, and mine
  hold the same bar. The package checks do not go through the engine's runner, so I run them once with every error
  thrown, by putting this in a file and passing it as `php -d auto_prepend_file=strict.php tests/...`:

  ```php
  <?php
  error_reporting(E_ALL);
  set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
      if (!(error_reporting() & $no) || str_contains($msg, 'Cannot modify header information')) {
          return false;
      }
      throw new ErrorException($msg, 0, $no, $file, $line);
  });
  ```
- **What CI checks.** [check.yml](.github/workflows/check.yml) lints PHP on 8.4, 8.5 and 8.6 and JSON syntax, runs the
  package checks on PHP 8.4 and 8.6 against a MariaDB server it starts first (retrying the image pull, which fails now
  and then), and scans with SonarQube Cloud. A pull request must be green and pass SonarQube Cloud's "Sonar way" gate
  on new code: ratings of A for security, reliability and maintainability, at most 3% duplicated lines, and every
  security hotspot reviewed. Coverage is not measured (`sonar.coverage.exclusions=**/*`). In the checks that means: no
  `mt_rand()` or `rand()` (Sonar flags them). For dice use `tests/lib/dice.php` (`Dice`, known rolls) or
  `tests/lib/computer.php` (`SeededRandom`, a seeded generator), and keep repeated test code in `tests/lib/` instead of
  copying it between files.
- **Workflow.** There is an issue before the work starts (a feature, bug fix or doc change), and the work goes on a branch
  from `dev` named `feature/`, `fix/`, `docs/` or `chore/`, with one commit per task and a pull request into `dev` that
  says "Closes #n" ("Part of #n" when an issue spans several pull requests). A change players would see is reviewed on the
  test site before it is merged. Only releases go to `main`.

## Rulesets

**The key.** It comes from the game's own name, never from the original's. It is 2 to 20 lower-case letters or digits,
starting with a letter, and is the folder's name. It must not be one of `Rulesets::RESERVED` in the engine's
`src/Core/Rulesets.php` (the names of engine tables: `player`, `title`, `trade`, `world`, `bank` and more), which the
engine refuses. Check the current list before you choose.

**Base files for a new game.** A new game first comes to `dev` as its base files, through its own pull request, with a
build issue titled "<Game> (<key>): build the ruleset" (type Feature, label `enhancement`) that lists the work. The
real build then happens on `feature/<key>`, and the game is released once it is built. The base files are:

- `ruleset.json`: key, name, tagline, version `0.1.0-dev`, family, engine range, author and license (see the engine's
  RULESETS.md, "The manifest"), and `class` only once there is one;
- `config.php`: no game numbers yet, only the family's turn model if it has one (`'turn_model' => 'DailyTurns'` for the
  Saga rulesets and `frontier`; `starlane` leaves it out, since the Traders engine will choose it; an Orders ruleset
  holds nothing, since `turns` counts as part of its game there); a server shows such a game as "being forged";
- `README.md`, with its State saying "being forged";
- a row in the README's table of rulesets.

The game also gets its file `docs/images/<key>.md` and a row in `docs/images/README.md`.

**The README.** Its header table has Key, Version, Family, Engine, Turn model and License, and the sections follow in the
order of `rulesets/empire/cornerkings/README.md`: The game, Computer players (once the game has them), Based on, State,
Installing, Files, License. The "Based on <original game>" section names the original, its author and its owner, says the
package is a clean-room remake whose rules follow the original's mechanics while every name, line and number is new, and
says the project is not affiliated with or endorsed by the original's authors. The rest of the README does not use the
original's names. Where no original can be studied, the README says it is a new design on the same premise instead.

**The engine range.** `engine` in `ruleset.json` and `module.json` lists every RealmForge minor the package has been
tested on and works with, such as `^0.6 || ^0.7 || ^0.8 || ^0.9`. A package whose config uses a section that only a later
engine knows starts at that minor instead, since an older engine would refuse the section or play the game without it
(`seventh`, for one, uses `round.end.days_left`, which only 0.7 and later accept, and an Orders or Saga game needs the
engine that brought its family: 0.7 for Orders, 0.8 for Saga). A caret range before 1.0 takes only its own minor, and
`^0.9` takes `0.9.0-dev` as well as 0.9.x. After every RealmForge release, every ruleset and module gains the next minor
(`^0.10` after 0.9.0), in its manifest, in the README's Engine row and in its install step, on `dev` and on every open
feature branch. I do this as its own change and test it against every minor in the range. A package keeps every engine
version it still works with: one leaves the range only when I decide it should.

**The config.** `config.php` holds the game's numbers in the engine's sections. Every top-level section in the table of
"The config file" in the engine's RULESETS.md belongs to the engine (`bank`, `pools`, `shared_tax`, `upkeep`,
`management`, `daily_titles`, `defeat`, `map`, `computer`, `paths`, `images`, `themes` and the rest), and the engine
rejects a ruleset that uses one for something else: glassfalcon keeps its bank building's rate in `bank_interest` because
`bank` is the engine's. A section of
the ruleset's own gets a name the engine does not use, with the key as a prefix if in doubt.

**Rules of its own.** Write a class in `src/` (named in the manifest's `class`, extending `ConfigRuleset`) only for a rule
that the config cannot express (`ConfigOrdersRuleset` in place of `ConfigRuleset` for an Orders game, as
`src/DynastyRuleset.php` does). It keeps its numbers in config sections of its own and checks them itself, listing every
problem and throwing `InvalidRulesetException`, as `src/CornerKingsRuleset.php` does for `corner`. The checks cover each
rule worked out by hand with known dice, and that bad values in the section are refused. A rule the engine cannot support
without a change goes into [docs/ENGINE_CHANGES.md](docs/ENGINE_CHANGES.md), with the package that waits on it.

**Wording and pages.** All text is in `lang/en.php`, with no placeholder the engine never fills (`tests/lib/check.php`
has `unfilledPlaceholders()`), and the pages the game replaces are in `views/`. The checks render each page.

**Pictures and themes.** A built game has its own pictures, each generated and never taken from, traced from or modelled on
an original's art, and two colour themes (`themes` and `default_theme`, each with all nine colours and a name in
`lang/en.php`). `docs/images/<key>.md` records whether the original had pictures, the engine slots the game really uses
(a game with only `ruleset_actions` gets a logo, a banner, a favicon and resources), the style block and one prompt for
each picture. Following `docs/images/README.md`, icons are square and scaled to 256 px, the logo to 512 px, the favicon
is a 256 px PNG, and the banner is 3:1 at the width it was generated (about 2172 x 724, never over 2400), all as WebP
except the favicon. The `images` section names them. The checks call `themeProblems()` and
`\RealmForge\Core\Images::warnings()` and expect no problems: no missing file and no limit passed (512 KB, 1024 px a
side, 2400 px for a banner or logo, 300 pictures). The README says the pictures are generated and links the prompts.

**Computer players.** The server can run computer players in a ruleset, and they must be able to play like a person:
everything a regular player can do, through the game's own actions, with one exception. A computer player never makes a
play that ends a round. A built empire ruleset therefore has a `computer` section:

- `names`: at least five `players` words (2 to 12 letters or digits) and five `empires` words, in the game's voice;
- `actions`: a hint for each own action the engine's strategy cannot read: a `weight`, a `target` (`rival`, `ally` or `any`)
  for an action that needs one, and `never: true` for the actions that end the round;
- `strategy`: a class in `src/` implementing `ComputerStrategy`, written only when the built-in strategy cannot play every
  action a player can (an action whose use depends on state it cannot read, or one that needs a number or a prior move).
  It reuses `EmpireStrategy` for the rest, and plays the actions with judgment, as `src/CornerKingsStrategy.php` does.

The README has a "Computer players" section that says how they play and which plays would end a round, and that they are
kept away from them. The checks cover the names (`computerNameChecks()`), that the hints never let the round-ending play
through, that rival actions always carry a rival, and, with the strategy, a sweep over every personality, difficulty and
seed (`computerSweep()`) showing it plays what it should and never what ends the round.

**Group attacks and nations.** `combat.group` and `diplomacy.nations` are the engine's sections. A ruleset
that turns them on sets only the numbers that suit its game (how long a group stays open, how large it grows, the share of
the spoils each member keeps, a leader's term) and words the `news.group_*`, `done.*_group_attack` and `error.group_*`
lines, and for nations `term.leader`, in its own voice. The engine's computer players join groups and vote on their own, so
no strategy code is needed. The checks call `groupSettingChecks()` and `groupComputerChecks()` from `tests/lib/group.php`
and work one pool's shares by hand with `groupSplit()`.

## Modules

- **Name.** 2 to 32 lower-case letters, digits or `_`, starting with a letter, and the folder's name. The class is in the
  namespace `RealmForge\Modules\<Name>`.
- **`module.json`.** `"api": 2`, `class`, `version` (`0.1.0-dev` until the first release), `engine` (the range it was tested
  on, written as a ruleset's is; RealmForge 0.7 and later refuse a module without one), `author`, `license`, `title`, a
  `description` and a `category` (which the admin's Modules page groups by), `families` (`["empire"]`, or `["*"]` for a
  module in `modules/all/`), `rulesets` (`["*"]` unless it is for given games), the `hooks` and the `settings`. The
  README's Engine row names the lowest RealmForge version the module needs.
- **A ruleset entry.** A module that works only with a `modules.<name>` entry in the ruleset (limits, a resource, host
  rights) says `"needs_ruleset_entry": true`, so it is not loaded in a game whose ruleset has no entry. Its README shows the
  entry, and the ruleset that offers it carries the entry (`sovereign` has one for the lottery). The checks cover the
  key and, where the engine has `Modules::offReason()`, that a ruleset without the entry does not load it.
- **Tables.** A module's migrations only create, change and fill its own tables, named `mod_<name>_...`.
- **Pictures** are optional: `images` in `module.json`, the files in `assets/` (PNG, JPEG, WebP or GIF, never SVG; at
  most 512 KB and 1024 px, 2400 px for a banner), shown with `$modImg->tag()` or `$this->module->image()`. They are
  generated like a ruleset's and never from an original game's art. They keep to the modules' shared neutral style, since a
  module shows up in every ruleset of its family, and their prompts go in `docs/images/modules.md`.
- **Checks.** `tests/<family>/<name>.php` runs the manifest through the engine's own checker (no problems), the rules on
  their own, and a module that keeps data in a game on a throw-away database. That part needs
  `RF_TEST_DB_HOST`, `RF_TEST_DB_PORT`, `RF_TEST_DB_USER` and `RF_TEST_DB_PASS` (an account that may create databases named
  `rf_test_*`) and is skipped without them. CI sets them, and sets `RF_TEST_DB_REQUIRED` so a skipped part fails.
- **README.** Its header table has Name, Version, Module API, Category, Engine, Families, Rulesets and License; the
  sections are What it does, What a game needs (when it needs a ruleset entry), Settings, State, Installing, Files and
  License, as in the lottery's README.

## Themes and other add-ons

A theme goes in `themes/<family>/[<key>/]<name>/` and any other add-on in `addons/<family>/[<key>/]<name>/`, laid out like
a module for one game or a family, as the README's "Layout" says. Neither folder exists yet and RealmForge's documents
describe no package format for either, so I agree what such a package must hold with the engine's documentation before I
accept one. It meets everything under "Every package": a README of its own with the engine versions it needs, its own
checks in `tests/<family>/<name>.php`, and the same license. Colour themes of a single game belong in that ruleset's
`themes`.

## Security problems

Report a security problem privately, through this repository's **Security** tab ("Report a vulnerability"), not in a
public issue. I fix it before it is made public.

## This page

I keep CONTRIBUTING.md current: whenever a rule for packages changes (an engine requirement, a reserved key, the engine
range, pictures, computer players), I change it in the same pull request, and I review it in full with the other docs at
every release.
