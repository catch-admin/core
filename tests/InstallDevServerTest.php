<?php

declare(strict_types=1);

use Catch\Commands\InstallCommand;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class InstallDevServerTest extends TestCase
{
    public function test_dev_script_keeps_default_and_quotes_custom_server_commands_once(): void
    {
        $dir = sys_get_temp_dir().'/catch-dev-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $file = $dir.'/composer.json';
        $original = '{"scripts":{"dev":["existing command"],"test":"phpunit"}}';
        file_put_contents($file, $original);

        $previous = Facade::getFacadeApplication();
        $app = new Application($dir);
        $app->instance('files', new Filesystem());
        Facade::setFacadeApplication($app);
        try {
            $installer = new class extends InstallCommand {
                public function configureDevServer(string $url): void
                {
                    $this->appUrl = $url;
                    $this->parseDevServer();
                }
            };

            $installer->configureDevServer('http://127.0.0.1:8000');
            self::assertSame($original, file_get_contents($file));

            $installer->configureDevServer('http://localhost:38447');
            $scripts = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['scripts'];
            self::assertSame('phpunit', $scripts['test']);
            self::assertSame('Composer\\Config::disableProcessTimeout', $scripts['dev'][0]);
            self::assertSame(
                'npx concurrently -c "#93c5fd,#c4b5fd" "cd web && yarn dev" "php artisan serve --host=localhost --port=38447" --names=\'vite,server\'',
                $scripts['dev'][1]
            );
        } finally {
            Facade::clearResolvedInstance('files');
            Facade::setFacadeApplication($previous);
            Application::setInstance($previous);
            unlink($file);
            rmdir($dir);
        }
    }
}
