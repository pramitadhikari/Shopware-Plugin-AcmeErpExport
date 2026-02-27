<?php declare(strict_types=1);

namespace Acme\ErpExport\Service\Exporter;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiExporter implements ExporterInterface
{
    public function __construct(private readonly HttpClientInterface $httpClient) {}

    public function export(array $payload): void
    {
        $url = (string) ($payload['_config']['apiUrl'] ?? '');
        if ($url === '') {
            throw new \RuntimeException('ERP export API URL is not configured.');
        }

        $headers = ['Content-Type' => 'application/json'];
        $token = (string) ($payload['_config']['apiToken'] ?? '');
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $body = $payload;
        unset($body['_config']); // never send secrets

        $resp = $this->httpClient->request('POST', $url, [
            'headers' => $headers,
            'json' => $body,
            'timeout' => 15,
        ]);

        $status = $resp->getStatusCode();
        if ($status < 200 || $status >= 300) {
            $text = $resp->getContent(False);
            throw new \RuntimeException('ERP API export failed: HTTP ' . $status . ' - ' . $text);
        }
    }
}
