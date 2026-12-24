<?php

namespace Tests\Feature\Admin;

use App\Support\AdminNav;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Боковое меню админки:
 *  - иллюстрация .admin-sidebar__art лежала внизу скроллящегося меню и при 18 пунктах
 *    с группами уехала ниже сгиба (top 1113 при окне 900) — её не видно; она должна
 *    быть закреплена внизу сайдбара, а прокручиваться должен только список разделов;
 *  - после группировки («Контент» / «Сообщество» / «Система») горизонтальная линия
 *    перед «Жалобами» лишняя;
 *  - надпись «Панель управления» над меню дублирует шапку и на десктопе всё равно скрыта.
 */
class AdminSidebarCleanupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_sidebar_art_is_pinned_outside_the_scrolling_nav(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();

        $xpath = $this->xpath($html);
        $art = $xpath->query('//aside[contains(@class,"admin-sidebar")]/div[contains(@class,"admin-sidebar__art")]');
        $this->assertSame(1, $art->length, 'Иллюстрация должна быть прямым потомком .admin-sidebar (вне скроллящегося nav)');
        $this->assertSame(1, $xpath->query('.//img[@src and contains(@src,"images/admin/sidebar-art.png")]', $art->item(0))->length);
        $this->assertSame(
            0,
            $xpath->query('//nav[contains(@class,"admin-sidebar__nav")]//div[contains(@class,"admin-sidebar__art")]')->length,
            'Иллюстрация не должна лежать внутри прокручиваемого списка разделов'
        );
    }

    public function test_sidebar_has_no_panel_heading_and_no_divider(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();
        $xpath = $this->xpath($html);

        $nav = $xpath->query('//nav[contains(@class,"admin-sidebar__nav")]');
        $this->assertSame(1, $nav->length);
        $this->assertSame(0, $xpath->query('.//div[contains(@class,"admin-nav-heading")]', $nav->item(0))->length, 'Надпись «Панель управления» над меню не нужна — она дублирует шапку');
        $this->assertSame(0, $xpath->query('.//*[contains(@class,"admin-nav__divider")]')->length, 'Линия-разделитель при наличии групп меню лишняя');
    }

    public function test_nav_items_do_not_ask_for_a_divider(): void
    {
        $this->actingAs($this->admin);

        foreach (AdminNav::items() as $item) {
            $this->assertArrayNotHasKey('divider_before', $item, 'Пункт «' . $item['label'] . '» всё ещё просит разделитель');
        }
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }
}
