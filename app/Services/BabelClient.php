<?php

namespace App\Services;

use App\Models\BabelShipment;
use Illuminate\Support\Facades\Http;
use Throwable;

final class BabelClient
{
    public const BASE_URL = 'https://www.babel-express.com/api/v1/webservice.php';

    public const CARRIER_STATES = [
        'Created',
        'ChangedReceiver',
        'ArrivedToHub',
        'EnRoute',
        'DeliveryContact',
        'DeliveryFailed',
        'CreatedFollowupShipment',
        'OutForDelivery',
        'Delivered',
        'ReturnedToSender',
        'Disposed',
        'ShipmentLost',
    ];

    public function configured(): bool
    {
        // Tests use HTTP fakes; do not allow a local development server to
        // create real parcels even if someone inadvertently copies credentials.
        return app()->environment(['production', 'testing'])
            && config('services.babel.enabled') === true
            && filled(config('services.babel.username'))
            && filled(config('services.babel.password'));
    }

    /** @return array{state: string, awb: ?string, status: ?int} */
    public function createShipment(array $shipment): array
    {
        $response = $this->send('createShipment', ['shipment' => $shipment]);
        $body = $response['body'];
        $awb = $body['awb'] ?? null;
        if ($response['success'] && (is_string($awb) || is_int($awb))
            && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,95}\z/', (string) $awb) === 1) {
            return ['state' => BabelShipment::REGISTERED, 'awb' => (string) $awb, 'status' => $response['status']];
        }

        // A failed transport, incomplete success, 5xx or non-contract body
        // might still have registered a parcel. Never treat 2xx alone as success.
        $rejected = in_array($response['status'], [400, 401], true) && ($body['status'] ?? null) === 'error';

        return [
            'state' => $rejected ? BabelShipment::REJECTED : BabelShipment::UNCERTAIN,
            'awb' => null,
            'status' => $response['status'],
        ];
    }

    /** @return ?string Recognized provider status, never raw notes or recipient information. */
    public function track(string $awb): ?string
    {
        $response = $this->send('trackShipment', ['awb' => $awb]);
        if (! $response['success']) {
            return null;
        }
        $tracking = $response['body']['tracking'] ?? null;
        if (! is_array($tracking)) {
            return null;
        }

        $shipmentStatus = $tracking['shipmentStatus'] ?? null;
        $current = is_array($shipmentStatus) ? ($shipmentStatus['code'] ?? null) : null;
        if (! is_string($current)) {
            $updates = $tracking['updates'] ?? [];
            if (! is_array($updates)) {
                return null;
            }
            $latestTime = -1;
            foreach ($updates as $update) {
                if (is_array($update) && is_numeric($update['time'] ?? null) && (int) $update['time'] > $latestTime
                    && is_string($update['code'] ?? null)) {
                    $latestTime = (int) $update['time'];
                    $current = $update['code'];
                }
            }
        }
        foreach (self::CARRIER_STATES as $state) {
            if (is_string($current) && strcasecmp($current, $state) === 0) {
                return $state;
            }
        }

        return null;
    }

    /** @return array{success: bool, body: array, status: ?int} */
    private function send(string $action, array $payload): array
    {
        if (! $this->configured()) {
            return ['success' => false, 'body' => [], 'status' => null];
        }

        try {
            // Fixed verified HTTPS host, Basic Auth, no redirects or retries.
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth((string) config('services.babel.username'), (string) config('services.babel.password'))
                ->connectTimeout(5)
                ->timeout(25)
                ->withOptions(['allow_redirects' => false])
                ->post(self::BASE_URL.'/'.$action, $payload);

            $decoded = $response->json();
            $body = is_array($decoded) ? $decoded : [];

            return [
                'success' => $response->successful() && ($body['status'] ?? null) === 'success',
                'body' => $body,
                'status' => $response->status(),
            ];
        } catch (Throwable) {
            // Never log recipient data, raw errors, response bodies or credentials.
            return ['success' => false, 'body' => [], 'status' => null];
        }
    }
}
