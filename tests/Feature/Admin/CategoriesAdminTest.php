<?php

namespace Tests\Feature\Admin;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoriesAdminTest extends TestCase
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
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_only_admin_can_access_categories_section(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->get(route('admin.categories'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.categories'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.categories'))->assertOk();
    }

    public function test_categories_index_renders_hierarchy_with_indent(): void
    {
        $root = Category::factory()->create([
            'name' => 'articles',
            'displayname' => 'Статьи',
            'has_child' => true,
            'parent_id' => null,
            'sort_order' => 1,
        ]);
        $child = Category::factory()->create([
            'name' => 'auto',
            'displayname' => 'Авто',
            'has_child' => false,
            'parent_id' => $root->id,
            'sort_order' => 5,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.categories'));
        $response->assertOk()
            ->assertSee('Статьи')
            ->assertSee('Авто')
            ->assertViewHas('categories', function ($categories) use ($root, $child): bool {
                $rows = collect($categories);
                $parent = $rows->firstWhere('id', $root->id);
                $nested = $rows->firstWhere('id', $child->id);

                return $parent !== null && $nested !== null
                    && $parent['depth'] === 0
                    && $nested['depth'] === 1;
            });
    }

    public function test_admin_can_create_category_with_hierarchy_and_extra_fields(): void
    {
        $parent = Category::factory()->create(['name' => 'articles', 'displayname' => 'Статьи']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'new-category',
            'displayname' => 'Новая категория',
            'description' => 'Описание категории',
            'parent_id' => $parent->id,
            'icon' => 'car',
            'image' => 'images/categories/new.png',
            'sort_order' => 7,
        ])->assertRedirect(route('admin.categories'));

        $category = Category::where('name', 'new-category')->firstOrFail();
        $this->assertSame('Новая категория', $category->displayname);
        $this->assertSame('Описание категории', $category->description);
        $this->assertSame($parent->id, $category->parent_id);
        $this->assertSame('car', $category->icon);
        $this->assertSame('images/categories/new.png', $category->image);
        $this->assertSame(7, $category->sort_order);
        $this->assertTrue($parent->fresh()->has_child);
    }

    public function test_category_validation_rejects_duplicate_name_and_invalid_parent(): void
    {
        $existing = Category::factory()->create(['name' => 'auto', 'displayname' => 'Авто']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'auto',
            'displayname' => 'Дубль',
        ])->assertSessionHasErrors('name');

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'valid-name',
            'displayname' => 'Категория',
            'parent_id' => 99999,
        ])->assertSessionHasErrors('parent_id');

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'bad name!',
            'displayname' => 'Категория',
        ])->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_category_and_cannot_create_cycle(): void
    {
        $root = Category::factory()->create(['name' => 'root-cat', 'displayname' => 'Корень']);
        $child = Category::factory()->create(['name' => 'child-cat', 'displayname' => 'Потомок', 'parent_id' => $root->id]);
        $root->update(['has_child' => true]);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $root), [
            'name' => 'root-cat',
            'displayname' => 'Корень обновлён',
            'description' => 'Новое описание',
            'sort_order' => 3,
        ])->assertRedirect(route('admin.categories'));

        $this->assertSame('Корень обновлён', $root->fresh()->displayname);
        $this->assertSame(3, $root->fresh()->sort_order);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $root), [
            'name' => 'root-cat',
            'displayname' => 'Корень',
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');

        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_admin_can_delete_empty_category_but_not_system_non_empty_or_with_children(): void
    {
        $empty = Category::factory()->create(['name' => 'empty-cat', 'displayname' => 'Пустая']);
        $system = Category::factory()->create(['name' => 'journal', 'displayname' => 'Бортжурналы']);
        $withPost = Category::factory()->create(['name' => 'with-post', 'displayname' => 'С записью']);
        $parent = Category::factory()->create(['name' => 'parent-cat', 'displayname' => 'Родитель']);
        Category::factory()->create(['name' => 'child-cat', 'displayname' => 'Ребёнок', 'parent_id' => $parent->id]);
        $parent->update(['has_child' => true]);

        $post = Post::factory()->create(['is_published' => 1]);
        DB::table('category_post')->insert([
            'category_id' => $withPost->id,
            'post_id' => $post->id,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $system))
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $system->id]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $withPost))
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $withPost->id]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $parent->id]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $empty))
            ->assertRedirect(route('admin.categories'));
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }

    public function test_categories_create_form_is_a_narrow_single_column_card(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.categories'))->assertOk()->getContent();
        $xpath = $this->xpath($html);

        // Форма создания — отдельная карточка .admin-category-form.
        $formCard = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-category-form ")]');
        $this->assertSame(1, $formCard->length, 'Не найдена карточка формы создания категории');
        $form = $xpath->query('.//form[@method="POST"]', $formCard->item(0));
        $this->assertSame(1, $form->length, 'В карточке формы не найдена POST-форма');

        // Все поля — в одну колонку: без .admin-row-2, каждое .admin-field — прямой потомок формы.
        $this->assertSame(
            0,
            $xpath->query('.//div[contains(@class,"admin-row-2")]', $form->item(0))->length,
            'Поля формы должны идти в одну колонку, без двухколоночных рядов'
        );
        $fields = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-field ")]', $form->item(0));
        $this->assertSame(5, $fields->length, 'Ожидаются 5 полей прямыми потомками формы');
        $labels = [];
        foreach ($fields as $field) {
            $labels[] = trim($xpath->query('.//label', $field)->item(0)->textContent);
        }
        $this->assertSame(['Slug (name)', 'Название', 'Родитель', 'Порядок', 'Описание'], $labels);

        // Кнопка отправки — внутри формы.
        $submit = $xpath->query('.//button[@type="submit"]', $form->item(0));
        $this->assertSame(1, $submit->length);
        $this->assertStringContainsString('Добавить категорию', $submit->item(0)->textContent);

        // Таблица категорий — в отдельной карточке после формы.
        $this->assertSame(1, $xpath->query('//table[contains(@class,"admin-content-table")]')->length);
        $this->assertSame(
            0,
            $xpath->query('.//table', $formCard->item(0))->length,
            'Таблица не должна лежать внутри карточки формы'
        );
        $this->assertLessThan(
            strpos($html, '<table'),
            strpos($html, 'admin-category-form'),
            'Карточка формы должна идти до таблицы категорий'
        );

        // Стили карточки: padding 16px, половина ширины, отступ снизу 32px, кнопка с margin-top 16px.
        $sass = (string) file_get_contents(resource_path('assets/sass/_admin-content.scss'));
        $this->assertMatchesRegularExpression('/\.admin-category-form\s*\{[^}]*padding:\s*16px;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/\.admin-category-form\s*\{[^}]*width:\s*50%;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/\.admin-category-form\s*\{[^}]*margin-bottom:\s*32px;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/\.admin-category-form\s*\{.*?\.admin-btn\s*\{[^}]*margin-top:\s*16px;[^}]*\}/s', $sass);
    }

    public function test_public_category_page_still_works_after_admin_edits(): void
    {
        $category = Category::factory()->create([
            'name' => 'editable-cat',
            'displayname' => 'Редактируемая',
            'parent_id' => null,
        ]);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'editable-cat',
            'displayname' => 'Редактируемая обновлённая',
        ])->assertRedirect();

        $this->get(route('category.show', ['category' => 'editable-cat']))
            ->assertOk()
            ->assertSee('Редактируемая обновлённая');
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new \DOMXPath($document);
    }
}
