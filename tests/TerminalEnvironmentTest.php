<?php

declare(strict_types=1);

use Catch\Support\Terminal;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\TestCase;

final class TerminalEnvironmentTest extends TestCase
{
    public function test_environment_is_passed_to_process_without_logging(): void
    {
        $app = new Application(dirname(__DIR__));
        Facade::setFacadeApplication($app);
        try {
            $logger = new class {
                public int $calls = 0;

                public function __call($method, $args): void
                {
                    $this->calls++;
                }
            };
            Log::swap($logger);
            Process::fake()->preventStrayProcesses();
            Terminal::command(['example', 'run'])
                ->setProcessEnv(['FIRST' => 'a'])
                ->setProcessEnv(['TEST_SECRET' => 'fixture'])
                ->run();

            self::assertSame(0, $logger->calls);
            Process::assertRan(fn ($process) => $process->environment['FIRST'] === 'a'
                && $process->environment['TEST_SECRET'] === 'fixture');
        } finally {
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            Application::setInstance(null);
        }
    }
}
