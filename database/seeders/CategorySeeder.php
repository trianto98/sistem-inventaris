<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => 'CAT-001',
                'name' => 'Elektronik',
                'description' => 'Peralatan elektronik seperti laptop, komputer, dan monitor.',
                'is_active' => true,
            ],
            [
                'code' => 'CAT-002',
                'name' => 'Peralatan Kantor',
                'description' => 'Peralatan pendukung kegiatan administrasi kantor.',
                'is_active' => true,
            ],
            [
                'code' => 'CAT-003',
                'name' => 'Peralatan Jaringan',
                'description' => 'Router, switch, kabel jaringan, dan perangkat jaringan lainnya.',
                'is_active' => true,
            ],
            [
                'code' => 'CAT-004',
                'name' => 'Peralatan Multimedia',
                'description' => 'Proyektor, kamera, speaker, dan perangkat multimedia.',
                'is_active' => true,
            ],
            [
                'code' => 'CAT-005',
                'name' => 'Furnitur',
                'description' => 'Meja, kursi, lemari, dan furnitur lainnya.',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['code' => $category['code']],
                $category
            );
        }
    }
}
