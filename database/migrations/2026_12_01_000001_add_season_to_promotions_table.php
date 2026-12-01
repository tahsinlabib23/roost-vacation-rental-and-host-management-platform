<?php

use Carbon\CarbonImmutable;
use App\Services\SeasonPeriodResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->string('season', 24)->nullable()->after('promotion_type');
            $table->index(['promotion_type', 'season']);
        });

        DB::table('promotions')
            ->where('promotion_type', 'seasonal')
            ->orderBy('id')
            ->eachById(function (object $promotion): void {
                $namedSeason = collect(config('promotion_seasons', []))
                    ->first(
                        fn (array $definition): bool => Str::contains(
                            Str::lower((string) $promotion->name),
                            Str::lower($definition['label']),
                        )
                    );
                $namedSeasonKey = $namedSeason === null
                    ? null
                    : collect(config('promotion_seasons', []))->search($namedSeason, true);
                $month = $promotion->starts_at
                    ? CarbonImmutable::parse($promotion->starts_at)->month
                    : 12;
                $season = $namedSeasonKey ?: match (true) {
                    $month >= 3 && $month <= 5 => 'summer',
                    $month >= 6 && $month <= 9 => 'monsoon',
                    $month >= 10 && $month <= 11 => 'autumn',
                    default => 'winter',
                };

                $period = app(SeasonPeriodResolver::class)->resolve($season);

                DB::table('promotions')->where('id', $promotion->id)->update([
                    'season' => $season,
                    'starts_at' => $period['starts_at'],
                    'ends_at' => $period['ends_at'],
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->dropIndex(['promotion_type', 'season']);
            $table->dropColumn('season');
        });
    }
};
