<?php

namespace Database\Factories;

use App\Models\TranslationKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TranslationKey>
 */
class TranslationKeyFactory extends Factory
{
    protected $model = TranslationKey::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $groups = ['general', 'buttons', 'errors', 'auth', 'validation', 'messages', 'labels', 'titles'];
        $keyTypes = [
            'button' => ['save', 'cancel', 'delete', 'edit', 'create', 'update', 'submit', 'reset', 'back', 'next'],
            'message' => ['welcome', 'goodbye', 'success', 'error', 'info', 'warning', 'loading', 'complete'],
            'label' => ['name', 'email', 'password', 'confirm', 'title', 'description', 'category', 'status'],
            'error' => ['required', 'invalid', 'not_found', 'unauthorized', 'forbidden', 'server_error'],
            'title' => ['page', 'section', 'modal', 'form', 'list', 'detail', 'settings', 'profile'],
            'validation' => ['min_length', 'max_length', 'email_format', 'password_strength', 'unique_value'],
        ];

        $group = $this->faker->randomElement($groups);
        $keyType = $this->faker->randomElement(array_keys($keyTypes));
        $subType = $this->faker->randomElement($keyTypes[$keyType]);
        
        // Generate unique key
        $key = $this->faker->unique()->regexify('[a-z]{3,8}') . '.' . $keyType . '.' . $subType;

        return [
            'key' => $key,
            'description' => $this->faker->sentence(),
            'group' => $group,
            'is_active' => $this->faker->boolean(90), // 90% active
        ];
    }

    /**
     * Indicate that the translation key is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Set a specific group for the translation key.
     */
    public function group(string $group): static
    {
        return $this->state(fn (array $attributes) => [
            'group' => $group,
        ]);
    }
} 