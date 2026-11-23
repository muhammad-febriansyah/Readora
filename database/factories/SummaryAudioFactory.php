<?php

namespace Database\Factories;

use App\Enums\AudioStatus;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SummaryAudio>
 */
class SummaryAudioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'summary_translation_id' => SummaryTranslation::factory(),
            'status' => AudioStatus::Pending,
        ];
    }

    /**
     * Indicate that the audio is ready to play.
     */
    public function ready(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioStatus::Ready,
            'file_path' => 'summary-audio/'.fake()->uuid().'.mp3',
            'duration_seconds' => 300,
            'file_size' => 2_400_000,
        ]);
    }
}
