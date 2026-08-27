<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\BookingException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use Throwable;

/**
 * Thin wrapper around the external "Central Bank" HTTP API used to charge
 * guests and email their receipt.
 */
class CentralBankClient
{
    private Client $http;

    public function __construct(
        private string $hotelUserName,
        private string $apiKey,
        ?Client $http = null
    ) {
        // A sane default timeout so a hanging bank API never blocks a
        // booking request indefinitely (Guzzle's own default is "no timeout").
        $this->http = $http ?? new Client(['timeout' => 15, 'connect_timeout' => 5]);
    }

    /**
     * Charges the guest's transfer code for the given amount.
     *
     * @throws BookingException when the bank declines or fails the deposit.
     */
    public function deposit(string $transferCode, float $amount): array
    {
        try {
            $response = $this->http->request('POST', 'https://www.yrgopelag.se/centralbank/deposit', [
                'form_params' => [
                    'user' => $this->hotelUserName,
                    'transferCode' => $transferCode,
                    'amount' => $amount,
                ],
            ]);

            $decoded = json_decode($response->getBody()->getContents(), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log('Central bank deposit returned unparsable JSON: ' . json_last_error_msg());

                return [];
            }

            return $decoded ?? [];
        } catch (ClientException $e) {
            // 4xx - the bank rejected the request (bad code, wrong amount, ...).
            throw new BookingException(
                'Bank declined: ' . $e->getResponse()->getBody()->getContents(),
                0,
                $e
            );
        } catch (ServerException $e) {
            // 5xx - the bank itself is having trouble.
            throw new BookingException(
                'Bank server error. Try again later or check your transfer code value.',
                0,
                $e
            );
        }
    }

    /**
     * Sends the booking receipt. Failures here are non-fatal to the
     * booking itself, so this returns a human-readable status string
     * instead of throwing - the caller decides how much detail to log.
     */
    public function sendReceipt(array $payload): string
    {
        try {
            $this->http->request('POST', 'https://www.yrgopelag.se/centralbank/receipt', [
                'json' => array_merge($payload, [
                    'user' => $this->hotelUserName,
                    'api_key' => $this->apiKey,
                ]),
            ]);

            return 'Sent to Bank';
        } catch (Throwable $e) {
            error_log('Central bank receipt failed: ' . $e->getMessage());

            return 'Receipt could not be sent, but your booking is confirmed.';
        }
    }
}
