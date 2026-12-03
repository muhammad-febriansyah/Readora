<?php

namespace Database\Factories;

use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Models\SummaryReport;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SummaryReport>
 */
class SummaryReportFactory extends Factory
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
            'user_id' => User::factory(),
            'category' => SummaryReportCategory::Typo,
            'message' => fake()->sentence(),
            'status' => SummaryReportStatus::Open,
        ];
    }
}
