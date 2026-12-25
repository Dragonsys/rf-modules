# Once A Day Dynasty: images

What pictures the original had, which RealmForge slots Once A Day Dynasty is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds no game numbers yet, and the Orders family is
still being built in the engine), so the prompts use provisional keys taken from its README and the first design on
issue #182.

## The original's pictures

**Diplomacy** is a board game, not a door game, so it had no screens. What it had was a printed map board, small
wooden or plastic pieces for armies and fleets, and a rulebook.

- The board is a political map, coloured by power, with supply centres marked on it.
- Players wrote their orders on paper, so there were no order screens.
- Computer and play-by-email versions came later. They aren't what this game takes its idea from, so I haven't listed
  them.

Source: https://en.wikipedia.org/wiki/Diplomacy_(game)

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The Orders family's own pages (orders and turn reports) are still being built in the engine, so its slots may change.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page | none |
| `units` | Beside a unit on the map and in the order lists | `banner` |
| `terrain` | The map's cells | `plain`, `forest`, `hill`, `marsh`, `mountain` |

## Style

> Painted medieval map art, like an illuminated chart: soft ink outlines, parchment texture, gentle watercolour washes.
> Palette: parchment (#efe3c4), ink brown (#4a3423), crown gold (#c9a23a), banner crimson (#9b2d2d) and forest green
> (#4f6b3a). Light is warm and even, as from a window over a map table. Original artwork, no text or lettering, no
> logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that
> still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a map of rival dynasties. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

An empty golden crown resting on a folded parchment map, with a sealed wax letter leaning against it. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A long war table at dusk with a painted map of provinces spread across it, small banners standing on it in five
colours, and sealed letters waiting in a neat row at one end. Warm candlelight, and a calm stretch of parchment on the
right leaves room for the page's text. 3:1 landscape.

**The unit**

### `unit-banner.webp` — Banner (slot `units`, key `banner`)

A tall swallow-tailed banner on a wooden pole, planted in a little mound of earth, its cloth plain and ready for a
dynasty's colour.

**Terrain**

### `terrain-plain.webp` — Plain (slot `terrain`, key `plain`)

A square tile of open grassland with a winding cart track, seen from above as on a painted map.

### `terrain-forest.webp` — Forest (slot `terrain`, key `forest`)

A square tile of close-set round treetops in deep green, seen from above as on a painted map.

### `terrain-hill.webp` — Hill (slot `terrain`, key `hill`)

A square tile of rolling brown-green hills with soft ink hatching, seen from above as on a painted map.

### `terrain-marsh.webp` — Marsh (slot `terrain`, key `marsh`)

A square tile of reeds and still pools in muted green and grey, seen from above as on a painted map.

### `terrain-mountain.webp` — Mountain (slot `terrain`, key `mountain`)

A square tile of jagged grey peaks with snowy tips, seen from above as on a painted map, plainly impassable.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-orders.webp` — Writing the orders (scene)

A dynasty's steward at a desk by candlelight, writing on a parchment and pressing a wax seal, with a map pinned to the
wall behind.

### `scene-settled.webp` — The day is settled (scene)

Banners in five colours meeting on a field at sunset, one pushed back from a hilltop holdfast while two others advance
together.

### `scene-crown.webp` — The crown is claimed (scene)

A dynasty's lord lifting the golden crown in a hall hung with its banners, rival banners lowered at the edges of the
room.

## Generated

The logo, banner, banner unit and five terrain tiles were generated on 2026-12-25 and sit in the package's `assets/`,
with the favicon made from the logo. The config names the logo, banner and favicon now; the unit and terrain pictures
join it when the game has its unit and its map. The three scenes wait for a page that shows them.

## Later

Nothing is left over.
