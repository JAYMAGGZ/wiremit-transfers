<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\LoadsWiremitDatabase;
use Tests\TestCase;

class TransferApiTest extends TestCase
{
    use LoadsWiremitDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loadWiremitDatabase();
    }

    // ---------------------------------------------------------
    // GET /health
    // ---------------------------------------------------------

    #[Test]
    public function health_returns_ok_when_the_database_is_reachable(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    // ---------------------------------------------------------
    // POST /transfers
    // ---------------------------------------------------------

    #[Test]
    public function it_creates_a_pending_transfer_with_the_correct_fee_and_total(): void
    {
        $response = $this->postJson('/transfers', [
            'customerId'  => 1,
            'recipientId' => 1,
            'amount'      => 100,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.amount', '100.00')
            ->assertJsonPath('data.fee', '3.00')
            ->assertJsonPath('data.total', '103.00')
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.currency', 'USD');

        $this->assertDatabaseHas('transfers', [
            'id'          => $response->json('data.id'),
            'customer_id' => 1,
            'amount'      => '100.00',
            'fee'         => '3.00',
            'total'       => '103.00',
            'status'      => 'PENDING',
        ]);
    }

    #[Test]
    public function it_applies_the_minimum_fee_for_small_amounts(): void
    {
        $this->postJson('/transfers', ['customerId' => 1, 'recipientId' => 2, 'amount' => 66.67])
            ->assertCreated()
            ->assertJsonPath('data.fee', '2.00')
            ->assertJsonPath('data.total', '68.67');
    }

    #[Test]
    public function it_accepts_the_exact_minimum_and_maximum_amounts(): void
    {
        $this->postJson('/transfers', ['customerId' => 1, 'recipientId' => 1, 'amount' => 10])
            ->assertCreated();

        $this->postJson('/transfers', ['customerId' => 1, 'recipientId' => 1, 'amount' => 1000])
            ->assertCreated()
            ->assertJsonPath('data.fee', '30.00');
    }

    #[Test]
    public function the_client_cannot_set_the_fee_or_status(): void
    {
        $this->postJson('/transfers', [
            'customerId'  => 1,
            'recipientId' => 1,
            'amount'      => 100,
            'fee'         => 0,
            'status'      => 'PAID',
        ])
            ->assertCreated()
            ->assertJsonPath('data.fee', '3.00')
            ->assertJsonPath('data.status', 'PENDING');
    }

    public static function invalidTransferInputs(): array
    {
        return [
            'amount below minimum'          => [['customerId' => 1, 'recipientId' => 1, 'amount' => 5], 'amount'],
            'amount above maximum'          => [['customerId' => 1, 'recipientId' => 1, 'amount' => 1000.01], 'amount'],
            'too many decimal places'       => [['customerId' => 1, 'recipientId' => 1, 'amount' => 50.555], 'amount'],
            'amount not a number'           => [['customerId' => 1, 'recipientId' => 1, 'amount' => 'lots'], 'amount'],
            'missing amount'                => [['customerId' => 1, 'recipientId' => 1], 'amount'],
            'unknown customer'              => [['customerId' => 999, 'recipientId' => 1, 'amount' => 50], 'customerId'],
            'customer id not an integer'    => [['customerId' => 'abc', 'recipientId' => 1, 'amount' => 50], 'customerId'],
            'unknown recipient'             => [['customerId' => 1, 'recipientId' => 999, 'amount' => 50], 'recipientId'],
            "another customer's recipient"  => [['customerId' => 2, 'recipientId' => 1, 'amount' => 50], 'recipientId'],
        ];
    }

    #[Test]
    #[DataProvider('invalidTransferInputs')]
    public function it_rejects_invalid_input_with_400(array $payload, string $field): void
    {
        $this->postJson('/transfers', $payload)
            ->assertStatus(400)
            ->assertJsonPath('message', 'Invalid input.')
            ->assertJsonValidationErrors($field);

        // Nothing was saved: still only the 12 seeded transfers
        $this->assertDatabaseCount('transfers', 12);
    }

    // ---------------------------------------------------------
    // GET /transfers/{id}
    // ---------------------------------------------------------

    #[Test]
    public function it_returns_a_single_transfer(): void
    {
        $this->getJson('/transfers/1')
            ->assertOk()
            ->assertJsonPath('data.id', 1)
            ->assertJsonPath('data.status', 'PAID');
    }

    #[Test]
    public function it_returns_404_for_a_missing_transfer(): void
    {
        $this->getJson('/transfers/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Transfer not found.');
    }

    #[Test]
    public function it_returns_404_not_500_for_a_non_numeric_id(): void
    {
        $this->getJson('/transfers/abc')->assertNotFound();
    }

    // ---------------------------------------------------------
    // PATCH /transfers/{id}/cancel
    // ---------------------------------------------------------

    #[Test]
    public function it_cancels_a_pending_transfer(): void
    {
        // Transfer 2 is seeded as PENDING
        $this->patchJson('/transfers/2/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertDatabaseHas('transfers', ['id' => 2, 'status' => 'CANCELLED']);
    }

    #[Test]
    public function cancelling_twice_returns_409(): void
    {
        $this->patchJson('/transfers/2/cancel')->assertOk();

        $this->patchJson('/transfers/2/cancel')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Only PENDING transfers can be cancelled. This transfer is CANCELLED.');
    }

    #[Test]
    public function it_cannot_cancel_a_paid_transfer(): void
    {
        // Transfer 1 is seeded as PAID
        $this->patchJson('/transfers/1/cancel')->assertStatus(409);

        $this->assertDatabaseHas('transfers', ['id' => 1, 'status' => 'PAID']);
    }

    #[Test]
    public function cancelling_a_missing_transfer_returns_404(): void
    {
        $this->patchJson('/transfers/999/cancel')->assertNotFound();
    }

    // ---------------------------------------------------------
    // GET /customers/{id}/transfers
    // ---------------------------------------------------------

    #[Test]
    public function it_lists_a_customers_transfers_newest_first(): void
    {
        // Tendai's seeded transfers by age: id 4 (10 min), 2 (2 h), 3 (5 h), 1 (3 days)
        $response = $this->getJson('/customers/1/transfers')->assertOk();

        $this->assertSame([4, 2, 3, 1], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function it_filters_a_customers_transfers_by_status(): void
    {
        $response = $this->getJson('/customers/1/transfers?status=PENDING')->assertOk();

        $this->assertSame([4, 2, 3], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function it_rejects_an_invalid_status_filter_with_400(): void
    {
        $this->getJson('/customers/1/transfers?status=SENT')
            ->assertStatus(400)
            ->assertJsonValidationErrors('status');
    }

    #[Test]
    public function it_returns_404_for_an_unknown_customer(): void
    {
        $this->getJson('/customers/999/transfers')
            ->assertNotFound()
            ->assertJsonPath('message', 'Customer not found.');
    }

    #[Test]
    public function a_customer_with_no_transfers_gets_an_empty_list(): void
    {
        // Nyasha (customer 4) has never sent a transfer
        $this->getJson('/customers/4/transfers')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}