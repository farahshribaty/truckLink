<?php

namespace Database\Factories;

use App\Models\FactoryUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FactoryUser>
 */
class FactoryUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = FactoryUser::class;
    
    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'phone' => '+963' . $this->faker->numerify('9########'),
            'user_name' => $this->faker->unique()->userName(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => bcrypt('password'),
            'is_active' => true,
            'is_verified' => $this->faker->boolean(80),
            'is_admin' => false,
            'is_blocked' => null,
            'is_factory' => true,
            'remember_token' => Str::random(10),
        ];
    }
}
