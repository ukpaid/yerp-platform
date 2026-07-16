<?php

namespace Database\Seeders;

use App\Models\Lga;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NigeriaLocationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/NG_LGAS_774.csv');

        if (! file_exists($path)) {
            throw new \Exception("CSV file not found: {$path}");
        }

        DB::transaction(function () use ($path) {
            $handle = fopen($path, 'r');

            // Skip header row
            fgetcsv($handle);

            while (($row = fgetcsv($handle)) !== false) {
                $stateName = $this->cleanName($row[1] ?? null);
                $lgaName = $this->cleanName($row[2] ?? null);

                if (! $stateName || ! $lgaName) {
                    continue;
                }

                $state = State::firstOrCreate([
                    'name' => $stateName,
                ]);

                Lga::firstOrCreate([
                    'state_id' => $state->id,
                    'name' => $lgaName,
                ]);
            }

            fclose($handle);
        });
    }

    private function cleanName(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $value = trim(preg_replace('/\s+/', ' ', $value));
        $value = Str::title(Str::lower($value));

        return str_replace('Fct', 'FCT', $value);
    }
}
