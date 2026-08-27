<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Thrown for expected, user-facing booking failures (missing fields, room
 * unavailable, bank declined the transfer, etc). Its message is safe to
 * return to the client - unlike unexpected/internal exceptions, which
 * process_booking.php only logs and reports as a generic error.
 */
class BookingException extends \RuntimeException
{
}
