<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AddressControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'recipient_name' => 'Amina Juma',
            'phone' => '+255 712 345 678',
            'line1' => 'Plot 12, Mikocheni B',
            'line2' => '',
            'city' => 'Dar es Salaam',
            'region' => 'Dar es Salaam',
            'postal_code' => '',
            'is_default' => '0',
        ], $overrides);
    }

    public function test_lists_the_customers_own_addresses(): void
    {
        $user = User::factory()->create();
        $mine = Address::factory()->for($user)->create();
        $theirs = Address::factory()->create();

        $response = $this->actingAs($user)->get(route('account.addresses.index'))->assertOk();

        $response->assertSeeText($mine->line1);
        $response->assertDontSeeText($theirs->line1);
    }

    public function test_stores_a_new_address(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload())
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'line1' => 'Plot 12, Mikocheni B', 'is_default' => true]);
    }

    public function test_the_first_address_becomes_the_default_even_if_not_checked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload(['is_default' => '0']));

        $this->assertTrue($user->addresses()->sole()->is_default);
    }

    public function test_marking_a_new_address_default_unmarks_the_old_one(): void
    {
        $user = User::factory()->create();
        $old = Address::factory()->for($user)->create(['is_default' => true]);

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload(['is_default' => '1']));

        $this->assertFalse($old->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['recipient_name' => ''], 'recipient_name'],
            'bad phone' => [['phone' => 'call me'], 'phone'],
            'missing address' => [['line1' => ''], 'line1'],
            'region not in the list' => [['region' => 'Atlantis'], 'region'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_rejects_invalid_input(array $overrides, string $field): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_updates_an_address_the_customer_owns(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();

        $this->actingAs($user)->put(route('account.addresses.update', $address), $this->payload(['line1' => 'New Street']))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame('New Street', $address->fresh()->line1);
    }

    public function test_cannot_update_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $address = Address::factory()->for($owner)->create(['line1' => 'Untouched']);

        $this->actingAs($stranger)->put(route('account.addresses.update', $address), $this->payload())->assertNotFound();

        $this->assertSame('Untouched', $address->fresh()->line1);
    }

    public function test_deletes_an_address_and_promotes_another_to_default(): void
    {
        $user = User::factory()->create();
        $default = Address::factory()->for($user)->create(['is_default' => true]);
        $other = Address::factory()->for($user)->create(['is_default' => false]);

        $this->actingAs($user)->delete(route('account.addresses.destroy', $default))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertModelMissing($default);
        $this->assertTrue($other->fresh()->is_default);
    }

    public function test_cannot_delete_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $address = Address::factory()->for($owner)->create();

        $this->actingAs($stranger)->delete(route('account.addresses.destroy', $address))->assertNotFound();

        $this->assertModelExists($address);
    }

    public function test_guests_cannot_manage_addresses(): void
    {
        $address = Address::factory()->create();

        $this->get(route('account.addresses.index'))->assertRedirect(route('login'));
        $this->post(route('account.addresses.store'), $this->payload())->assertRedirect(route('login'));
        $this->delete(route('account.addresses.destroy', $address))->assertRedirect(route('login'));
    }
}
