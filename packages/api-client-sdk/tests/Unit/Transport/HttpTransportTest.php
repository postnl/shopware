<?php

declare(strict_types=1);

namespace Tests\Unit\Transport;

use GuzzleHttp\Exception\ClientException;
use PHPUnit\Framework\Attributes\DataProvider;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Enums\HttpStatus;
use Postnl\Sdk\Exception\Guzzle\GuzzleExceptionWrapper;
use Tests\Feature\AbstractTestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Transport\HttpTransport;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderFactoryInterface;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class HttpTransportTest extends AbstractTestCase
{
    private const DEFAULT_ENDPOINT = '/delivery/v4/labelconfirm';

    private ClientInterface&MockObject $clientMock;

    private RequestFactoryInterface&MockObject $requestFactoryMock;

    private RequestSenderFactoryInterface&MockObject $requestSenderFactoryMock;

    private RequestSenderInterface&MockObject $requestSenderMock;

    private RequestInterface&MockObject $requestMock;

    private HttpTransport $httpTransport;

    /**
     * @return array<string, array<int>>
     */
    public static function clientExceptionDataProvider(): array
    {
        return [
            'Client Error'         => [400],
            'Unauthorized'         => [401],
            'Forbidden'            => [403],
            'Not Found'            => [404],
            'Method Not Allowed'   => [405],
            'Conflict'             => [409],
            'Unprocessable Entity' => [422],
            'Too Many Requests'    => [429],
        ];
    }

    /**
     * @return array<string, array<int>>
     */
    public static function serverExceptionsDataProvider(): array
    {
        return [
            'Internal Server Error' => [500],
            'Bad Gateway'           => [502],
            'Service Unavailable'   => [503],
            'Gateway Timeout'       => [504],
            'Web Server Is Down'    => [521],
            'Connection Timed Out'  => [522],
            'Origin Is Unreachable' => [523],
            'A Timeout Occurred'    => [524],
        ];
    }

    /**
     * @return array<string, array<int>>
     */
    public static function fallbackClientExceptionDataProvider(): array
    {
        return [
            'Gone'                            => [410],
            'Length Required'                 => [411],
            'Precondition Failed'             => [412],
            'Request Entity Too Large'        => [413],
            'Uri too long'                    => [414],
            'Unsupported Media Type'          => [415],
            'Range Not Satisfiable'           => [416],
            'Expectation Failed'              => [417],
            'I\'m a teapot'                   => [418],
            'Misdirected Request'             => [421],
            'Locked'                          => [423],
            'Failed Dependency'               => [424],
            'Too Early'                       => [425],
            'Upgrade Required'                => [426],
            'Precondition Required'           => [428],
            'Request Header Fields Too Large' => [431],
            'Unavailable For Legal Reasons'   => [451],
        ];
    }

    /**
     * @return array<string, array<int>>
     */
    public static function fallbackServerExceptionDataProvider(): array
    {
        return [
            'Not Implemented'                 => [501],
            'Http version not supported'      => [505],
            'Variant Also Negotiates'         => [506],
            'Insufficient Storage'            => [507],
            'Loop Detected'                   => [508],
            'Not Extended'                    => [510],
            'Network Authentication Required' => [511],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->clientMock = $this->createMock(ClientInterface::class);
        $this->requestFactoryMock = $this->createMock(RequestFactoryInterface::class);
        $this->requestSenderFactoryMock = $this->createMock(RequestSenderFactoryInterface::class);
        $this->requestMock = $this->createMock(RequestInterface::class);
        $this->requestSenderMock = $this->createMock(RequestSenderInterface::class);

        $this->httpTransport = new HttpTransport(
            $this->clientMock,
            // (static fn(RequestInterface $r) => $r)(...), // TODO: re-consider request mutator
            $this->requestSenderFactoryMock,
            $this->requestFactoryMock,
        );
    }

    /**
     * Configure mocks to expect a successful HTTP request and return the given response
     */
    private function configureMocksForSuccessfulRequest(
        HttpMethod $method,
        string $url,
        ResponseInterface $response
    ): void {
        $this->requestFactoryMock->expects($this->once())
            ->method('createRequest')
            ->with($method->value, $url)
            ->willReturn($this->requestMock);

        $this->requestSenderFactoryMock->expects($this->once())
            ->method('create')
            ->with($this->clientMock)
            ->willReturn($this->requestSenderMock);

        $this->requestSenderMock->expects($this->once())
            ->method('sendRequest')
            ->with($this->requestMock)
            ->willReturn($response);
    }

    /**
     * Configure mocks to expect a failing HTTP request and throw the given exception
     */
    private function configureMocksForFailingRequest(
        HttpMethod $method,
        string $url,
        GuzzleExceptionWrapper $exception
    ): void {
        $this->requestFactoryMock->expects($this->once())
            ->method('createRequest')
            ->with($method->value, $url)
            ->willReturn($this->requestMock);

        $this->requestSenderFactoryMock->expects($this->once())
            ->method('create')
            ->with($this->clientMock)
            ->willReturn($this->requestSenderMock);

        $this->requestSenderMock->expects($this->once())
            ->method('sendRequest')
            ->with($this->requestMock)
            ->willThrowException($exception);
    }

    /**
     * Create a PSR-7 Response with default headers
     */
    private function createResponse(int $statusCode, string $body = '{"success": true}'): Response
    {
        return new Response(
            $statusCode,
            ['Content-Type' => [HttpHeader::CONTENT_TYPE->commonValue()]],
            $body
        );
    }

    public function testItMakesRequestAndReturnsApiResponseSuccessfully(): void
    {
        $requestMethod = HttpMethod::POST;
        $requestUrl    = ClientConfig::SANDBOX_BASE_URI . self::DEFAULT_ENDPOINT;
        $options = [];

        $response = $this->createResponse(200);

        $this->configureMocksForSuccessfulRequest($requestMethod, $requestUrl, $response);

        $transportResponse = $this->httpTransport->request($requestMethod, $requestUrl, $options);

        $this->assertSame($response->getStatusCode(), $transportResponse->getStatusCode());
    }

    #[DataProvider('serverExceptionsDataProvider')]
    #[DataProvider('clientExceptionDataProvider')]
    public function testNormalizerCatchesAndHandleExceptionWhenClientThrowsException(int $statusCode): void
    {
        $requestMethod = HttpMethod::POST;
        $requestUrl    = ClientConfig::SANDBOX_BASE_URI . self::DEFAULT_ENDPOINT;
        $options = [];

        $response = $this->createResponse($statusCode);
        $exception = new GuzzleExceptionWrapper(
            new ClientException('Client Error', $this->requestMock, $response)
        );

        $this->configureMocksForFailingRequest($requestMethod, $requestUrl, $exception);
        $this->expectException(HttpStatus::from($statusCode)->getExceptionClass());

        $this->httpTransport->request($requestMethod, $requestUrl, $options);
    }

    #[DataProvider('fallbackClientExceptionDataProvider')]
    #[DataProvider('fallbackServerExceptionDataProvider')]
    public function testNormalizerCatchesAndHandleExceptionWhenClientFallbackThrowsException(int $statusCode): void
    {
        $requestMethod = HttpMethod::POST;
        $requestUrl    = ClientConfig::SANDBOX_BASE_URI . '/labelconfirm';
        $options = [];

        $response = $this->createResponse($statusCode, '');
        $exception = new GuzzleExceptionWrapper(
            new ClientException('Client Error', $this->requestMock, $response)
        );

        $this->configureMocksForFailingRequest($requestMethod, $requestUrl, $exception);
        $this->expectException(HttpStatus::from($statusCode)->getExceptionClass());

        $this->httpTransport->request($requestMethod, $requestUrl, $options);
    }
}
