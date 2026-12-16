# Frontier: images

What pictures the original had, which RealmForge slots Frontier is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Traders family is not in the
engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**Planets: The Exploration of Space** added "new ANSI graphics" in version 2, according to a 1996 review. Two title
screens are shown on the wiki. No list of which screens had pictures was found, so everything beyond the title screens
is unverified.

Sources:

- https://breakintochat.com/wiki/Planets:_The_Exploration_of_Space

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The traders family is not built in the engine yet, so its slots may change when it is built. Frontier may also become a
game mode of Starlane Traders instead of a ruleset of its own, which would move its pictures to that ruleset.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens | none |
| `terrain` | The map's terrain | kinds of star system (later) |
| `land_types` | Land table and settle form | the kinds of world a captain claims (later) |
| `resources` | Stores, round pools, market goods | what a system yields (later) |
| `units` | Forces table, War page pickers | the ships (later) |

## Style

> Luminous painted space illustration with clean shapes and soft glows, adventurous and clear. Palette: deep navy
> (#0c1630), teal (#35c0c8), amber (#f0a944), nebula violet (#6a4ba0) and chart cream (#ece6d2). Light is a warm star
> on one side and a cold nebula glow on the other. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit uncharted space. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A small round compass whose needle is a four-pointed star, with a thin ring orbiting it. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide view from a small survey ship's window of an uncharted star system: a ringed planet, two moons, a glowing teal
nebula, and a faint trail of survey markers leading away. A calm dark star field on the right leaves room for the
page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `terrain`: the kinds of star system on the chart.
- `land_types`: the kinds of world a captain claims.
- `resources`: what the systems yield.
- `units`: the explorers' ships.
- The things a captain meets in a system, if the engine gets a slot for them.
