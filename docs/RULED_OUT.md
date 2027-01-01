# Games we ruled out

Games I considered for RealmForge and set aside, with the reason and the kind of framework that would suit them, so I
can look at another framework for them. The games I still think could become rulesets are in
[RULESET_IDEAS.md](RULESET_IDEAS.md); the engine changes some of them need are in
[ENGINE_CHANGES.md](ENGINE_CHANGES.md).

Last reviewed 2027-01-01. "Ruled out" is about RealmForge as it is planned: short sessions, a turn or a day at a time,
one ruleset per install, played in a browser. It says nothing about the quality of a game.

## Ruled out

| Game | Source | What kind of game | Why ruled out | A framework that would suit it |
|------|--------|-------------------|---------------|--------------------------------|
| Gangster Legends V2 | [ChristopherDay/Gangster-Legends-V2](https://github.com/ChristopherDay/Gangster-Legends-V2), MIT | A kit for building crime games | It is a kit, not a game, so there are no rules to remake. A crime ruleset could be a new design of my own some day | None: it is the framework |
| Battle of Destiny | [bodrpgonline.com](https://bodrpgonline.com/) | A small race-based PvP RPG | Almost abandoned: no players online, copyright to 2020. There is little to remake | None needed |
| Battle for Wesnoth | [wesnoth/wesnoth](https://github.com/wesnoth/wesnoth) | Tactics on hex maps, played turn by turn in live matches | It is played live in matches, not in short daily sessions | A live match or tactics engine |
| AI Town | [a16z-infra/ai-town](https://github.com/a16z-infra/ai-town) | A simulation of AI characters that you watch | A simulation to watch, not a game players compete in | None: a simulation |
| Marosia | [marosia.com](https://marosia.com/) | A live RPG community with a world its players write | Not open source, and no turns or rules to remake | A live-world engine |
| Nullvald | [nullvald.com](https://www.nullvald.com/) | A persistent idle fantasy RPG with one adventurer | A live commercial game; Wyrmhaven already covers its loop, and the Saga rulesets aren't built yet. Six generic ideas went into the feature table in RULESET_IDEAS.md instead | None needed |
| Vampire: The Masquerade, Nightquest | Not found as a game; the nearest are Choice of Games' *Vampire: The Masquerade* stories | Single-player interactive fiction, as far as I can tell | Not found, and the setting is a licensed one (World of Darkness), so its names and lore can't be used. The vampire ruleset in RULESET_IDEAS.md covers the theme | A choice-based story engine |
| Les Vampires and Mordre | Not found | Unknown | I found no game by these names ("Mordre" is Norwegian and Danish for "murder", so it may be a Nordic game). To look at again with a link | Unknown |

## Ruled out in part

| Game | Source | What fits | What doesn't | A framework that would suit the rest |
|------|--------|-----------|--------------|--------------------------------------|
| LORD II: New World | Seth Robinson, 1992, a BBS door game | The turn-based form: a map of screens, places, safe screens, castles and a bounty board (RULESET_IDEAS.md) | Walking live by keypress, seeing others move, live chat and live duels | A real-time live-world engine; the engine's plans have one, in TypeScript and Node.js |
| Worldkampf '72 | [worldkampf.com](https://worldkampf.com/) | A smaller version on the 0.5.0 map and its rules | A huge map, many towns and armies with positions of their own, volleys over game time (for now) | A large tile-map strategy engine, or a much extended RealmForge map (ENGINE_CHANGES.md, items 32 to 37) |
| MetalDerby and DBWorld | [MetalDerby](https://metalderby.mistyfrog.studio/), [DBWorld](https://dbworld.mistyfrog.studio/) | The whole game as a Saga ruleset | The cross-game war between two games on one server | A server that hosts several games or realms that score together |
| Spirit World | [alpha.spiritworld.io](https://alpha.spiritworld.io/) | Its skills and crafting (agility, fishing, smithing, brewing and more), quests and a bestiary, as ideas for `saga` | The game itself: a real-time pixel-art world drawn in the browser, where you walk, fight and gather live with other players | A real-time live-world engine with a 2D tile renderer |
| Lamentosa | [pt2.lamentosa.com](https://pt2.lamentosa.com/) | Its vampires against werewolves, PvP in rounds, masters, clan wars, monthly tournaments and elected leaders, as ideas for the vampire ruleset (RULESET_IDEAS.md) | The daily live group battle at a set hour, where every vampire online fights at once, and play built on live chat | A continuous (live) mode of the engine, like Pantheon Wars' |

## Set aside by the engine's plans

These come from RealmForge's own plans, not from my reading of one game, except Solarister, which is my own call.

| Game or feature | What the plan says | A framework that would suit it |
|-----------------|--------------------|--------------------------------|
| A Tabletop family (board and card games played as matches) | Dropped in 0.8.0 ([#387](https://github.com/Dragonsys/realmforge/issues/387)): a match waits on its slowest player, every game would need a rules engine of its own, and it would want a second core of matches and ladders. A head-to-head module for the empire games may come later here instead ([#230](https://github.com/Dragonsys/rf-modules/issues/230)) | A separate match engine, or a correspondence site |
| Real-time movement and combat in general | A non-goal for Saga version 1 and for RealmForge. The plans point to a separate live-world engine in TypeScript and Node.js | The live-world engine |
| Throne of Durunghin (based on Usurper) | Undecided between Saga (PHP) and the live-world engine. It is the largest game, so it comes last | Saga or the live-world engine |
| Pantheon Wars (a live, match-based version of On The Seventh Day) | Out of scope for now; it would use a continuous engine mode later | A continuous (live) mode of the engine |
| Solarister's real-time flights | Not ruled out: I would keep them as a "Haulage" mode of `starlane`, where the real clock is the change; the Traders plan does not list that mode yet | `starlane`, as a mode |
