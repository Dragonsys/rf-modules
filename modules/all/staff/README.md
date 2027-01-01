# Staff list

*A public page that lists a game's staff, each with a role and a way to reach them, kept by the admin. It works in
every game and every game family.*

| | |
|---|---|
| Name | `staff` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Module API | 2 |
| Category | Community (the group it sits in on the admin's Modules page) |
| Engine | RealmForge 0.6 or later |
| Families | all (`*`) |
| Rulesets | all (`*`) |
| License | CC BY-NC-SA 4.0 or later |

## What it does

The page, `/m/staff/`, lists each staff member with their name, their role and how to reach them. The roles are the
admin's own words. The form suggests Administrator, Moderator and Support, but any other role, such as Beta tester, is
just as good. A person is reached one of two ways:

- **An in-game message** to a player's account. The page names the account. In a game where players can write to each
  other (the empire family's Messages page), it also points to that page.
- **An address the admin chooses**: an email address, which the page links with `mailto:`, or a web link that starts
  with `http://` or `https://`, such as a Discord invite or a support page. Anything else is refused when the admin
  types it, so a page never holds a `javascript:` or `data:` link.

The list holds only what the admin typed: no player's email address, sign-in or other account data is shown. A player
contact is checked against the game's accounts when it is added (the name must exist), and is then kept as the admin
typed it, in the account's own spelling. The list holds at most 100 people. It belongs to the server, not to a round, so
it stays from round to round.

The module adds a link to the page while the list has someone on it, where the **link** setting says: in the footer (the
default), in the top bar, or nowhere. The admin menu always has a **Staff** link to the admin page.

## The admin page

`/m/staff/admin`, linked from the admin panel's menu, lists everyone with buttons to move them up or down, edit and
remove them, and has a form to add a person. The module API has no admin sign-in check of its own, so the module makes
the admin panel's own check (the admin's session, with its lifetime) on every admin page and every admin form: anyone
not signed in as the admin is sent to the admin sign-in and sees nothing. Every form carries the engine's form token
and the module refuses one without it, and a form sent twice runs once, as the engine's own forms do.

## Settings

On the admin panel's **Modules** page:

| Setting | Default | What it is |
|---------|---------|------------|
| `title` | Staff | The page's heading and its link |
| `intro` | (none) | A line of text above the list, for example when staff usually answer |
| `link` | Footer | Where the link to the page goes: **Top bar**, **Footer** or **No link** (shown only while the list has someone on it). The admin can also hide or move it on the **Navigation** page, under `module:staff` |

The module's own wording (the page's table headings, the admin page and its messages) is plain English in its views;
the module has no language files.

## State

This is version 0.2.1, released on 2027-01-01 and tagged `staff-v0.2.1`. It changes only the `engine` range, to
`^0.6 || ^0.7 || ^0.8 || ^0.9`: version 0.2.0 had dropped RealmForge 0.6, and this one takes it again and adds 0.9. It is
tested on RealmForge 0.6, 0.7 and 0.8, and on 0.9 from RealmForge's dev branch. Its checks are in
`tests/all/staff.php`: its rules, its manifest in each game family through the engine's own checker, its migration, and
the module in a game on a test database, with the admin sign-in and form token checks on every admin page.

## Installing

1. It needs RealmForge 0.6 or later.
2. Copy this folder to `modules/staff/` on your server (without the `all` folder it sits in here).
3. On RealmForge 0.6, if its tested-version check is on, add the entry from the release's notes to
   `config/modules.php` first; RealmForge 0.7 and later need no entry.
4. On the admin panel's **Modules** page, **Install** it, then **Switch on**. Then open **Staff** in the admin menu to
   build the list.

From RealmForge 0.7 the module's own `module.json` decides whether it fits: the module is offered when its engine range
(`^0.6 || ^0.7 || ^0.8 || ^0.9`) takes your RealmForge and its game families and rulesets match your game, with no
list of tested versions to keep. RealmForge 0.6 reads no engine range and keeps that list (step 3).

To upgrade, replace the folder with the new version's files and choose **Upgrade** on the Modules page. Removing the
module offers to keep its table (`mod_staff_members`), so installing it again finds the list.

## Files

| File | What it holds |
|------|---------------|
| `module.json` | The manifest: name, title, version, category, API, class, families, rulesets, hooks and settings |
| `Staff.php` | The module's class: the list (add, change, remove, reorder), the top bar, footer and admin menu links, and the public and admin pages with their sign-in and form token checks |
| `Rules.php` | What the list accepts, with no database: a member's name and role, the two kinds of contact, and where an address links to |
| `migrations/0001_staff.sql` | Its table, `mod_staff_members` |
| `views/staff.php` | The public page's template |
| `views/admin/staff.php` | The admin page's template: the list and the add form |
| `views/admin/staff_edit.php` | The page that changes one person |
| `views/admin/staff_form.php` | The form fields the add and change pages share |
| `assets/` | The banner across the top of the page, generated by Dragonsys (the prompt is in `docs/images/modules.md`) |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. The author is Dragonsys. All names and text
are new.
