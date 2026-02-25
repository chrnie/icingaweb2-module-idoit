<?php

namespace Icinga\Module\Idoit\Api;

use RuntimeException;

class Client
{
    /** @var string */
    protected $url;

    /** @var string */
    protected $apiKey;

    /** @var string|null */
    protected $username;

    /** @var string|null */
    protected $password;

    /** @var bool */
    protected $verifySsl;

    /** @var int */
    protected $requestId = 0;

    /** @var int */
    const PAGE_LIMIT = 1000;

    public function __construct(
        string $url,
        string $apiKey,
        ?string $username = null,
        ?string $password = null,
        bool $verifySsl = true
    ) {
        $this->url       = rtrim($url, '/');
        $this->apiKey    = $apiKey;
        $this->username  = $username;
        $this->password  = $password;
        $this->verifySsl = $verifySsl;
    }

    public function request(string $method, array $params): array
    {
        $params['apikey'] = $this->apiKey;
        if ($this->username !== null && $this->username !== '') {
            $params['username'] = $this->username;
            $params['password'] = $this->password ?? '';
        }

        $payload = json_encode([
            'version' => '2.0',
            'method'  => $method,
            'params'  => $params,
            'id'      => ++$this->requestId,
        ]);

        $ch = curl_init($this->url . '/src/jsonrpc.php');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('cURL error: ' . $error);
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new RuntimeException(sprintf('HTTP error %d from i-doit API', $httpCode));
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Invalid JSON response: ' . json_last_error_msg());
        }

        if (isset($data['error']) && $data['error'] !== null) {
            $err = $data['error'];
            throw new RuntimeException(sprintf(
                'i-doit API error %s: %s',
                $err['code'] ?? 'unknown',
                $err['message'] ?? 'unknown error'
            ));
        }

        return $data['result'] ?? [];
    }

    public function fetchObjects(array $filter = []): array
    {
        $objects = [];
        $offset  = 0;

        do {
            $params = array_merge($filter, [
                'limit'  => self::PAGE_LIMIT,
                'offset' => $offset,
            ]);

            $result = $this->request('cmdb.objects.read', $params);

            if (empty($result)) {
                break;
            }

            foreach ($result as $object) {
                $objects[] = $object;
            }

            $offset += self::PAGE_LIMIT;
        } while (count($result) === self::PAGE_LIMIT);

        return $objects;
    }

    public function fetchObjectTypes(): array
    {
        return $this->request('cmdb.object_types.read', []);
    }
}
