<?php

declare(strict_types=1);

namespace FlowSell\Connect;

final class FlowSell
{
    private const DEFAULT_BASE_URL = 'https://cmwhd2hdarqpip3krnua6ep3le0qhstm.lambda-url.ap-south-1.on.aws';

    public readonly MessagesResource $messages;
    public readonly TemplatesResource $templates;
    public readonly MediaResource $media;
    public readonly UsageResource $usage;

    public function __construct(
        private readonly string $apiKey,
        private readonly ?string $baseUrl = null
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('FlowSell API key is required.');
        }

        $this->messages = new MessagesResource($this);
        $this->templates = new TemplatesResource($this);
        $this->media = new MediaResource($this);
        $this->usage = new UsageResource($this);
    }

    public function request(string $method, string $path, ?array $body = null): mixed
    {
        $url = rtrim($this->baseUrl ?: self::DEFAULT_BASE_URL, '/') . $path;
        $payload = $body === null ? null : json_encode($body, JSON_UNESCAPED_SLASHES);

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'content-type: application/json',
                'x-api-key: ' . $this->apiKey,
            ],
        ]);

        if ($payload !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
        }

        $raw = curl_exec($curl);

        if ($raw === false) {
            $error = curl_error($curl);
            curl_close($curl);
            throw new FlowSellException($error ?: 'FlowSell request failed.');
        }

        $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $responseBody = substr((string) $raw, $headerSize);
        curl_close($curl);

        $decoded = $responseBody === '' ? [] : json_decode($responseBody, true);
        $bodyValue = json_last_error() === JSON_ERROR_NONE ? $decoded : $responseBody;

        if ($statusCode >= 400) {
            $message = is_array($bodyValue) && isset($bodyValue['message'])
                ? (string) $bodyValue['message']
                : 'Request failed with status code ' . $statusCode;
            throw new FlowSellException($message, $statusCode, $bodyValue);
        }

        return $bodyValue;
    }
}

final class MessagesResource
{
    public function __construct(private readonly FlowSell $client)
    {
    }

    public function send(array $payload): mixed
    {
        return $this->client->request('POST', '/v1/messages/send', $payload);
    }

    public function sendText(array $payload): mixed
    {
        $payload['message'] = $payload['message'] ?? $payload['text'] ?? '';

        return $this->client->request('POST', '/v1/messages/send', $payload);
    }

    public function sendTemplate(array $payload): mixed
    {
        return $this->client->request('POST', '/v1/messages/template', $payload);
    }
}

final class TemplatesResource
{
    public function __construct(private readonly FlowSell $client)
    {
    }

    public function list(array $payload = []): mixed
    {
        $query = http_build_query(array_filter([
            'limit' => $payload['limit'] ?? null,
            'phoneNumberId' => $payload['phoneNumberId'] ?? null,
        ], static fn ($value) => $value !== null && $value !== ''));

        return $this->client->request('GET', '/v1/templates' . ($query ? '?' . $query : ''));
    }

    public function get(string|array $nameOrPayload): mixed
    {
        $name = is_array($nameOrPayload) ? (string) $nameOrPayload['name'] : $nameOrPayload;
        $phoneNumberId = is_array($nameOrPayload) ? ($nameOrPayload['phoneNumberId'] ?? null) : null;
        $query = $phoneNumberId ? '?' . http_build_query(['phoneNumberId' => $phoneNumberId]) : '';

        return $this->client->request('GET', '/v1/templates/' . rawurlencode($name) . $query);
    }

    public function create(array $payload): mixed
    {
        return $this->client->request('POST', '/v1/templates', $payload);
    }

    public function delete(array $payload): mixed
    {
        return $this->client->request('POST', '/v1/templates/delete', $payload);
    }
}

final class MediaResource
{
    public function __construct(private readonly FlowSell $client)
    {
    }

    public function upload(array $payload): mixed
    {
        return $this->client->request('POST', '/v1/media/upload', $payload);
    }

    public function list(array $payload = []): mixed
    {
        $query = http_build_query(array_filter([
            'limit' => $payload['limit'] ?? null,
            'phoneNumberId' => $payload['phoneNumberId'] ?? null,
        ], static fn ($value) => $value !== null && $value !== ''));

        return $this->client->request('GET', '/v1/media' . ($query ? '?' . $query : ''));
    }
}

final class UsageResource
{
    public function __construct(private readonly FlowSell $client)
    {
    }

    public function get(): mixed
    {
        $usage = $this->client->request('GET', '/v1/usage');

        if (is_array($usage)) {
            $usage['remaining'] = max(
                0,
                (int) ($usage['baseQuota'] ?? 0) + (int) ($usage['packQuota'] ?? 0) - (int) ($usage['consumed'] ?? 0)
            );
        }

        return $usage;
    }
}
