<?php

namespace Tests\Feature\Admin;

use App\NavigationItem;
use App\SocialLink;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage12SiteContentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage12.admin',
            'email' => 'stage12@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_only_admin_can_manage_site_content(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($member)->get(route('admin.content'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.content'))->assertOk();
    }

    public function test_banner_contacts_footer_are_saved_and_shown_on_site(): void
    {
        $this->actingAs($this->admin)->post(route('admin.content.settings'), [
            'banner_enabled' => '1',
            'banner_title' => 'Новый баннер DriveIt',
            'banner_subtitle' => 'Подзаголовок баннера',
            'banner_button_text' => 'Читать',
            'banner_button_url' => '/posts',
            'banner_image' => 'images/rd/photo/hero-mountains.webp',
            'contact_email' => 'hello@driveit.site',
            'contact_phone' => '+7 900 000-00-00',
            'contact_address' => 'Москва',
            'footer_tagline' => 'Новый слоган подвала',
            'footer_copyright' => '© DriveIt 2026',
            'footer_note' => 'Текст подвала',
        ])->assertRedirect(route('admin.content'));

        $this->get(route('page.home'))
            ->assertOk()
            ->assertSee('Новый баннер DriveIt')
            ->assertSee('Подзаголовок баннера')
            ->assertSee('Читать')
            ->assertSee('Новый слоган подвала')
            ->assertSee('© DriveIt 2026')
            ->assertSee('Текст подвала')
            ->assertSee('mailto:hello@driveit.site', false);
    }

    public function test_navigation_and_social_links_crud_and_public_render(): void
    {
        $this->actingAs($this->admin)->post(route('admin.content.navigation.store'), [
            'label' => 'Форум',
            'url' => '/forum',
            'icon' => 'posts',
            'sort_order' => 9,
            'is_visible' => '1',
        ])->assertRedirect(route('admin.content'));
        $item = NavigationItem::query()->where('label', 'Форум')->firstOrFail();

        $this->get(route('page.home'))->assertOk()->assertSee('Форум')->assertSee('/forum', false);

        $this->actingAs($this->admin)->put(route('admin.content.navigation.update', $item), [
            'label' => 'Форум DriveIt',
            'url' => '/forum',
            'icon' => 'posts',
            'sort_order' => 9,
            'is_visible' => '1',
        ])->assertRedirect();
        $this->assertSame('Форум DriveIt', $item->fresh()->label);

        $this->actingAs($this->admin)->post(route('admin.content.social.store'), [
            'name' => 'Telegram канал',
            'url' => 'https://t.me/custom_channel',
            'icon' => 'telegram',
            'sort_order' => 5,
            'is_visible' => '1',
        ])->assertRedirect(route('admin.content'));
        $social = SocialLink::query()->where('name', 'Telegram канал')->firstOrFail();
        $this->get(route('page.home'))->assertOk()->assertSee('https://t.me/custom_channel', false);

        $this->actingAs($this->admin)->delete(route('admin.content.social.destroy', $social))->assertRedirect();
        $this->assertDatabaseMissing('social_links', ['id' => $social->id]);

        $this->actingAs($this->admin)->delete(route('admin.content.navigation.destroy', $item))->assertRedirect();
        $this->assertDatabaseMissing('navigation_items', ['id' => $item->id]);
    }
}
