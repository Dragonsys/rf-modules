# Wyrmhaven: images

What pictures the original had, which RealmForge slots Wyrmhaven is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in the
engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**Legend of the Green Dragon** was mostly text, with sparse images. In my archive of its releases
(Dragonsys/lotgd-archive):

- 0.9.0 to 0.9.4 ship four images named for a village, a forest, a dragon and a login dragon. Their use is inferred
  from the names (the village, forest and dragon pages, and the login page), not verified.
- From 0.9.4 there are also title or header and scroll graphics.
- From 0.9.5 the images are dropped.

My own LotGD Resurrection Enhanced is a related project; its art is not used here.

Sources:

- https://github.com/Dragonsys/lotgd-archive

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the login and village images | none |
| `buildings` | Buildings table and queue; plays the part of the village page | the village's shops, healer, bank and inn (later) |
| `units` | Forces table, War page pickers | the forest's creatures, the masters and the wyrm (later) |
| `terrain` | The map's terrain, if the ruleset gets a map | the forest and the village's surroundings (later) |
| `resources` | Stores, round pools, market goods | gold and gems (later) |

## Style

> Painted storybook fantasy illustration with soft edges and rich greens. Palette: forest green (#2e6b3f), dragon
> green (#4fb06a), parchment (#efe3c2), bark brown (#5a3b24) and ember orange (#e07a2b). Light is dappled sun
> through leaves from the upper left, with a warm ember glow on anything fiery. Original artwork, no text or lettering,
> no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that
> still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a forest and a green wyrm. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A coiled green wyrm with folded wings and a single glinting eye, curled around a small round shield. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide village of timber cottages and a smoking forge at the edge of an old forest, a path leading into tall trees on
the left, and the faint shape of a great green wyrm resting on a far mountain at dusk. A calm dark treetop sky on the
right leaves room for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `buildings`: the village's shops, healer, bank and inn.
- `units`: the forest's creatures, the masters who must be beaten, and the wyrm.
- `terrain`: forest, village, the land of shades, if the engine shows terrain.
- `resources`: gold and gems.
- Clan halls, if the engine gets a slot for them.
