# Frontier

*Explore uncharted star systems a day at a time and claim what you find.*

| | |
|---|---|
| Key | `frontier` |
| Version | 0.1.0-dev |
| Family | traders |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

A space exploration game. Each day, captains push into star systems no one has charted, meet whatever is waiting
there, and claim what they find. It may become a game mode of Starlane Traders instead of a ruleset of its own; that
is decided when it is built.

## Based on Planets: The Exploration of Space

Frontier is based on **Planets: The Exploration of Space**, the BBS door game written by Seth Robinson, and on my own
Exploration Rounds design. Like it, Frontier is a game of exploring star systems one day at a time and meeting what
lives there.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. Planets: The Exploration of Space belongs to its author; this
project is not affiliated with or endorsed by Seth Robinson.

## State

Being forged. For now the package holds only its identity (`ruleset.json`) and a `config.php` that sets just the turn
model. It belongs to the Traders family, which RealmForge doesn't have yet, so no server lists it until the engine
gains that family. I'll build it on its own `feature/frontier` branch, and it reaches `main` with its first release,
tagged `frontier-v<version>`. The design is in RealmForge's
[TRADERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/TRADERS_PLAN.md), and the numbers will come
with the build.

## Installing

Not yet: it needs a RealmForge version with the Traders family. Once there is one, the steps are the same as for every
ruleset: check that the engine version falls inside the manifest's `engine` range, copy this folder to
`rulesets/frontier/` on your server, add the release's tested-version entry to `config/rulesets.php`, and install a
new server with it.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now only the turn model |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
