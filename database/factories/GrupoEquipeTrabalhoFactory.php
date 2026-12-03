<?php

namespace Database\Factories;

use App\Models\GrupoEquipeTrabalho;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrupoEquipeTrabalho>
 */
class GrupoEquipeTrabalhoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => $this->faker->unique()->word(),
            'image_path' => null,
            'is_equipe_externa' => $this->faker->boolean(),
        ];
    }
}
