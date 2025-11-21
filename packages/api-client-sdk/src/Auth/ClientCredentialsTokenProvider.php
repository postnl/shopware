<?php

declare(strict_types=1);

namespace Postnl\Sdk\Auth;

use DateInterval;
use DateTimeImmutable;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Postnl\Sdk\Enums\HttpHeader;

final class ClientCredentialsTokenProvider implements AccessTokenProvider
{
    private ?string $accessToken = null;
    private ?DateTimeImmutable $expiresAt = null;

    public function __construct(
        #[\SensitiveParameter] private readonly string $clientId,
        #[\SensitiveParameter] private readonly string $clientSecret,
        private readonly string $tokenUrl,
        private ?ClientInterface $httpClient = null,
        private readonly ?string $scope = null,
        private readonly ?string $audience = null,
        private readonly int $skewSeconds = 60
    ) {
        $this->httpClient = $httpClient ?? new Client(['timeout' => 5, 'connect_timeout' => 3]);
    }

    /**
     * @throws GuzzleException
     * @throws \JsonException
     */
    public function getToken(): string
    {
        if ($this->needsRefresh()) {
            $this->refresh();
        }

        \assert($this->accessToken !== null);

        return $this->accessToken;
    }

    public function invalidate(): void
    {
        $this->accessToken = null;
        $this->expiresAt = null;
    }

    private function needsRefresh(): bool
    {
        if ($this->accessToken === null || $this->expiresAt === null) {
            return true;
        }

        $now = new DateTimeImmutable();

        return $now->getTimestamp() >= ($this->expiresAt->getTimestamp() - $this->skewSeconds);
    }

    /** @throws GuzzleException|\JsonException
     * @throws \Exception
     */
    private function refresh(): void
    {
        $form = ['grant_type' => 'client_credentials'];

        if ($this->scope) {
            $form['scope'] = $this->scope;
        }

        if ($this->audience) {
            $form['audience'] = $this->audience;
        }

        $resp = $this->httpClient->request('POST', $this->tokenUrl, [
            'form_params' => $form,
            'auth'        => [$this->clientId, $this->clientSecret], // Basic
            'headers'     => ['Accept' => HttpHeader::ACCEPT->commonValue()],
        ]);

        $data = json_decode((string) $resp->getBody(), true, 512, JSON_THROW_ON_ERROR);

        $token = (string) ($data['access_token'] ?? '');

        if ($token === '') {
            throw new \RuntimeException('OAuth2 token endpoint did not return access_token');
        }

        $this->accessToken = $token;

        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        $this->expiresAt = (new DateTimeImmutable())
            ->add(new DateInterval('PT' . max(1, $expiresIn) . 'S'));
    }
}
