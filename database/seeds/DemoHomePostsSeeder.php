<?php

declare(strict_types=1);

use App\Category;
use App\Car;
use App\Post;
use App\Profile;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Демонстрационное наполнение главной страницы по макету DriveIt.
 *
 * Идемпотентен: повторный запуск обновляет те же записи, а не создаёт дубли.
 * Запуск: php artisan db:seed --class=DemoHomePostsSeeder
 */
class DemoHomePostsSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            'mikhail_orlov' => ['first_name' => 'Михаил', 'last_name' => 'Орлов'],
            'alina_vetrova' => ['first_name' => 'Алина', 'last_name' => 'Ветрова'],
        ];

        $authorIds = [];

        foreach ($authors as $username => $name) {
            $user = User::firstOrCreate(
                ['username' => $username],
                [
                    'email' => $username . '@driveit.site',
                    'password' => Hash::make(bin2hex(random_bytes(16))),
                    'email_verified_at' => now(),
                ]
            );

            Profile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'first_name' => $name['first_name'],
                    'last_name' => $name['last_name'],
                    'avatar' => rtrim(config('app.url'), '/') . '/storage/avatars/user.svg',
                    'public' => true,
                ]
            );

            $authorIds[$username] = $user->id;
            $this->command?->info("автор {$name['first_name']} {$name['last_name']} (id {$user->id})");
        }

        // гараж авторов: в макете карточка бортжурнала подписана маркой машины
        $cars = [
            'mikhail_orlov' => ['make' => 'BMW', 'model' => 'E46', 'year' => 2003],
            'alina_vetrova' => ['make' => 'Mazda', 'model' => 'MX-5', 'year' => 2019],
        ];

        $carIds = [];

        foreach ($cars as $username => $spec) {
            $car = Car::firstOrNew([
                'user_id' => $authorIds[$username],
                'make' => $spec['make'],
                'model' => $spec['model'],
            ]);
            $car->year = $car->year ?: $spec['year'];
            $car->save();

            $carIds[$username] = $car->id;
            $this->command?->info("машина {$spec['make']} {$spec['model']} (id {$car->id}) у {$username}");
        }

        $body = static fn (string $lead): string => '<p>' . $lead . '</p>'
            . '<p>Проверил на своей машине и собрал то, что действительно помогает: по шагам, без лишней теории.</p>'
            . '<p>Если у вас был похожий опыт — допишите в комментариях, добавлю в статью.</p>';

        /**
         * Числа (просмотры, лайки, комментарии, время чтения) соответствуют макету:
         *   BMW E46   — 840 просмотров, 32 лайка, 12 комментариев
         *   зима      — 1240 просмотров, 18 лайков, 9 комментариев, 6 минут чтения
         *   Mazda MX-5 — 512 просмотров, 8 лайков, 24 комментария
         */
        $posts = [
            [
                'slug' => 'bmw-e46-chto-proverit-pered-pokupkoy',
                'title' => 'BMW E46: что проверить перед покупкой',
                'caption' => 'Кузов, подвеска и охлаждение. Собрал список мест, которые стоит осмотреть перед покупкой E46.',
                'image_path' => '/images/rd/photo/post-bmw-e46.webp',
                'views' => 840,
                'likes_count' => 32,
                'comments_total' => 12,
                'reading_time' => 7,
                'date_published' => '2026-11-28 12:00:00',
                'author' => 'mikhail_orlov',
                'car' => 'mikhail_orlov',
                'categories' => ['journal', 'auto-repairs'],
            ],
            [
                'slug' => 'kak-podgotovit-avtomobil-k-zime',
                'title' => 'Как подготовить автомобиль к зиме',
                'caption' => 'Что проверить до первых заморозков: шины, аккумулятор, жидкости и свет.',
                'image_path' => '/images/rd/photo/post-winter-tyres.webp',
                'views' => 1240,
                'likes_count' => 18,
                'comments_total' => 9,
                'reading_time' => 6,
                'date_published' => '2026-11-28 09:30:00',
                'author' => 'mikhail_orlov',
                'car' => null,
                'categories' => ['articles', 'car-care'],
            ],
            [
                'slug' => 'mazda-mx-5-progulka-po-amsterdamu',
                'title' => 'Mazda MX-5: прогулка по Амстердаму',
                'caption' => 'Неспешная поездка по городу на родстере. Делюсь маршрутом и местами, где удобно остановиться.',
                'image_path' => '/images/rd/photo/post-mazda-mx5.webp',
                'views' => 512,
                'likes_count' => 8,
                'comments_total' => 24,
                'reading_time' => 4,
                'date_published' => '2026-11-26 18:10:00',
                'author' => 'alina_vetrova',
                'car' => 'alina_vetrova',
                'categories' => ['routes'],
            ],
        ];

        foreach ($posts as $data) {
            $post = Post::firstOrNew(['slug' => $data['slug']]);

            $post->title = $data['title'];
            $post->name = $data['title'];
            $post->description = $data['caption'];
            $post->caption = $data['caption'];
            $post->body = $post->body ?: $body($data['caption']);
            $post->image_path = $data['image_path'];
            $post->views = $data['views'];
            $post->likes_count = $data['likes_count'];
            $post->comments_total = $data['comments_total'];
            $post->reading_time = $data['reading_time'];
            $post->is_published = true;
            $post->user_id = $authorIds[$data['author']];
            $post->car_id = ($data['car'] ?? null) !== null ? $carIds[$data['car']] : null;
            $post->date_published = $data['date_published'];
            $post->save();

            $ids = Category::whereIn('name', $data['categories'])->pluck('id')->all();
            $post->categories()->sync($ids);

            $this->command?->info("запись «{$data['title']}» (id {$post->id}), категории: " . implode(', ', $data['categories']));
        }
    }
}
