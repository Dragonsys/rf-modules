# Seventh Day: images

What pictures the original had, which RealmForge slots Seventh Day is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model), so only the logo and the banner have
prompts. The rest are listed under "Later".

## The original's pictures

**On The Seventh Day** shows no evidence of pictures.

- The v1.23 package has no art files (program, documents, data and configuration files, and a numbered set of
  miracle files that I did not open and that are probably text).
- The documents name a bottom status bar, a help menu, a religions list and a Top Scores screen on quitting. None of
  these is a picture.
- Nothing verified beyond that.

Sources:

- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/7d_123.zip/SYSOP.DOC

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page | none |
| `ops` | War page's books, reports and outcomes | the miracles (later) |
| `resources` | Stores, round pools, market goods | energy and followers (later) |
| `units` | Forces table, War page pickers | followers, if they are shown as forces (later) |

The original had no title picture to replace.

## Style

> Luminous painted illustration with soft glows and simple, bold shapes, mythic but friendly. Palette: deep violet
> (#1d1740), gold (#e8c15a), pale rose (#e9a6a0), sky blue (#7fb8e6) and ivory (#f6f0df). Light comes from a dawn glow
> behind the subject, with a gentle rim of gold. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit young gods and a newly made world. Sizes: generate icons
square (1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to
2400 x 800. The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A small radiant sun-disc with seven rays, one of them longer and tipped with a tiny star. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A newly made world seen from above the clouds at dawn: a curved green horizon, soft gold light breaking over it, and
tiny glowing figures with raised hands gathered on a hilltop. A calm dark violet sky on the right leaves room for the
page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `ops`: one icon per miracle, from the first small wonders to the greatest.
- `resources`: energy and followers.
- `units`: followers, if the engine shows them in the forces table.
