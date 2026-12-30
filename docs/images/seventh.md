# Seventh Day: images

What pictures the original had, where RealmForge shows Seventh Day's own pictures, and the prompts I use to generate
them.

## The original's pictures

**On The Seventh Day** shows no evidence of pictures.

- The v1.23 package has no art files. It holds the program, documents, data and configuration files, and a numbered
  set of miracle files that I did not open and that are probably text.
- The documents name a bottom status bar, a help menu, a religions list and a Top Scores screen on quitting. None of
  these is a picture.
- Nothing verified beyond that.

Sources:

- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/7d_123.zip/SYSOP.DOC

## Where RealmForge shows pictures

Seventh Day has no land, buildings, units, ops or attack types: its miracles, banishing and ending are actions on the
Heavens page. So it uses only these slots:

| Slot | Shown | Keys |
|------|-------|------|
| `logo` | In the header, before the game's name | one picture |
| `banner` | At the top of the front page and the Round page (the original had no title picture to replace) | one picture |
| `favicon` | The icon in the browser's tab: the logo, scaled to a 256 px PNG | one picture |
| `resources` | Beside the stores on the God page | `followers`, `energy`, `respect` |

The 25 miracles, banishing and ending have no slot in the engine, so they have no pictures yet (see "Later").

## Style

Put this block in front of every prompt:

> Luminous painted illustration for a mythic but friendly strategy game about young gods on a newly made world. Soft
> glows, simple bold shapes and visible brush texture. Palette from the game's Dawn theme: deep violet (#1d1740 and
> #2b2358) for shadows and sky, gold (#e8c15a) as the main accent, pale rose (#e9a6a0) for warm details, sky blue
> (#7fb8e6) for air and water, and ivory (#f6f0df) for light surfaces. Light comes from a dawn glow behind the subject,
> with a gentle rim of gold. Original artwork. No text or lettering of any kind, no logos, no watermarks, no borders or
> frames. Icons: transparent background, one subject centred with clear margins, a bold silhouette that still reads at
> 32-64 px, simple shapes and few small details.

Sizes: I generate icons square (1024 x 1024) and scale them down to 256 x 256, and the logo square, scaled to 512 (and
to a 256 px PNG for the favicon). The banner is generated wide and cropped to 3:1 at its full width. The engine's limits
are 512 KB and 1024 px a side (2400 for the banner), at most 300 images. This ruleset needs 5 pictures: the banner and
4 square ones, plus the favicon scaled from the logo.

## Prompts

### `logo.webp` — Logo (slot `logo`, and `favicon.png`)

A small radiant sun-disc with seven rays, one of them longer and tipped with a tiny star. One bold emblem, centred on a
transparent background. No lettering.

### `banner.webp` — Banner (slot `banner`)

A newly made world seen from above the clouds at dawn: a curved green horizon, soft gold light breaking over it, and
tiny glowing figures with raised hands gathered on a hilltop. A calm dark violet sky on the right. Very wide landscape.

### `resource-followers.webp` — Followers (slot `resources`, key `followers`)

A small group of three simple hooded figures with raised hands, each with a tiny gold glow.

### `resource-energy.webp` — Energy (slot `resources`, key `energy`)

A glowing gold orb of light with a small bolt in its centre and a halo.

### `resource-respect.webp` — Respect (slot `resources`, key `respect`)

A small bowing figure offering up a laurel wreath that glows rose.

## Later

These have no slot in the engine yet. If one comes (pictures in a ruleset's own pages for its own keys), they get
prompts here: the 25 miracles in order (`breeze`, `dew`, `sunbeam`, `fireflies`, `blossom`, `rain`, `rainbow`,
`spring`, `stones`, `harvest`, `thunder`, `aurora`, `stars`, `tide`, `mist`, `quake`, `bloom`, `geyser`, `mountain`,
`comet`, `eclipse`, `tree`, `light`, `sky`, `dawn`), banishing, ending a god, Hell and the final battle. The prompts I
wrote for the miracles before the build are in this file's history.
