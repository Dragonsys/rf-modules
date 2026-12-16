# Throne of Durunghin: images

What pictures the original had, which RealmForge slots Throne of Durunghin is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in
the engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**Usurper** had text-mode screen files, shown in colour with ANSI on and as plain text otherwise (24 pairs in the
open-source port). Verified in the port's source:

- A logo splash at startup (one picked at random).
- The main menu.
- The bank and the inn.
- The status screen (classic and extended).
- A picture when the player or a teammate dies to a monster.
- The final quest: a picture before the final doors, one of the supreme being before the last fight, and one when the
  game is completed.

Files for a crown, a heart, ice caves, an old man and a weapon shop exist, but their use is unverified (the weapon
shop one is commented out).

Sources:

- https://github.com/rickparrish/Usurper (folder `RELEASE/TEXT/`)
- https://breakintochat.com/wiki/Usurper

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the startup splash and main menu | none |
| `buildings` | Buildings table and queue; plays the part of the bank and inn screens | the town's places (later) |
| `units` | Forces table, War page pickers | the monsters of the dungeon levels, and teams (later) |
| `races` | Founding form and the overview | the characters' races (later) |
| `resources` | Stores, round pools, market goods | gold and the like (later) |

The death and final-quest pictures have no slot; they would need engine support for story pictures.

## Style

> Painted dark-fantasy illustration with rough stone textures and strong contrast, heroic and a little grim, nothing
> gory. Palette: stone grey (#4b4f58), torch gold (#e3a63c), deep crimson (#8c1f2b), royal purple (#53347a) and
> parchment (#e8dcc0). Light comes from torches and braziers, warm on the left and cold in the shadows. Original
> artwork, no text or lettering, no logos or watermarks, no borders. Icons on a transparent background, centred, one
> subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a dungeon and a throne. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

An empty stone throne with a plain gold crown resting on its seat, framed by an archway of rough stone. One bold
emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide view of a walled town on a hill above a dark cavern mouth: torch-lit streets and a castle with a tall keep on
the left, a stair of stone steps descending into the shadows on the right. A calm dark area on the right leaves room
for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `buildings`: the town's places (bank, inn, shops, the castle and the rest).
- `units`: the dungeon's monsters, by depth, and the town's teams.
- `races`: the characters' races, if the ruleset has them.
- `resources`: gold and the like.
- The throne itself, and a death picture, if the engine can show them.
