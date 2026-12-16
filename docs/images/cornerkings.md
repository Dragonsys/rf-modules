# Corner Kings: images

What pictures the original had, which RealmForge slots Corner Kings is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model), so only the logo and the banner have
prompts. The rest are listed under "Later".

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

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the original's title screen | none |
| `units` | Forces table, War page pickers, market goods | the cooks and the rival vendors' helpers (later) |
| `ops` | War page's books, reports and outcomes | bribe the inspector, poach a cook, steal cash, tip off the police, sabotage the stand (later) |
| `resources` | Stores, round pools, market goods | cash, style items (later) |
| `buildings` | Buildings table and queue | the stand and its upgrades (later) |

## Style

> Warm painted illustration with soft shapes and clean outlines, family friendly and a little cheeky. Palette: dusk
> indigo (#2a2540), lantern amber (#f2a93b), chili red (#c8402f), mint steam (#8fd4b4) and cream (#f5ead6). Light from
> a warm string-lamp glow on the left, cool evening blue behind. Original artwork, no text or lettering, no logos or
> watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads
> at 32-64 px.

No palette is set in the README, so I chose this one to fit an evening street-food market. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A round-topped food-cart awning with a crown resting on its peak, above a steaming pot. One bold emblem, flat shapes,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide evening city street with a row of street-food stands under strings of lamps: steaming grills, paper lanterns, a
rolling cart with a striped awning. Cooks and customers as small silhouettes. Warm glow on the left, a quiet dark area
on the right for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `units`: the cooks you hire, one icon each, and the rival vendors' helpers.
- `ops`: the dirty tricks against rivals (bribing an inspector, poaching a cook, stealing cash, a tip-off to the
  police, sabotaging a stand). Keep them cartoonish and family friendly.
- `resources`: cash and the ten style items.
- `buildings`: the stand and its upgrades, up to the famous diner.
- The casino, if it gets an icon.
