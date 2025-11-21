<?php

declare(strict_types=1);

namespace Tests\Unit\Exception\Transport;

use PHPUnit\Framework\Attributes\Test;
use Postnl\Sdk\Exception\HttpException;
use Postnl\Sdk\Exception\PostnlException;
use Postnl\Sdk\Exception\Transport\TransportException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

class TransportExceptionTest extends TestCase
{
    public function testConstructorSetsPropertiesCorrectly(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);
        $message = 'Network timeout occurred';
        $code = 500;

        $exception = new TransportException(
            $request,
            $message,
            $previousException,
            $code
        );

        $this->assertSame($message, $exception->getMessage());
        $this->assertSame($code, $exception->getCode());
        $this->assertSame($previousException, $exception->getPrevious());
    }

    public function testGetRequestReturnsCorrectRequest(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);

        $exception = new TransportException(
            $request,
            'Test message',
            $previousException
        );

        $this->assertSame($request, $exception->getRequest());
    }

    public function testImplementsNetworkExceptionInterface(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);

        $exception = new TransportException(
            $request,
            'Test message',
            $previousException
        );

        $this->assertInstanceOf(NetworkExceptionInterface::class, $exception);
    }

    public function testExtendsPostnlException(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);

        $exception = new TransportException(
            $request,
            'Test message',
            $previousException
        );

        $this->assertInstanceOf(PostnlException::class, $exception);
    }

    public function testConstructorWithDefaultCodeValue(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);

        $exception = new TransportException(
            $request,
            'Test message',
            $previousException
        );

        $this->assertSame(0, $exception->getCode());
    }

    public function testExceptionCanBeThrown(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Connection refused');

        throw new TransportException(
            $request,
            'Connection refused',
            $previousException
        );
    }

    public function testExceptionCanBeCaught(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $previousException = $this->createMock(NetworkExceptionInterface::class);
        $message = 'DNS resolution failed';

        try {
            throw new TransportException(
                $request,
                $message,
                $previousException
            );
        } catch (TransportException $e) {
            $this->assertSame($message, $e->getMessage());
            $this->assertSame($request, $e->getRequest());
            $this->assertSame($previousException, $e->getPrevious());
        }
    }
}
