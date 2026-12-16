# Cafeteria Chaos: images

What pictures the original had, which RealmForge slots Cafeteria Chaos is likely to use, and prompts to generate its
own pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in the
engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**Food Fight** had a few full-screen ANSI pictures.

- Version 2.2 added full-screen pictures, but only one was finished: a picture shown when a player is caught stealing.
  It appeared only with ANSI on; otherwise the older text screen showed.
- Sysops could replace display files, in colour with a monochrome fallback.
- A title screen exists in a WWIV version (screenshot).
- No RIP graphics found.

Sources:

- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/ffight33.zip/FOODFITE.DOC
- https://breakintochat.com/wiki/Food_Fight

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the original's title screen | none |
| `ops` | War page's books, reports and outcomes; the caught-stealing picture would be the outcome of a steal | spies, stealing (later) |
| `resources` | Stores, round pools, market goods | lunch money, score (later) |
| `units` | Forces table, War page pickers, market goods | the foods and the protective gear, if the engine shows them here (later) |

## Style

> Bright, bouncy cartoon illustration with thick soft outlines and glossy highlights, school-lunch silly. Palette: tray
> mint (#8fd3c0), ketchup red (#d6382e), mustard yellow (#f0c43c), cream (#fbf3dc) and tile blue (#3f78a8). Light is
> even and sunny, as from tall cafeteria windows. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a school cafeteria. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A lunch tray seen from the front with a splat of red sauce flying off it and a single flung cherry tomato above. One
bold emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide school cafeteria in the middle of a food fight: long tables, a serving counter on the left, bread rolls, noodles
and fruit flying through the air, blurred students ducking behind trays. Clean cartoon light, a calm tiled wall on the
right leaves room for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- The foods you throw (one icon each, matching damage, cost and hit chance).
- The protective gear (trays, lids, helmets and the like).
- The lottery, the loan shark and the spies.
- Lunch money.
- The caught-stealing outcome, if the engine can show a picture on that report.
