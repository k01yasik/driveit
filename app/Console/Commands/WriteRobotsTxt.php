<?php

namespace App\Console\Commands;

use App\Services\SettingsService;
use Illuminate\Console\Command;

class WriteRobotsTxt extends Command
{
    protected $signature = 'seo:write-robots';

    protected $description = 'Записать сохранённый в настройках robots.txt в public/robots.txt (после деплоя)';

    public function handle(SettingsService $settings): int
    {
        $content = (string) $settings->get('seo.robots_txt', "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /user/\n");
        if (trim($content) === '') {
            $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /user/\n";
        }

        $target = public_path('robots.txt');
        if (@file_put_contents($target, $content) === false) {
            $this->error('Не удалось записать ' . $target);

            return self::FAILURE;
        }

        $this->info('robots.txt обновлён из настроек.');

        return self::SUCCESS;
    }
}
