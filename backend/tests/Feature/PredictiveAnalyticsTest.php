<?php

namespace Tests\Feature;

use App\ClaimStatus;
use App\Models\Claim;
use App\Models\Organization;
use App\Models\Shipment;
use App\OrganizationRole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Predictive analytics (v3.2.0).
 *
 * Transparent statistical forecasting on the organization's
 * own recorded claims: recovery forecasting, revenue
 * leakage prediction, anomaly detection, historical
 * performance forecasting, operational benchmarking,
 * confidence-based recommendations, and model accuracy
 * monitoring (backtesting).
 *
 * There is NO machine learning here: no trained models, no
 * external data. Every number is computed from recorded
 * claims, with the method and the sample shown, and an
 * explicit insufficient-data answer when the recorded
 * history is too thin. The fixtures below are hand-computed
 * so the assertions check the arithmetic, not just that an
 * endpoint answers.
 */
class PredictiveAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A claim with known money, category, status, and
     * timestamps, on the given shipment.
     */
    protected function seedClaim(Organization $organization, Shipment $shipment, array $attributes = []): Claim
    {
        $claim = $this->createClaim($organization, $shipment, $attributes);

        if (isset($attributes['created_at'])) {
            $claim->forceFill([
                'created_at' => $attributes['created_at'],
                'updated_at' => $attributes['created_at'],
            ])->save();
        }

        return $claim->fresh();
    }

    /**
     * A paid claim in one month: requested, accepted, and
     * recovered the same amount, submitted one day after
     * creation, approved the next day, paid the day after
     * that. Deterministic, so payment time is one day.
     */
    protected function seedPaidClaim(Organization $organization, Shipment $shipment, string $date, float $amount, string $category = 'detention'): Claim
    {
        $day = CarbonImmutable::parse($date.' 09:00:00');

        return $this->seedClaim($organization, $shipment, [
            'claim_category' => $category,
            'requested_amount' => $amount,
            'accepted_amount' => $amount,
            'recovered_amount' => $amount,
            'status' => ClaimStatus::Paid,
            'submitted_at' => $day->addDay(),
            'approved_at' => $day->addDays(2),
            'paid_at' => $day->addDays(3),
            'created_at' => $day,
        ]);
    }

    /**
     * Six paid claims, May to October 2026, amounts
     * 100 to 600 in steps of 100. A perfect linear series:
     * moving average of the last three is 500, the trend
     * slope is 100 per month, the residuals are zero.
     */
    protected function seedLinearHistory(Organization $organization): Shipment
    {
        $shipment = $this->createShipment($organization);

        foreach (['2026-05-15', '2026-06-15', '2026-07-15', '2026-08-15', '2026-09-15', '2026-10-15'] as $index => $date) {
            $this->seedPaidClaim($organization, $shipment, $date, ($index + 1) * 100.0);
        }

        return $shipment;
    }

    /**
     * The forecast on the linear history: 600.00 for
     * December 2026 (the month after the range ends),
     * with a zero-width confidence interval because the
     * series is perfectly linear.
     */
    public function test_recovery_forecast_on_linear_history(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $this->seedLinearHistory($organization);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/recovery');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.forecast_month', '2026-12')
            ->assertJsonPath('data.forecast_amount', '600.00')
            ->assertJsonPath('data.confidence_interval.low', '600.00')
            ->assertJsonPath('data.confidence_interval.high', '600.00')
            ->assertJsonPath('data.moving_average', '500.00')
            ->assertJsonPath('data.trend_slope_per_month', 100)
            ->assertJsonPath('data.residual_stddev', 0)
            ->assertJsonPath('data.sample.months', 6)
            ->assertJsonPath('data.sample.months_with_paid', 6)
            ->assertJsonPath('data.sample.paid_claims', 6)
            ->assertJsonPath('data.sample.total_paid', '2100.00')
            ->assertJsonPath('data.training_months.0.month', '2026-05')
            ->assertJsonPath('data.training_months.0.paid_total', '100.00')
            ->assertJsonPath('data.training_months.5.month', '2026-10')
            ->assertJsonPath('data.training_months.5.paid_total', '600.00');
    }

    /**
     * The same forecast twice is the same forecast:
     * the method is deterministic on recorded data.
     */
    public function test_recovery_forecast_is_deterministic(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $this->seedLinearHistory($organization);

        $headers = $this->orgHeaders($organization);
        $firstResponse = $this->withHeaders($headers)->getJson('/api/v1/forecasting/recovery');
        $firstResponse->assertOk();
        $first = $firstResponse->json('data');
        $this->assertSame('600.00', $first['forecast_amount']);
        $second = $this->withHeaders($headers)->getJson('/api/v1/forecasting/recovery')->json('data');

        $this->assertSame($first, $second);
    }

    /**
     * An organization with almost no recorded history
     * gets an explicit insufficient-data answer, not a
     * fabricated number.
     */
    public function test_insufficient_data_when_history_is_thin(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');

        foreach (['recovery', 'leakage', 'anomalies', 'benchmarks', 'recommendations', 'accuracy'] as $endpoint) {
            $this->withHeaders($this->orgHeaders($organization))
                ->getJson('/api/v1/forecasting/'.$endpoint)
                ->assertOk()
                ->assertJsonPath('data.insufficient_data', true);
        }
    }

    /**
     * Backtesting on eight months of linear history,
     * March to October 2026, amounts 100 to 800. The
     * backtested months are August, September, and
     * October: each forecast is 100 short of the
     * recorded total, so the percent errors are 16.67,
     * 14.29, and 12.50, and the MAPE is 14.49.
     */
    public function test_accuracy_backtests_linear_history(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        foreach (['2026-03-15', '2026-04-15', '2026-05-15', '2026-06-15', '2026-07-15', '2026-08-15', '2026-09-15', '2026-10-15'] as $index => $date) {
            $this->seedPaidClaim($organization, $shipment, $date, ($index + 1) * 100.0);
        }

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/accuracy');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.mape', 14.49)
            ->assertJsonPath('data.backtests.0.month', '2026-08')
            ->assertJsonPath('data.backtests.0.forecast_amount', '500.00')
            ->assertJsonPath('data.backtests.0.actual_amount', '600.00')
            ->assertJsonPath('data.backtests.0.absolute_error', '100.00')
            ->assertJsonPath('data.backtests.0.percent_error', 16.67)
            ->assertJsonPath('data.backtests.1.month', '2026-09')
            ->assertJsonPath('data.backtests.1.forecast_amount', '600.00')
            ->assertJsonPath('data.backtests.1.actual_amount', '700.00')
            ->assertJsonPath('data.backtests.1.percent_error', 14.29)
            ->assertJsonPath('data.backtests.2.month', '2026-10')
            ->assertJsonPath('data.backtests.2.forecast_amount', '700.00')
            ->assertJsonPath('data.backtests.2.actual_amount', '800.00')
            ->assertJsonPath('data.backtests.2.percent_error', 12.5);
    }

    /**
     * Leakage: one draft past its deadline, one draft
     * with its deadline inside the next seven days, one
     * draft with no deadline that has sat for forty
     * days, and a detention share that fell from half
     * of submitted claims to none.
     */
    public function test_leakage_flags_deadlines_stuck_drafts_and_category_drop(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);
        $now = now()->toImmutable();

        $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 400.00,
            'status' => ClaimStatus::Potential,
            'submission_deadline_at' => $now->subDay(),
        ]);
        $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 300.00,
            'status' => ClaimStatus::EvidenceRequired,
            'submission_deadline_at' => $now->addDays(3),
        ]);
        $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 200.00,
            'status' => ClaimStatus::Potential,
            'created_at' => $now->subDays(40),
        ]);

        // Earlier window: six detention and four lumper
        // submitted claims, March to June 2026. Recent
        // window: six lumper submitted claims only.
        foreach (['2026-03-10', '2026-04-10', '2026-05-10', '2026-06-10'] as $date) {
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 90.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => CarbonImmutable::parse($date.' 10:00:00'),
                'created_at' => CarbonImmutable::parse($date.' 09:00:00'),
            ]);
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'lumper',
                'requested_amount' => 50.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => CarbonImmutable::parse($date.' 10:00:00'),
                'created_at' => CarbonImmutable::parse($date.' 09:00:00'),
            ]);
        }

        // Two more detention claims in the earlier window
        // to reach six, plus six lumper claims in the
        // recent window.
        foreach (['2026-03-20', '2026-04-20'] as $date) {
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 90.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => CarbonImmutable::parse($date.' 10:00:00'),
                'created_at' => CarbonImmutable::parse($date.' 09:00:00'),
            ]);
        }

        foreach (['2026-09-10', '2026-10-10', '2026-09-20', '2026-10-20', '2026-09-25', '2026-10-25'] as $date) {
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'lumper',
                'requested_amount' => 50.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => CarbonImmutable::parse($date.' 10:00:00'),
                'created_at' => CarbonImmutable::parse($date.' 09:00:00'),
            ]);
        }

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/leakage');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.flag_count', 4);

        $flags = $response->json('data.flags');
        $rules = array_column($flags, 'rule');
        $this->assertContains('deadline_expired_unsubmitted', $rules);
        $this->assertContains('deadline_approaching', $rules);
        $this->assertContains('stuck_in_draft', $rules);
        $this->assertContains('category_share_dropped', $rules);

        $categoryFlag = collect($flags)->firstWhere('rule', 'category_share_dropped');
        $this->assertSame('detention', $categoryFlag['claim_category']);
        // Six detention claims at 90.00 over nine earlier
        // months: 540 / 9 = 60.00 estimated per month.
        $this->assertSame('60.00', $categoryFlag['amount_at_risk']);
        $this->assertNotEmpty($categoryFlag['amount_at_risk_note']);

        $expired = collect($flags)->firstWhere('rule', 'deadline_expired_unsubmitted');
        $this->assertSame('400.00', $expired['amount_at_risk']);
        $this->assertSame('USD', $expired['currency']);
    }

    /**
     * Anomaly detection: nine submitted claims at 100
     * and one at 2000, spread over ten months so no
     * month spikes. The 2000 claim has a z-score of
     * 2.85 and is the only anomaly.
     */
    public function test_anomalies_flag_amount_outlier(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        foreach (['2026-01-15', '2026-02-15', '2026-03-15', '2026-04-15', '2026-05-15', '2026-06-15', '2026-07-15', '2026-08-15', '2026-09-15'] as $date) {
            $day = CarbonImmutable::parse($date.' 09:00:00');
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 100.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => $day->addDay(),
                'created_at' => $day,
            ]);
        }

        $outlierDay = CarbonImmutable::parse('2026-10-15 09:00:00');
        $outlier = $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 2000.00,
            'status' => ClaimStatus::Submitted,
            'submitted_at' => $outlierDay->addDay(),
            'created_at' => $outlierDay,
        ]);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/anomalies');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.submitted_claims', 10)
            ->assertJsonPath('data.anomaly_count', 1)
            ->assertJsonPath('data.anomalies.0.type', 'amount_outlier')
            ->assertJsonPath('data.anomalies.0.claim_id', $outlier->getKey())
            ->assertJsonPath('data.anomalies.0.value', '2000.00')
            ->assertJsonPath('data.anomalies.0.z_score', 2.85);
    }

    /**
     * Anomaly detection: nine claims submitted in a day
     * and one in thirty days. The thirty-day claim has a
     * z-score of 2.85 and is the only anomaly.
     */
    public function test_anomalies_flag_duration_outlier(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        foreach (['2026-01-15', '2026-02-15', '2026-03-15', '2026-04-15', '2026-05-15', '2026-06-15', '2026-07-15', '2026-08-15', '2026-09-15'] as $date) {
            $day = CarbonImmutable::parse($date.' 09:00:00');
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 100.00,
                'status' => ClaimStatus::Submitted,
                'submitted_at' => $day->addDay(),
                'created_at' => $day,
            ]);
        }

        $slowDay = CarbonImmutable::parse('2026-10-15 09:00:00');
        $slow = $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 100.00,
            'status' => ClaimStatus::Submitted,
            'submitted_at' => $slowDay->addDays(30),
            'created_at' => $slowDay,
        ]);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/anomalies');

        $response->assertOk()
            ->assertJsonPath('data.anomaly_count', 1)
            ->assertJsonPath('data.anomalies.0.type', 'duration_outlier')
            ->assertJsonPath('data.anomalies.0.claim_id', $slow->getKey())
            ->assertJsonPath('data.anomalies.0.z_score', 2.85);
    }

    /**
     * Trends on the linear history: every metric is
     * flat across the six months, so every direction is
     * stable and the next-month extrapolation equals
     * the last value.
     */
    public function test_trends_on_linear_history_are_stable(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $this->seedLinearHistory($organization);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/trends');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.trend.direction', 'stable')
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.trend.months_used', 6)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.trend.last_value', 100)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.trend.next_month_extrapolation', 100)
            ->assertJsonPath('data.metrics.rejection_rate.trend.direction', 'stable')
            ->assertJsonPath('data.metrics.average_payment_days.trend.direction', 'stable')
            ->assertJsonPath('data.metrics.average_payment_days.trend.last_value', 1);
    }

    /**
     * Trends with only one month of measurable values:
     * the trend is null with a reason, not a number
     * dressed up as a measurement.
     */
    public function test_trends_without_enough_months_have_no_trend(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        $this->seedPaidClaim($organization, $shipment, '2026-10-15', 500.00);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/trends');

        $response->assertOk()
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.trend', null)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.months_used', 1);
    }

    /**
     * Benchmarks: six submitted claims in August to
     * October 2026 recovered in full, six in the nine
     * months before recovered half. Recovery moves from
     * 50% to 100%, a change of +50 points, and the
     * reference ranges carry the not-industry-data note.
     */
    public function test_benchmarks_compare_current_window_with_own_history(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        foreach (['2026-08-10', '2026-08-20', '2026-09-10', '2026-09-20', '2026-10-10', '2026-10-20'] as $date) {
            $this->seedPaidClaim($organization, $shipment, $date, 100.00);
        }

        foreach (['2026-01-10', '2026-02-10', '2026-03-10', '2026-04-10', '2026-05-10', '2026-06-10'] as $date) {
            $day = CarbonImmutable::parse($date.' 09:00:00');
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 200.00,
                'accepted_amount' => 200.00,
                'recovered_amount' => 100.00,
                'status' => ClaimStatus::Paid,
                'submitted_at' => $day->addDay(),
                'approved_at' => $day->addDays(2),
                'paid_at' => $day->addDays(3),
                'created_at' => $day,
            ]);
        }

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/benchmarks');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.current_months', ['2026-08', '2026-09', '2026-10'])
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.current', 100)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.comparison', 50)
            ->assertJsonPath('data.metrics.recovery_rate_vs_requested.change_pp', 50)
            ->assertJsonPath('data.metrics.rejection_rate.current', 0)
            ->assertJsonPath('data.reference_ranges.recovery_rate_vs_requested.low', 60)
            ->assertJsonPath('data.reference_ranges.recovery_rate_vs_requested.high', 85);

        $note = $response->json('data.reference_ranges.recovery_rate_vs_requested.note');
        $this->assertStringContainsString('Not industry data', $note);
        $this->assertCount(7, $response->json('data.segments'));
    }

    /**
     * Recommendations: ten submitted claims recovered
     * at 8% with two rejected, plus one draft past its
     * deadline. Three rules fire: low recovery, high
     * rejection, and leakage at risk. The first two carry
     * high confidence on ten submitted claims; the
     * leakage one carries low confidence on one flag.
     */
    public function test_recommendations_carry_confidence_and_evidence(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $shipment = $this->createShipment($organization);

        for ($i = 0; $i < 8; $i++) {
            $day = CarbonImmutable::parse('2026-10-'.sprintf('%02d', 5 + $i).' 09:00:00');
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 100.00,
                'accepted_amount' => 100.00,
                'recovered_amount' => 10.00,
                'status' => ClaimStatus::Paid,
                'submitted_at' => $day->addDay(),
                'approved_at' => $day->addDays(2),
                'paid_at' => $day->addDays(3),
                'created_at' => $day,
            ]);
        }

        for ($i = 0; $i < 2; $i++) {
            $day = CarbonImmutable::parse('2026-10-'.sprintf('%02d', 15 + $i).' 09:00:00');
            $this->seedClaim($organization, $shipment, [
                'claim_category' => 'detention',
                'requested_amount' => 100.00,
                'status' => ClaimStatus::Rejected,
                'submitted_at' => $day->addDay(),
                'rejected_at' => $day->addDays(2),
                'created_at' => $day,
            ]);
        }

        $this->seedClaim($organization, $shipment, [
            'claim_category' => 'detention',
            'requested_amount' => 250.00,
            'status' => ClaimStatus::Potential,
            'submission_deadline_at' => now()->subDay(),
        ]);

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/recommendations');

        $response->assertOk()
            ->assertJsonPath('data.insufficient_data', false)
            ->assertJsonPath('data.recommendation_count', 3);

        $recommendations = collect($response->json('data.recommendations'))->keyBy('id');

        $this->assertSame('high', $recommendations['low_recovery_rate']['confidence']);
        $this->assertSame(8, $recommendations['low_recovery_rate']['evidence']['recovery_rate_vs_requested']);
        $this->assertSame(10, $recommendations['low_recovery_rate']['evidence']['submitted_claims']);
        $this->assertSame('high', $recommendations['high_rejection_rate']['confidence']);
        $this->assertSame(20, $recommendations['high_rejection_rate']['evidence']['rejection_rate']);
        $this->assertSame('low', $recommendations['leakage_at_risk']['confidence']);
        $this->assertStringContainsString('sample size alone', $recommendations['low_recovery_rate']['confidence_basis']);
    }

    /**
     * Gates: the Free plan is refused with 402 on every
     * forecasting endpoint, a viewer may read, and an
     * unauthenticated request is refused.
     */
    public function test_forecasting_gates(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);

        foreach (['recovery', 'leakage', 'anomalies', 'trends', 'benchmarks', 'recommendations', 'accuracy'] as $endpoint) {
            $this->withHeaders($this->orgHeaders($organization))
                ->getJson('/api/v1/forecasting/'.$endpoint)
                ->assertStatus(402);
        }

        $this->subscribe($organization, 'starter');

        [$viewer] = $this->actingAsMemberOf(OrganizationRole::Viewer, $organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/forecasting/recovery')
            ->assertOk();
    }

    /**
     * Tenant isolation: a member of another organization
     * cannot read this organization's forecast.
     */
    public function test_forecasting_is_tenant_scoped(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($organization, 'starter');
        $this->seedLinearHistory($organization);

        [$otherUser, $otherOrganization] = $this->actingAsMemberOf(OrganizationRole::Owner);
        $this->subscribe($otherOrganization, 'starter');

        $this->withHeaders($this->orgHeaders($otherOrganization))
            ->getJson('/api/v1/forecasting/recovery')
            ->assertOk()
            ->assertJsonPath('data.insufficient_data', true);
    }

    /**
     * An unauthenticated request is refused.
     */
    public function test_forecasting_requires_authentication(): void
    {
        $this->getJson('/api/v1/forecasting/recovery')
            ->assertUnauthorized();
    }
}
