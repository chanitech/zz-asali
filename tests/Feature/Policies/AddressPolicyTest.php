<?php

namespace Tests\Feature\Policies;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AddressPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_may_update_and_delete_their_address(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();

        $this->assertTrue($user->can('update', $address));
        $this->assertTrue($user->can('delete', $address));
    }

    public function test_another_customer_is_refused_as_not_found(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $address = Address::factory()->for($owner)->create();

        $this->assertFalse($stranger->can('update', $address));
        $this->assertFalse($stranger->can('delete', $address));
        $this->assertSame(404, Gate::forUser($stranger)->inspect('update', $address)->status());
    }
}
