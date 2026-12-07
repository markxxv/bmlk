<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

class SendcloudOperationException extends RuntimeException
{
    public const CUSTOMS = 'International shipment: customs information is required. Open this order in Sendcloud (Shipping > Incoming orders), complete the product HS codes, country of origin, descriptions, values and weights, then create the label and customs documents there.';

    public const UNCERTAIN = 'The label could not be confirmed. Check this order in Sendcloud for an existing label before trying again to avoid paying twice.';

    public static function forOperator(Throwable $exception): string
    {
        return $exception instanceof self ? $exception->getMessage() : self::UNCERTAIN;
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        if ($status === 429) {
            return new self('Sendcloud is limiting requests. Wait at least 60 seconds, check whether a label already exists in Sendcloud, then try once more.', $status);
        }

        if ($status === 400 || $status === 422) {
            $errors = $response->json('errors');
            foreach (is_array($errors) ? $errors : [] as $error) {
                if (! is_array($error)) {
                    continue;
                }
                $detail = (string) ($error['detail'] ?? '');
                if (preg_match('/address 1 combined with the house number has at most (\d+) characters \(it has (\d+)\)/i', $detail, $matches)) {
                    return new self("Shipping address is too long ({$matches[2]} characters; maximum {$matches[1]} including the house number). Open the order in Sendcloud, shorten address line 1 and move additional details to line 2 without losing address information. Save and create the label there.", $status);
                }
                if (preg_match('/customs|HS code|country of origin/i', $detail)) {
                    return new self(self::CUSTOMS, $status);
                }
                $pointer = (string) data_get($error, 'source.pointer', '');
                $field = match (true) {
                    preg_match('/address|street|house_number/i', $pointer) === 1 => 'shipping address',
                    preg_match('/postal|zip/i', $pointer) === 1 => 'postal code',
                    preg_match('/phone/i', $pointer) === 1 => 'phone number',
                    preg_match('/email/i', $pointer) === 1 => 'email address',
                    preg_match('/weight|dimension/i', $pointer) === 1 => 'parcel weight or dimensions',
                    preg_match('/service_point/i', $pointer) === 1 => 'pickup point',
                    preg_match('/contract|shipping_option/i', $pointer) === 1 => 'shipping method or carrier contract',
                    default => null,
                };
                if ($field !== null) {
                    return new self("Sendcloud rejected the {$field}. Open the order in Sendcloud, correct the highlighted field, save and create the label there.", $status);
                }
            }

            return new self('Sendcloud rejected the shipment details. Open this order in Sendcloud, review the validation errors and correct them before creating the label there.', $status);
        }

        return new self(match ($status) {
            401, 403 => 'Sendcloud access was denied. Ask the administrator to check the Sendcloud API connection and permissions.',
            402 => 'Sendcloud rejected the payment. Check the Sendcloud billing account before creating another label.',
            404 => 'Sendcloud could not find the order or shipping method. Open the order in Sendcloud and check its shipping details.',
            409 => 'Sendcloud reported a conflict. Check the order for an existing label before trying again.',
            default => self::UNCERTAIN,
        }, $status);
    }
}
