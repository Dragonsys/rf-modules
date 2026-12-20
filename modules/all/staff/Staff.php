<?php

declare(strict_types=1);

namespace RealmForge\Modules\Staff;

use RealmForge\Core\AdminAuth;
use RealmForge\Core\Database;
use RealmForge\Core\Messages;
use RealmForge\Core\Module;
use RealmForge\Core\ModuleRoutes;
use RealmForge\Core\Web;

require_once __DIR__ . '/Rules.php';

/**
 * The staff list. The public page, /m/staff, lists each staff member with a role and a way to reach them. The admin keeps
 * the list on /m/staff/admin: add, change, remove and reorder. The module API has no admin sign-in check, so every admin
 * page and form checks it here (AdminAuth, the same check the admin panel makes), and every form checks its CSRF token.
 * The list works the same in every game family: it reads nothing from the game but the account names it is given.
 */
final class Staff extends Module
{
    /** The admin page's title, which is also its label in the admin menu (the menu marks the page it is on). */
    private const ADMIN_TITLE = 'Staff';

    // ------------------------------------------------------------------ menus

    /**
     * Filter for nav.links: the page, in the top bar, while the list has someone on it and the link setting is Top bar.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function menuLink(array $links, array $context = []): array
    {
        return $this->linkIn('header', $links);
    }

    /**
     * Filter for footer.links: the page, in the footer, while the list has someone on it and the link setting is Footer.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function footerLink(array $links, array $context = []): array
    {
        return $this->linkIn('footer', $links);
    }

    /**
     * Adds the page's link when the link setting names this place (header, footer; none names neither) and the list
     * has someone on it.
     * @param list<array{0:string,1:string}> $links
     * @return list<array{0:string,1:string}>
     */
    private function linkIn(string $place, array $links): array
    {
        if ($this->module->setting('link') === $place && $this->count() > 0) {
            $links[] = [$this->module->path(), (string)$this->module->setting('title')];
        }
        return $links;
    }

    /**
     * Filter for admin.menu: the admin page. The admin menu is shown to the signed-in admin only.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function adminLink(array $links, array $context = []): array
    {
        $links[] = [$this->module->path('admin'), self::ADMIN_TITLE];
        return $links;
    }

    // ------------------------------------------------------------------ the list

    /** How many people are on the list. */
    public function count(): int
    {
        return (int)$this->module->db->fetchValue('SELECT COUNT(*) FROM ' . $this->module->table('members'));
    }

    /**
     * The list in the admin's order.
     * @return list<array{member_id:int,name:string,role:string,contact_kind:string,contact:string,sort_order:int}>
     */
    public function members(): array
    {
        return array_map(static fn(array $r): array => [
            'member_id' => (int)$r['member_id'], 'name' => (string)$r['name'], 'role' => (string)$r['role'],
            'contact_kind' => (string)$r['contact_kind'], 'contact' => (string)$r['contact'], 'sort_order' => (int)$r['sort_order'],
        ], $this->module->db->fetchAll('SELECT member_id, name, role, contact_kind, contact, sort_order FROM '
            . $this->module->table('members') . ' ORDER BY sort_order, member_id'));
    }

    /** One person on the list, or null. @return array{member_id:int,name:string,role:string,contact_kind:string,contact:string,sort_order:int}|null */
    public function member(int $id): ?array
    {
        foreach ($this->members() as $m) {
            if ($m['member_id'] === $id) {
                return $m;
            }
        }
        return null;
    }

    /**
     * Put a person at the end of the list.
     * @param array<string,mixed> $input name, role, kind and contact (Rules::member())
     * @return array{0:?int,1:list<string>} the new id, or null with what is wrong
     */
    public function add(array $input): array
    {
        [$member, $errors] = $this->check($input);
        if ($member === null) {
            return [null, $errors];
        }
        if ($this->count() >= Rules::MAX_MEMBERS) {
            return [null, ['The list is full: it holds at most ' . Rules::MAX_MEMBERS . ' people.']];
        }
        $db = $this->module->db;
        $table = $this->module->table('members');
        $db->execute("INSERT INTO $table (name, role, contact_kind, contact, sort_order)
            SELECT :n, :r, :k, :c, COALESCE(MAX(sort_order), 0) + 1 FROM $table",
            ['n' => $member['name'], 'r' => $member['role'], 'k' => $member['kind'], 'c' => $member['contact']]);
        return [$db->lastInsertId(), []];
    }

    /**
     * Change a person; their place on the list stays.
     * @param array<string,mixed> $input
     * @return list<string> what is wrong (empty when it was saved)
     */
    public function update(int $id, array $input): array
    {
        if ($this->member($id) === null) {
            return ['There is no such person on the list.'];
        }
        [$member, $errors] = $this->check($input);
        if ($member === null) {
            return $errors;
        }
        $this->module->db->execute('UPDATE ' . $this->module->table('members')
            . ' SET name = :n, role = :r, contact_kind = :k, contact = :c WHERE member_id = :id',
            ['n' => $member['name'], 'r' => $member['role'], 'k' => $member['kind'], 'c' => $member['contact'], 'id' => $id]);
        return [];
    }

    /** Take a person off the list. False when they were not on it. */
    public function remove(int $id): bool
    {
        return $this->module->db->execute('DELETE FROM ' . $this->module->table('members') . ' WHERE member_id = :id', ['id' => $id]) > 0;
    }

    /**
     * Move a person one place up or down. The places are renumbered 1, 2, 3 ... so they stay apart. False when they are not
     * on the list or are already first (up) or last (down).
     */
    public function move(int $id, string $direction): bool
    {
        if ($direction !== 'up' && $direction !== 'down') {
            return false;
        }
        $table = $this->module->table('members');
        return (bool)$this->module->db->transaction(function (Database $db) use ($id, $direction, $table): bool {
            $ids = array_map('intval', array_column($db->fetchAll("SELECT member_id FROM $table ORDER BY sort_order, member_id FOR UPDATE"), 'member_id'));
            $at = array_search($id, $ids, true);
            $to = $at === false ? false : ($direction === 'up' ? $at - 1 : $at + 1);
            if ($to === false || $to < 0 || $to >= count($ids)) {
                return false;
            }
            [$ids[$at], $ids[$to]] = [$ids[$to], $ids[$at]];
            foreach ($ids as $place => $memberId) {
                $db->execute("UPDATE $table SET sort_order = :s WHERE member_id = :id", ['s' => $place + 1, 'id' => $memberId]);
            }
            return true;
        });
    }

    /**
     * What the admin typed, checked: the rules of Rules::member(), and that a player contact is an account of this game
     * (written the way the account is, so a page shows the name the player signed up with).
     * @param array<string,mixed> $input
     * @return array{0:?array{name:string,role:string,kind:string,contact:string},1:list<string>}
     */
    private function check(array $input): array
    {
        [$member, $errors] = Rules::member($input);
        if ($member !== null && $member['kind'] === Rules::PLAYER) {
            $account = $this->module->db->fetchValue('SELECT username FROM users WHERE username = :u', ['u' => $member['contact']]);
            if ($account === null) {
                return [null, ['No player has the account name "' . $member['contact'] . '".']];
            }
            $member['contact'] = (string)$account;
        }
        return [$member, $errors];
    }

    // ------------------------------------------------------------------ pages

    public function routes(ModuleRoutes $routes, Web $web): void
    {
        $routes->get('', fn(): string => $this->page($web));
        $routes->get('admin', fn(): string => $this->adminPage($web));
        $routes->post('admin', fn(): string => $this->adminAdd($web));
        $routes->get('admin/{id}', fn(string $id): string => $this->adminEdit($web, $id));
        $routes->post('admin/{id}', fn(string $id): string => $this->adminSave($web, $id));
        $routes->post('admin/{id}/delete', fn(string $id): string => $this->adminDelete($web, $id));
        $routes->post('admin/{id}/move', fn(string $id): string => $this->adminMove($web, $id));
    }

    /** /m/staff: the list, for everyone. */
    private function page(Web $web): string
    {
        // Only a signed-in player has a messages page to open; a visitor just sees the account to write to.
        $canMessage = $web->players->id() !== null && $this->canMessage();
        $rows = array_map(static fn(array $m): array => $m + ['href' => Rules::href($m['contact_kind'], $m['contact'])], $this->members());
        return $web->view->render('staff', [
            'title' => (string)$this->module->setting('title'),
            'intro' => (string)$this->module->setting('intro'),
            'members' => $rows,
            'canMessage' => $canMessage,
            // the game's messages page at the ruleset's own path for it (RealmForge 0.6's gameUrl; 0.5 keeps /messages)
            'messagesUrl' => method_exists($this->module, 'gameUrl') ? $this->module->gameUrl('/messages') : '/messages',
        ]);
    }

    /** True when the game lets players write to each other (the empire family's messages), so the page can point to them. */
    private function canMessage(): bool
    {
        $game = $this->module->game;
        return property_exists($game, 'messages') && $game->messages instanceof Messages && $game->messages->playersAllowed();
    }

    /**
     * The admin sign-in check: the same one the admin panel makes (the admin's session, with its lifetime). Null when the
     * admin is signed in. Anyone else goes to the admin sign-in page and sees nothing of the list's admin side. For a
     * POST it also checks the form's CSRF token, and a failing form goes back to the list with a message.
     */
    private function guard(Web $web, bool $post = false): ?string
    {
        if (!(new AdminAuth($web->session, $web->config))->isAuthenticated()) {
            return $this->redirect('/admin/login');
        }
        if ($post && !$web->csrf->validRequest()) {
            $web->session->flash('The form expired. Please try again.', 'error');
            return $this->redirect($this->module->path('admin'));
        }
        return null;
    }

    private function redirect(string $to): string
    {
        header('Location: ' . $to, true, 303);
        return '';
    }

    /**
     * The admin page: the list with its buttons, and the form to add a person.
     * @param array<string,mixed> $form what to show in the add form (what was typed when it was refused)
     * @param list<string> $errors
     */
    private function adminView(Web $web, array $form = [], array $errors = []): string
    {
        $flash = $web->session->takeFlash();
        return $web->view->render('admin/staff', [
            'title' => self::ADMIN_TITLE,
            'nav' => $web->view->render('admin/nav', ['title' => self::ADMIN_TITLE, 'flash' => $flash], null),
            'csrf' => $web->csrf,
            'members' => $this->members(),
            'form' => $form + ['name' => '', 'role' => '', 'kind' => Rules::PLAYER, 'contact' => ''],
            'errors' => $errors,
            'roles' => Rules::SUGGESTED_ROLES,
            'max' => Rules::MAX_MEMBERS,
            'path' => $this->module->path('admin'),
            'publicPath' => $this->module->path(),
        ]);
    }

    private function adminPage(Web $web): string
    {
        return $this->guard($web) ?? $this->adminView($web);
    }

    private function adminAdd(Web $web): string
    {
        if (($guard = $this->guard($web, true)) !== null) {
            return $guard;
        }
        $input = $this->input();
        [$id, $errors] = $this->add($input);
        if ($id === null) {
            http_response_code(422);
            return $this->adminView($web, $input, $errors);
        }
        $web->session->flash('Added ' . Rules::clean($input['name'] ?? '') . ' to the list.');
        return $this->redirect($this->module->path('admin'));
    }

    private function adminEdit(Web $web, string $id): string
    {
        return $this->guard($web) ?? $this->editView($web, $this->personOr404($id), null, []);
    }

    private function adminSave(Web $web, string $id): string
    {
        if (($guard = $this->guard($web, true)) !== null) {
            return $guard;
        }
        $person = $this->personOr404($id);
        if ($person === null) {
            return $this->notFound($web);
        }
        $input = $this->input();
        $errors = $this->update($person['member_id'], $input);
        if ($errors !== []) {
            http_response_code(422);
            return $this->editView($web, $person, $input, $errors);
        }
        $web->session->flash('Saved ' . Rules::clean($input['name'] ?? '') . '.');
        return $this->redirect($this->module->path('admin'));
    }

    private function adminDelete(Web $web, string $id): string
    {
        if (($guard = $this->guard($web, true)) !== null) {
            return $guard;
        }
        $person = $this->personOr404($id);
        if ($person === null || !$this->remove($person['member_id'])) {
            $web->session->flash('That person is not on the list.', 'error');
        } else {
            $web->session->flash('Removed ' . $person['name'] . ' from the list.');
        }
        return $this->redirect($this->module->path('admin'));
    }

    private function adminMove(Web $web, string $id): string
    {
        if (($guard = $this->guard($web, true)) !== null) {
            return $guard;
        }
        $person = $this->personOr404($id);
        if ($person === null || !$this->move($person['member_id'], (string)($_POST['direction'] ?? ''))) {
            $web->session->flash('That person cannot move that way.', 'error');
        }
        return $this->redirect($this->module->path('admin'));
    }

    /**
     * The edit page. $typed is what was sent when it was refused (null on the first visit).
     * @param array{member_id:int,name:string,role:string,contact_kind:string,contact:string,sort_order:int}|null $person
     * @param array<string,mixed>|null $typed @param list<string> $errors
     */
    private function editView(Web $web, ?array $person, ?array $typed, array $errors): string
    {
        if ($person === null) {
            return $this->notFound($web);
        }
        $flash = $web->session->takeFlash();
        return $web->view->render('admin/staff_edit', [
            'title' => 'Edit ' . self::ADMIN_TITLE,
            'nav' => $web->view->render('admin/nav', ['title' => self::ADMIN_TITLE, 'flash' => $flash], null),
            'csrf' => $web->csrf,
            'person' => $person,
            'form' => $typed ?? ['name' => $person['name'], 'role' => $person['role'], 'kind' => $person['contact_kind'],
                'contact' => $person['contact']],
            'errors' => $errors,
            'roles' => Rules::SUGGESTED_ROLES,
            'path' => $this->module->path('admin'),
        ]);
    }

    /** @return array{member_id:int,name:string,role:string,contact_kind:string,contact:string,sort_order:int}|null */
    private function personOr404(string $id): ?array
    {
        return ctype_digit($id) && strlen($id) < 10 ? $this->member((int)$id) : null;
    }

    private function notFound(Web $web): string
    {
        http_response_code(404);
        return $web->view->render('error', ['title' => 'Not found', 'message' => 'That person is not on the staff list.']);
    }

    /** What the admin's form sent: the four fields, as text. @return array<string,string> */
    private function input(): array
    {
        $input = [];
        foreach (['name', 'role', 'kind', 'contact'] as $field) {
            $input[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        return $input;
    }
}
