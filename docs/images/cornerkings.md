# Corner Kings: images

What pictures the original had, where RealmForge shows Corner Kings' own pictures, and the prompts I use to generate
them.

## The original's pictures

**PimpWars** was a DOS text-mode door game.

- A title screen with art, credited in the v1.51 documentation to a named artist.
- A text-mode main menu (screenshot of v1.52).
- Whether it used ANSI art on other screens is unverified: the sources conflict.
- No RIP graphics found. Nothing found on PimpWars II or the later versions.

Sources:

- https://discmaster.textfiles.com/view/29207/synchro.net.tar/synchro.net/main/BBS/PW_151AL.ZIP/pimpwars.doc
- https://breakintochat.com/wiki/PimpWars

## Where RealmForge shows pictures

Corner Kings has no land, buildings, units, ops or attack types, so it uses only these slots:

| Slot | Shown | Keys |
|------|-------|------|
| `logo` | In the header, before the game's name (plays the title screen's part, with `banner`) | one picture |
| `banner` | At the top of the front page and the Round page (the original's title screen) | one picture |
| `favicon` | The icon in the browser's tab: the logo, scaled to a 256 px PNG | one picture |
| `resources` | In the stores on the Vendor page | `cash`, `permits` |

The style items, the cooks and the actions on the Street work page have no slot in the engine, so they have no
pictures yet (see "Later").

## Style

Put this block in front of every prompt:

> Warm painted illustration for a cheerful street-food strategy game set in one city at dusk, family friendly and a
> little cheeky. Soft shapes, clean outlines and visible brush texture. Palette from the game's Lantern theme: dusk
> indigo (#1d1a2e and #2a2540) for shadows and sky, lantern amber (#f2a93b) as the main accent, chili red (#c8402f)
> for warm details, mint steam (#8fd4b4) for steam and fresh things, and cream (#f5ead6) for light surfaces. Light from
> a warm string-lamp glow on the left, cool evening blue behind. Original artwork. No text or lettering of any kind, no
> logos, no watermarks, no borders or frames. Icons: transparent background, one subject centred with clear margins, a
> bold silhouette that still reads at 32-64 px, simple shapes and few small details.

Sizes: I generate icons square (1024 x 1024) and scale them down to 256 x 256, and the logo square, scaled to 512 (and
to a 256 px PNG for the favicon). The banner is generated wide and cropped to 3:1 at its full width. The engine's limits
are 512 KB and 1024 px a side (2400 for the banner), at most 300 images. This ruleset needs 4 pictures: the banner and
3 square ones, plus the favicon scaled from the logo.

## Prompts

### `logo.webp` — Logo (slot `logo`, and `favicon.png`)

A single round emblem for the king of the street-food corners: a small food-stand awning in chili red and cream
stripes, with a little gold crown resting on its peak and a curl of mint steam rising from a pot below it. Flat,
bold shapes, centred on a transparent background. No lettering.

### `banner.webp` — Banner (slot `banner`)

A wide evening city street corner where Main crosses a side street, lined with street-food stands under strings of
glowing lamps: steaming grills, paper lanterns, a rolling cart with a striped awning, cooks at work and customers as
small figures. Far down the street, a grand old chrome diner glows. Warm glow on the left, a quieter dark area on the
right. Very wide landscape.

### `resource-cash.webp` — Cash (slot `resources`, key `cash`)

A neat stack of banknotes tied with a bit of string, with three bright gold coins in front.

### `resource-permits.webp` — Health permits (slot `resources`, key `permits`)

A small cream certificate card with a big mint-green tick and a round red wax seal, one corner curling.

## Later

These have no slot in the engine yet. If one comes (pictures in a ruleset's own pages for its own keys), they get
prompts here: the ten style items (`apron`, `neckerchief`, `paper_hat`, `cooks_cap`, `checked_trousers`,
`embroidered_apron`, `clogs`, `double_breasted_jacket`, `silk_scarf`, `gold_chefs_coat`), a cook, the twelve actions
on the Street work page, and The Golden Griddle. The casino's six games already have their own pictures, which belong
to the casino module (its prompts are in [modules.md](modules.md)).
