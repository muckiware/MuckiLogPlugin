<?php

declare(strict_types=1);

namespace Services;

use Doctrine\DBAL\Driver\PDO\Exception as PdoDriverException;
use Doctrine\DBAL\Exception\ConnectionException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel as PsrLogLevel;

use MuckiLogPlugin\Logging\LoggerInterface as MuckiLogger;
use MuckiLogPlugin\Services\Helper;
use MuckiLogPlugin\Services\LoggerServiceDecorator;
use MuckiLogPlugin\Services\SettingsInterface;

class LoggerServiceDecoratorTest extends TestCase
{
    public function testWarningWithoutDatabaseIsPassedToOriginalLogger(): void
    {
        $settings = $this->createMock(SettingsInterface::class);
        $settings->method('needNotificationByLogLevel')->willThrowException($this->createConnectionException());

        $originalLogger = $this->createMock(LoggerInterface::class);
        $originalLogger->expects(static::once())
            ->method('log')
            ->with(PsrLogLevel::WARNING, 'database is not available', ['foo' => 'bar']);

        $decorator = new LoggerServiceDecorator(
            $originalLogger,
            $this->createMock(MuckiLogger::class),
            $settings,
            $this->createMock(Helper::class)
        );

        $decorator->warning('database is not available', ['foo' => 'bar']);
    }

    public function testLogItemWithoutDatabaseIsPassedToOriginalLogger(): void
    {
        $muckiLogger = $this->createMock(MuckiLogger::class);
        $muckiLogger->method('logItem')->willThrowException($this->createConnectionException());

        $originalLogger = $this->createMock(LoggerInterface::class);
        $originalLogger->expects(static::once())
            ->method('log')
            ->with(PsrLogLevel::ERROR, 'error message', []);

        $decorator = new LoggerServiceDecorator(
            $originalLogger,
            $muckiLogger,
            $this->createMock(SettingsInterface::class),
            $this->createMock(Helper::class)
        );

        $decorator->error('error message');
    }

    public function testLogWithoutDatabaseKeepsGivenLevel(): void
    {
        $settings = $this->createMock(SettingsInterface::class);
        $settings->method('needNotificationByLogLevel')->willThrowException($this->createConnectionException());

        $originalLogger = $this->createMock(LoggerInterface::class);
        $originalLogger->expects(static::once())
            ->method('log')
            ->with(PsrLogLevel::NOTICE, 'notice message', []);

        $decorator = new LoggerServiceDecorator(
            $originalLogger,
            $this->createMock(MuckiLogger::class),
            $settings,
            $this->createMock(Helper::class)
        );

        $decorator->log(PsrLogLevel::NOTICE, 'notice message');
    }

    public function testWarningWithDatabaseIsWrittenByMuckiLogger(): void
    {
        $muckiLogger = $this->createMock(MuckiLogger::class);
        $muckiLogger->expects(static::once())->method('logItem');

        $originalLogger = $this->createMock(LoggerInterface::class);
        $originalLogger->expects(static::never())->method('log');

        $decorator = new LoggerServiceDecorator(
            $originalLogger,
            $muckiLogger,
            $this->createMock(SettingsInterface::class),
            $this->createMock(Helper::class)
        );

        $decorator->warning('warning message');
    }

    public function testOtherExceptionsAreNotSwallowed(): void
    {
        $muckiLogger = $this->createMock(MuckiLogger::class);
        $muckiLogger->method('logItem')->willThrowException(new \RuntimeException('log file not writable'));

        $decorator = new LoggerServiceDecorator(
            $this->createMock(LoggerInterface::class),
            $muckiLogger,
            $this->createMock(SettingsInterface::class),
            $this->createMock(Helper::class)
        );

        $this->expectException(\RuntimeException::class);
        $decorator->warning('warning message');
    }

    private function createConnectionException(): ConnectionException
    {
        return new ConnectionException(
            PdoDriverException::new(new \PDOException('SQLSTATE[HY000] [2002] No such file or directory')),
            null
        );
    }
}
