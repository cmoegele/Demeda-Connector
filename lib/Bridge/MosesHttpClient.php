<?php
namespace MosesConnector\Bridge;

use RuntimeException;

/**
 * Leichtgewichtiger Moses-HTTP-Client ohne Stud.IP-Abhängigkeiten (für CLI/Bridge).
 */
final class MosesHttpClient
{
    private const DEFAULT_PAGE_SIZE = 256;

    public static function create(string $url, string $token): self
    {
        return new self($url, $token);
    }

    private string $url;
    private string $token;

    /** @var array<string, mixed>|null */
    private ?array $last_response = null;

    private function __construct(string $url, string $token)
    {
        $this->url = rtrim($url, '/') . '/';
        $this->token = $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLastResponse(): ?array
    {
        return $this->last_response;
    }

    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchSchedule(string $semester_eid): iterable
    {
        yield from $this->fetchPaginated(
            'mplstundenplan',
            ['semesterEid' => $semester_eid],
            2
        );
    }

    /**
     * @param int|string $semester_id Moses-interne Semester-ID
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchScheduleBySemesterId($semester_id): iterable
    {
        yield from $this->fetchPaginated(
            'mplstundenplan',
            ['semesterId' => $semester_id],
            2
        );
    }

    public function ping(): string
    {
        $raw = trim($this->requestRaw('GET', 'ping'));
        if ($raw === 'pong') {
            return 'pong';
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded['error']['message'])) {
            throw new RuntimeException(
                'Moses Ping fehlgeschlagen: ' . $decoded['error']['message']
            );
        }

        return $raw !== '' ? $raw : 'ok';
    }

    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchSemesters(): iterable
    {
        yield from $this->fetchPaginated('semester');
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchLvVorlage(int $vorlage_id): array
    {
        return $this->request('GET', 'mpllvvorlage/' . $vorlage_id);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchModulByEid(string $module_eid): array
    {
        return $this->request('GET', 'mplmodul/eid/' . rawurlencode($module_eid));
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchModulPage(int $page = 1, int $page_size = 500): array
    {
        return $this->request('GET', 'mplmodul', null, [
            'pageNumber' => $page,
            'pageSize'   => $page_size,
        ]);
    }

    /**
     * @param array<string, scalar|null> $parameters
     * @return iterable<int, array<string, mixed>>
     */
    private function fetchPaginated(
        string $path,
        array $parameters = [],
        int $page_size = self::DEFAULT_PAGE_SIZE
    ): iterable
    {
        $page = 1;
        $total_pages = 1;

        do {
            $query = array_merge($parameters, [
                'pageNumber' => $page,
                'pageSize'   => $page_size,
            ]);

            $payload = $this->request('GET', $path, null, $query);

            if ($this->isNumericList($payload)) {
                foreach ($payload as $row) {
                    if (is_array($row)) {
                        yield $row;
                    }
                }

                return;
            }

            $rows = $payload['data'] ?? [];

            if (!is_array($rows)) {
                throw new RuntimeException('Unerwartete Moses-Antwort: kein data-Array.');
            }

            foreach ($rows as $row) {
                if (is_array($row)) {
                    yield $row;
                }
            }

            $total_pages = (int) ($payload['totalPages'] ?? $page);
            $page += 1;
        } while ($page <= $total_pages);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchSubmodulPage(int $page = 1, int $page_size = 500): array
    {
        return $this->request('GET', 'mplsubmodul', null, [
            'pageNumber' => $page,
            'pageSize'   => $page_size,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAllModules(int $page_size = 500): array
    {
        return $this->fetchAllPages('mplmodul', $page_size);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAllSubmodules(int $page_size = 500): array
    {
        return $this->fetchAllPages('mplsubmodul', $page_size);
    }

    /**
     * Push-Import (XML) — setzt u. a. eidFromImport via modification/ADAPT.
     *
     * @return array<string, mixed>|string
     */
    public function pushImportXml(string $xml)
    {
        $raw = $this->transport('POST', 'import', null, null, true, 'application/xml; charset=UTF-8', $xml);
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : $raw;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchAllPages(string $path, int $page_size): array
    {
        $rows = [];
        $page = 1;
        $total_pages = 1;

        do {
            $payload = $this->request('GET', $path, null, [
                'pageNumber' => $page,
                'pageSize'   => $page_size,
            ]);

            foreach ($payload['data'] ?? [] as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }

            $total_pages = (int) ($payload['totalPages'] ?? $page);
            $page += 1;
        } while ($page <= $total_pages);

        return $rows;
    }

    /**
     * @param array<string, scalar|null>|null $query
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null, ?array $query = null): array
    {
        $raw = $this->transport($method, $path, $body, $query, $path !== 'ping');

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Moses-Antwort ist kein JSON: {$method} {$path}");
        }

        $this->last_response = $decoded;

        if (isset($decoded['error']['message'])) {
            $code = (int) ($decoded['error']['code'] ?? 0);
            throw new RuntimeException(
                "Moses API Fehler ({$code}): {$decoded['error']['message']}"
            );
        }

        return $decoded;
    }

    /**
     * @param array<string, scalar|null>|null $query
     */
    private function requestRaw(string $method, string $path, ?array $query = null): string
    {
        return $this->transport($method, $path, null, $query, $path !== 'ping');
    }

    /**
     * @param array<string, scalar|null>|null $query
     */
    private function transport(
        string $method,
        string $path,
        ?array $body = null,
        ?array $query = null,
        bool $json_accept = true,
        ?string $content_type = null,
        ?string $raw_body = null
    ): string {
        $url = $this->url . ltrim($path, '/');
        if ($query) {
            $url .= '?' . http_build_query($query);
        }

        $headers = [
            'Authorization: ' . \MosesConnector\ApiAuth::mosesAuthorizationHeader($this->token),
        ];
        if ($json_accept) {
            $headers[] = 'Accept: application/json';
        }

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('curl_init fehlgeschlagen.');
        }

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 180,
            CURLOPT_CONNECTTIMEOUT => 30,
        ]);

        if ($raw_body !== null) {
            $headers[] = 'Content-Type: ' . ($content_type ?? 'application/xml; charset=UTF-8');
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $raw_body);
        } elseif ($body !== null) {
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
            throw new RuntimeException("Moses-Anfrage fehlgeschlagen ({$method} {$path}): {$error}");
        }

        if ($status < 200 || $status >= 300) {
            $snippet = trim(substr((string) $raw, 0, 300));
            throw new RuntimeException(
                "Moses HTTP {$status} bei {$method} {$path}" . ($snippet ? ": {$snippet}" : '')
            );
        }

        return (string) $raw;
    }

    /**
     * @param array<mixed> $value
     */
    private function isNumericList(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }
}
