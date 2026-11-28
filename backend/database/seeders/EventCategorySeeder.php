<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The fourteen system event categories from the Phase 1 specification,
 * extended in v2.1.2 with the additional charge categories
 * (fuel surcharge, tolls, storage, redelivery, cancellation,
 * trailer cleaning, after-hours delivery). The slugs match the
 * ClaimCategory values, so a claim created from an event inherits
 * the event's category.
 *
 * System categories have no organization and are visible to every
 * organization. The seeder is idempotent: running it twice does not
 * duplicate categories.
 */
class EventCategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * System categories: slug, label, description.
     *
     * @return array<int, array{string, string, string}>
     */
    public static function categories(): array
    {
        return [
            ['detention', 'Detention', 'Time spent waiting at pickup or delivery beyond the agreed free time.'],
            ['layover', 'Layover', 'An overnight or extended delay between legs of a shipment.'],
            ['tonu', 'Truck Ordered Not Used (TONU)', 'A truck was ordered and dispatched, but the load was cancelled.'],
            ['lumper', 'Lumper', 'Third-party loading or unloading labor paid for at a facility.'],
            ['additional_stop', 'Additional Stop', 'An extra pickup or delivery stop not in the original agreement.'],
            ['additional_miles', 'Additional Miles', 'Miles driven beyond the agreed route.'],
            ['fuel_surcharge', 'Fuel Surcharge', 'A fuel surcharge the broker agreed to pay on top of the linehaul rate.'],
            ['tolls', 'Tolls', 'Toll charges incurred on the agreed route.'],
            ['storage', 'Storage', 'Storage fees for a load held at a facility.'],
            ['redelivery', 'Redelivery', 'A second delivery attempt after the first could not be completed.'],
            ['cancellation', 'Cancellation Fee', 'A fee for a load cancelled after the truck was committed.'],
            ['trailer_cleaning', 'Trailer Cleaning', 'Trailer washout or cleaning required before or after loading.'],
            ['after_hours', 'After-Hours Delivery', 'A delivery or pickup outside normal facility hours.'],
            ['other', 'Other', 'Any other shipment event worth recording.'],
        ];
    }

    public function run(): void
    {
        foreach (self::categories() as [$slug, $label, $description]) {
            EventCategory::firstOrCreate(
                ['slug' => $slug, 'organization_id' => null],
                ['label' => $label, 'description' => $description]
            );
        }
    }
}
