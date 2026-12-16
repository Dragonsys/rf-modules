# Clanhold: images

What pictures the original had, which RealmForge slots Clanhold is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in the
engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**The Clans** had text-mode block and line-drawing art, checked in its published source.

- Title screens and a welcome banner.
- A Mines screen.
- The main menus.
- Art panels beside the Market, Mail and Church menus.
- Travel, help, training hall, town, empire, alliance, voting, wizard, pawn, donate and disbanded screens are plain
  text.
- The logo files in the distribution are for the documents, not screens of the game.

Sources:

- https://gitlab.synchro.net/main/sbbs (path `src/doors/clans-src`)
- https://breakintochat.com/wiki/The_Clans

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens and welcome banner | none |
| `buildings` | Buildings table and queue; plays the part of the Market, Church and Mines panels | the village's buildings (later) |
| `units` | Forces table, War page pickers | the clan's fighters (later) |
| `resources` | Stores, round pools, market goods | the clan's goods (later) |

## Style

> Warm painted illustration of a hearth-and-timber village, sturdy shapes and visible brush texture. Palette: pine
> green (#2f5a3e), bark brown (#6b4a2f), torch orange (#e08a2c), slate (#4a5560) and bone (#eadfc6). Light is low,
> from a torch or a late sun on the left. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a clan village. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A round wooden shield with a simple carved hold-fast gate on its face, crossed behind by two spears. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide hill village at dusk: timber longhouses with smoking roofs, a palisade, a market square with a few small
figures, banners on poles, pine forest behind. Torchlight on the left, a quiet dark sky on the right leaves room for the
page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `buildings`: the village's buildings (market, church, mines, training hall and the rest).
- `units`: the clan's fighters, one icon per kind.
- `resources`: the clan's goods and money.
- The war and alliance screens, if the engine gives them a slot.
