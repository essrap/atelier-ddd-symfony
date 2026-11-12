<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Pins down what the booking controller does today. Played against the original controller and
 * against the split one: the same requests must give the same answers and send the same emails.
 */
abstract class BookingControllerCharacterization extends TestCase
{
    protected const array LISTINGS = [
        'drill' => ['title' => 'Drill', 'dailyPrice' => 1500, 'owner' => 'ines@example.com'],
        'sander' => ['title' => 'Sander', 'dailyPrice' => 999, 'owner' => 'clara@example.com'],
    ];

    protected MailerSpy $mailer;

    /** @var \Closure(Request): JsonResponse */
    private \Closure $controller;

    /**
     * @return \Closure(Request): JsonResponse
     */
    abstract protected function controller(MailerSpy $mailer): \Closure;

    protected function setUp(): void
    {
        $this->mailer = new MailerSpy();
        $this->controller = $this->controller($this->mailer);
    }

    public function testBooksOnWeekdays(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":3000}', $this->book('drill', '2026-12-07', '2026-12-09'));
    }

    public function testCountsEachWeekendDayTwentyPercentMore(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":5100}', $this->book('drill', '2026-12-04', '2026-12-07'));
    }

    public function testRoundsTheWeekendSurchargeToTheNearestCent(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":1199}', $this->book('sander', '2026-12-05', '2026-12-06'));
    }

    public function testTakesTenPercentOffFromSevenDays(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":9990}', $this->book('drill', '2026-12-07', '2026-12-14'));
    }

    public function testRoundsTheLongRentalDiscountToTheNearestCent(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":10250}', $this->book('sander', '2026-12-07', '2026-12-18'));
    }

    public function testKeepsTheFullPriceForSixDays(): void
    {
        $this->assertAnswer(201, '{"id":"booking-1","price":9300}', $this->book('drill', '2026-12-07', '2026-12-13'));
    }

    public function testAcceptsThirtyDaysExactly(): void
    {
        self::assertSame(201, $this->book('drill', '2026-12-01', '2026-12-31')->getStatusCode());
    }

    public function testRefusesThirtyOneDays(): void
    {
        $this->assertAnswer(422, '{"errors":{"end":"A rental lasts 30 days at most."}}', $this->book('drill', '2026-12-01', '2027-01-01'));
    }

    public function testRefusesAnOverlappingBooking(): void
    {
        $this->book('drill', '2026-12-07', '2026-12-09');

        $this->assertAnswer(409, '{"error":"This slot is already booked."}', $this->book('drill', '2026-12-08', '2026-12-10'));
    }

    public function testAcceptsABookingThatStartsWhenTheOtherEnds(): void
    {
        $this->book('drill', '2026-12-07', '2026-12-09');

        $this->assertAnswer(201, '{"id":"booking-2","price":3000}', $this->book('drill', '2026-12-09', '2026-12-11'));
    }

    public function testAcceptsTheSameDatesOnAnotherListing(): void
    {
        $this->book('drill', '2026-12-07', '2026-12-09');

        self::assertSame(201, $this->book('sander', '2026-12-07', '2026-12-09')->getStatusCode());
    }

    public function testRefusesAnUnknownListing(): void
    {
        $this->assertAnswer(404, '{"error":"This listing does not exist."}', $this->book('trailer', '2026-12-07', '2026-12-09'));
        self::assertSame([], $this->mailer->sent);
    }

    public function testMailsTheRenterAndTheOwner(): void
    {
        $this->book('drill', '2026-12-07', '2026-12-14');

        self::assertSame([
            [
                'to' => 'yanis@example.com',
                'subject' => 'Your booking is confirmed',
                'body' => "Hello,\n\nYour booking of \"Drill\" is confirmed, from 07/12/2026 to 14/12/2026.\n"
                    . "Price: 99,90 €.\n\nSee you soon on Tooloc.",
            ],
            [
                'to' => 'ines@example.com',
                'subject' => 'New booking',
                'body' => 'Your "Drill" is booked from 07/12/2026 to 14/12/2026.',
            ],
        ], $this->mailer->sent);
    }

    public function testRefusesARequestThatIsNotJson(): void
    {
        $request = Request::create('/bookings', 'POST', content: '{}');

        $this->assertAnswer(415, '{"error":"The request must be JSON."}', ($this->controller)($request));
    }

    #[DataProvider('malformedBodies')]
    public function testRefusesAMalformedBody(string $body, string $error): void
    {
        $this->assertAnswer(400, json_encode(['error' => $error], \JSON_THROW_ON_ERROR), $this->send($body));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'not json' => ['{', 'The request body is not valid JSON.'];
        yield 'not an object' => ['3', 'The request body must be an object.'];
    }

    public function testListsEveryMissingField(): void
    {
        $this->assertAnswer(
            422,
            '{"errors":{"listing":"A listing is required.","renter":"The renter must be an email address.",'
            . '"start":"A start date is required.","end":"An end date is required."}}',
            $this->send('{"listing":""}'),
        );
    }

    #[DataProvider('invalidFields')]
    public function testRefusesAnInvalidField(string $body, string $errors): void
    {
        $this->assertAnswer(422, $errors, $this->send($body));
        self::assertSame([], $this->mailer->sent);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFields(): iterable
    {
        $fields = '"listing":"drill","renter":"yanis@example.com"';

        yield 'renter is not an email' => [
            '{"listing":"drill","renter":"yanis","start":"2026-12-07","end":"2026-12-09"}',
            '{"errors":{"renter":"The renter must be an email address."}}',
        ];
        yield 'renter is not a string' => [
            '{"listing":"drill","renter":3,"start":"2026-12-07","end":"2026-12-09"}',
            '{"errors":{"renter":"The renter must be an email address."}}',
        ];
        yield 'listing is not a string' => [
            '{"listing":3,"renter":"yanis@example.com","start":"2026-12-07","end":"2026-12-09"}',
            '{"errors":{"listing":"A listing is required."}}',
        ];
        yield 'start is not a date' => [
            '{' . $fields . ',"start":"07/12/2026","end":"2026-12-09"}',
            '{"errors":{"start":"The start date must look like 2026-12-05."}}',
        ];
        yield 'end is not a date' => [
            '{' . $fields . ',"start":"2026-12-07","end":"tomorrow"}',
            '{"errors":{"end":"The end date must look like 2026-12-05."}}',
        ];
        yield 'ends before it starts' => [
            '{' . $fields . ',"start":"2026-12-09","end":"2026-12-07"}',
            '{"errors":{"end":"The end date must come after the start date."}}',
        ];
        yield 'ends when it starts' => [
            '{' . $fields . ',"start":"2026-12-07","end":"2026-12-07"}',
            '{"errors":{"end":"The end date must come after the start date."}}',
        ];
    }

    private function book(string $listing, string $start, string $end): JsonResponse
    {
        return $this->send(json_encode(
            ['listing' => $listing, 'renter' => 'yanis@example.com', 'start' => $start, 'end' => $end],
            \JSON_THROW_ON_ERROR,
        ));
    }

    private function send(string $body): JsonResponse
    {
        $request = Request::create('/bookings', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: $body);

        return ($this->controller)($request);
    }

    private function assertAnswer(int $status, string $json, JsonResponse $response): void
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString($json, (string) $response->getContent());
    }
}
