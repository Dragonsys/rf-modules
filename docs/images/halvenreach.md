# Houses of Halvenreach: images

What pictures the original had, which RealmForge slots Houses of Halvenreach is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in
the engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**Falcon's Honor** was a DOS text-mode door game.

- A title screen.
- One gameplay screenshot, which I did not identify by screen.
- Nothing else is verified; no RIP or web version found.

Sources:

- https://breakintochat.com/wiki/Falcon%27s_Honor

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screen | none |
| `buildings` | Buildings table and queue | the town's places (later) |
| `races` | Founding form and the overview | the character classes, if the engine lets classes use this slot (later) |
| `units` | Forces table, War page pickers | the encounters outside the walls (later) |

## Style

> Painted heraldic illustration with flat bold colour areas and fine linework, like a manuscript made lively.
> Palette: deep blue (#23406b), gold (#d6a93a), house red (#a3282f), forest green (#3b6b46) and stone cream (#eadfc4).
> Light is clear morning sun from the upper left. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit noble houses. Sizes: generate icons square (1024 x 1024)
and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800. The engine's
limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A heraldic shield split in two colours with a spread-winged falcon in flight above a simple tower. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide hill town with a stone wall, a castle and rows of house banners in blue, red and green, a road winding out
through the gate to open country and woods. Sun on the left, a calm pale sky on the right leaves room for the page's
text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `buildings`: the town's places to visit.
- `races`: the character classes, if the ruleset has a slot for them.
- `units`: the encounters in the wilds beyond the walls.
- The great houses' crests (one emblem each) and the quests they hand out, if the engine gets a slot for them.
