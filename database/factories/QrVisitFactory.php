<?php

namespace Database\Factories;

use App\Modules\Acquisition\Models\QrVisit;
use App\Modules\Acquisition\Support\QrTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrVisit>
 */
class QrVisitFactory extends Factory
{
    /** @var class-string<QrVisit> */
    protected $model = QrVisit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => 'naklejka',
            'platform' => $this->faker->randomElement(['ios', 'android', 'other']),
            'target' => QrTarget::Landing,
            'in_app' => false,
        ];
    }
}
