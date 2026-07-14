<?php
namespace MosesConnector;

use RuntimeException;

/**
 * HTTP-Client für die Digicampus Course API (OpenAPI v0.3).
 *
 * @see docs/digicampus-openapi.json
 */
final class DigicampusAPI
{
    public static function create(string $base_url, string $private_token): self
    {
        return new self($base_url, $private_token);
    }

    private string $base_url;
    private string $token;

    private function __construct(string $base_url, string $private_token)
    {
        $this->base_url = rtrim($base_url, '/');
        $this->token = $private_token;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSingleDates(string $course_id): array
    {
        $response = $this->request('GET', $this->singleDatesPath($course_id));

        return $this->normalizeList($response);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createSingleDate(string $course_id, array $payload): string
    {
        $response = $this->request('POST', $this->singleDatesPath($course_id), $payload);

        return $this->extractId($response, 'singledate');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateSingleDate(string $course_id, string $singledate_id, array $payload): void
    {
        $this->request(
            'PUT',
            $this->singleDatesPath($course_id) . '/' . rawurlencode($singledate_id),
            $payload
        );
    }

    public function deleteSingleDate(string $course_id, string $singledate_id): void
    {
        $this->request(
            'DELETE',
            $this->singleDatesPath($course_id) . '/' . rawurlencode($singledate_id)
        );
    }

    private function singleDatesPath(string $course_id): string
    {
        return '/uaux/course/' . rawurlencode($course_id) . '/singledates';
    }

    /**
     * @param array<string, mixed>|string|null $response
     * @return array<int, array<string, mixed>>
     */
    private function normalizeList($response): array
    {
        if (!is_array($response)) {
            return [];
        }

        if (isset($response['data']) && is_array($response['data'])) {
            return array_values(array_filter($response['data'], 'is_array'));
        }

        if ($this->isList($response)) {
            return array_values(array_filter($response, 'is_array'));
        }

        return [];
    }

    /**
     * @param array<string, mixed>|string|null $response
     */
    private function extractId($response, string $label): string
    {
        if (is_string($response) && $response !== '') {
            return $response;
        }

        if (!is_array($response)) {
            throw new RuntimeException("Digicampus-Antwort ohne {$label}-ID.");
        }

        foreach (['id', 'singledate_id', 'termin_id'] as $key) {
            if (!empty($response[$key]) && is_string($response[$key])) {
                return $response[$key];
            }
        }

        if (isset($response['data']) && is_array($response['data'])) {
            return $this->extractId($response['data'], $label);
        }

        throw new RuntimeException(
            'Digicampus-Antwort ohne erkennbare ID: ' . json_encode($response, JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>|null
     */
    private function request(string $method, string $path, ?array $body = null): ?array
    {
        $url = $this->base_url . $path;

        $headers = [
            'PRIVATE-TOKEN: ' . $this->token,
            'Accept: application/json',
        ];

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('curl_init fehlgeschlagen.');
        }

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ]);

        if ($body !== null) {
            $json = json_encode($body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $json);
        }

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($raw === false) {
            throw new RuntimeException("Digicampus-Anfrage fehlgeschlagen ({$method} {$path}): {$error}");
        }

        if ($status === 204) {
            return null;
        }

        if ($status < 200 || $status >= 300) {
            $snippet = is_string($raw) ? trim(substr($raw, 0, 400)) : '';
            throw new RuntimeException(
                "Digicampus HTTP {$status} bei {$method} {$path}" . ($snippet ? ": {$snippet}" : '')
            );
        }

        if ($raw === '' || $raw === 'null') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            if (is_string($raw) && preg_match('/^[a-f0-9]{32}$/i', trim($raw))) {
                return ['id' => trim($raw)];
            }

            throw new RuntimeException(
                "Digicampus-Antwort ist kein JSON ({$method} {$path}): " . json_last_error_msg()
            );
        }

        return is_array($decoded) ? $decoded : ['id' => (string) $decoded];
    }

    /**
     * @param array<mixed> $value
     */
    private function isList(array $value): bool
    {
        if ($value === []) {
            return true;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }
}
