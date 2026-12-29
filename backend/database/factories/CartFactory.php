<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    /**
     * A guest cart by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => (string) Str::uuid(),
            'last_activity_at' => now(),
        ];
    }

    public function forMember(User $user): static
    {
        return $this->state(['user_id' => $user->id, 'token' => null]);
    }
}
