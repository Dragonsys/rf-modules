# Deckrunner: images

What pictures the original had, which RealmForge slots Deckrunner is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in the
engine), so only the logo and the banner have prompts. The rest are listed under "Later".

## The original's pictures

**NetRunner**: nothing is verified. It lives on as a web port written in Perl, and what the original screens showed is
unknown. Treat it as having no known pictures.

Sources:

- None with detail on its screens.

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page | none |
| `units` | Forces table, War page pickers, market goods | the programs a runner carries (later) |
| `ops` | War page's books, reports and outcomes | the guarding ICE, viruses and mines (later) |
| `resources` | Stores, round pools, market goods | money and the like (later) |

## Style

> Sleek digital illustration with glowing lines on dark glass, crisp and geometric. Palette: near-black blue
> (#0b0f1a), neon cyan (#29e0e6), magenta (#e0369a), lime (#9be15d) and steel grey (#5a6a80). Light comes from the
> glow of the subject itself, with a soft bloom. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a cyberpunk grid. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A glowing cyan hexagon with a small open padlock at its centre, and a thin magenta line running through it. One bold
emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide night-city skyline of towers seen through a grid of glowing nodes and connecting lines, with a few bright nodes
ringed by red guard marks and a thin path of cyan light running between them. A calm dark area on the right leaves room
for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `units`: the programs a runner carries, one icon each.
- `ops`: the ICE that guards a node, viruses and mines.
- `resources`: money and the runner's stats, if they are shown as goods.
- Systems and nodes, if the engine gets a slot for them.
