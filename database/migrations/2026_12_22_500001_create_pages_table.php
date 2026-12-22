<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 191)->unique();
            $table->longText('body')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        $now = now();

        $seeds = [
            'about' => [
                'title' => 'О сайте',
                'meta_title' => 'О сайте',
                'meta_description' => 'Что такое DriveIt и для кого этот сайт',
                'body' => '<p>Добро пожаловать на driveit.site — развивающийся ресурс, посвящённый автомобильной и мото тематике.</p>'
                    . '<p>Он будет полезен не только новичкам, но и опытным автолюбителям.</p>'
                    . '<p>Вы найдёте интересные советы по уходу и ремонту ТС, правовую и просто полезную информацию.</p>'
                    . '<p>Зарегистрировавшись на сайте, вы получите возможность находить себе единомышленников, добавлять их в друзья и переписываться с ними при помощи сообщений. Также вы можете создавать фотоальбомы и добавлять в них фотографии.</p>'
                    . '<p>Проект находится на стадии разработки и возможны ошибки в работе, так что просим извинения за возможные неудобства. Но мы постоянно анализируем недочёты в функционировании ресурса и исправляем их в короткие сроки.</p>',
            ],
            'rules' => [
                'title' => 'Правила ресурса',
                'meta_title' => 'Правила ресурса',
                'meta_description' => 'Правила общения и публикации на DriveIt',
                'body' => '<ul>'
                    . '<li>Запрещено в любой форме рекламировать другие ресурсы сети.</li>'
                    . '<li>Комментарии к статьям должны быть содержательными и относиться к теме статьи.</li>'
                    . '<li>При общении в комментариях необходимо соблюдать правила русского языка.</li>'
                    . '<li>Нельзя ни в какой мере оскорблять других пользователей ресурса.</li>'
                    . '<li>Запрещены любые рассуждения о политике.</li>'
                    . '<li>Все комментарии модерируются. Если комментарий не будет соответствовать принятым правилам, то он будет удален администрацией.</li>'
                    . '</ul>',
            ],
        ];

        foreach ($seeds as $slug => $seed) {
            if (!DB::table('pages')->where('slug', $slug)->exists()) {
                DB::table('pages')->insert([
                    'slug' => $slug,
                    'title' => $seed['title'],
                    'body' => $seed['body'],
                    'meta_title' => $seed['meta_title'],
                    'meta_description' => $seed['meta_description'],
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
