<?php

namespace Database\Seeders;

use App\Models\Place;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AttractionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $attractions = [
            [
                'name' => 'PETRONAS Twin Towers',
                'category' => 'Architecture & City Views',
                'area' => 'Kuala Lumpur City Centre',
                'address' => 'Lower Ground, Concourse Level, PETRONAS Twin Towers, Kuala Lumpur City Centre, 50088 Kuala Lumpur, Malaysia',
                'description' => 'An 88-storey pair of linked skyscrapers at KLCC, known for its Skybridge and observation deck. Visits are timed, so check the official website for current tickets and opening arrangements.',
                'image_path' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Petronas_twin_towers.jpg?width=1600',
                'photo_gallery' => [
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Petronas_twin_towers.jpg?width=1600',
                        'alt' => 'The PETRONAS Twin Towers viewed from below in Kuala Lumpur',
                        'credit' => 'Honzasoukup',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Petronas_twin_towers.jpg',
                        'license' => 'CC BY 3.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/3.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Petronas_Twin-Towers,_Kuala_Lumpur.jpg?width=1200',
                        'alt' => 'A street-level view of the PETRONAS Twin Towers in Kuala Lumpur',
                        'credit' => 'Slyronit',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Petronas_Twin-Towers,_Kuala_Lumpur.jpg',
                        'license' => 'CC BY-SA 4.0',
                        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Petronas_Twin_Towers,_Malaysia,_Kuala_Lumpur.jpg?width=1200',
                        'alt' => 'The PETRONAS Twin Towers illuminated at night',
                        'credit' => 'flydime',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Petronas_Twin_Towers,_Malaysia,_Kuala_Lumpur.jpg',
                        'license' => 'CC BY 3.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/3.0/deed.en',
                    ],
                ],
                'official_website' => 'https://www.petronastwintowers.com.my/',
                'official_website_label' => 'Official website',
                'wikipedia_url' => 'https://en.wikipedia.org/wiki/Petronas_Towers',
                'tripadvisor_url' => 'https://www.tripadvisor.com.my/Attraction_Review-g298570-d317521-Reviews-Petronas_Twin_Towers-Kuala_Lumpur_Wilayah_Persekutuan.html',
                'rating' => 4.4,
                'review_count' => 30779,
                'price_level' => 2,
                'tags' => ['architecture', 'city views', 'culture', 'family', 'photography'],
                'latitude' => 3.1578,
                'longitude' => 101.7117,
            ],
            [
                'name' => 'Batu Caves',
                'category' => 'Culture & Heritage',
                'area' => 'Gombak, Selangor',
                'address' => 'Batu Caves, 68100 Batu Caves, Selangor, Malaysia',
                'description' => 'A limestone cave and Hindu temple complex in Gombak, centred on Temple Cave and its 272-step staircase. It is an active place of worship and a major Thaipusam pilgrimage site; dress respectfully and check visitor guidance before travelling.',
                'image_path' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Batu_Caves-1.jpg?width=1600',
                'photo_gallery' => [
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Batu_Caves-1.jpg?width=1600',
                        'alt' => 'The staircase leading to Temple Cave at Batu Caves',
                        'credit' => 'Taha Tahir',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Batu_Caves-1.jpg',
                        'license' => 'CC BY-SA 3.0',
                        'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Batu_Caves_(18355395004).jpg?width=1200',
                        'alt' => 'The Batu Caves temple complex in Gombak',
                        'credit' => 'Jorge Láscar',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Batu_Caves_(18355395004).jpg',
                        'license' => 'CC BY 2.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/2.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Batu_Caves_(18973840532).jpg?width=1200',
                        'alt' => 'Visitors climbing the colourful stairway at Batu Caves',
                        'credit' => 'Jorge Láscar',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Batu_Caves_(18973840532).jpg',
                        'license' => 'CC BY 2.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/2.0/deed.en',
                    ],
                ],
                'official_website' => 'https://www.malaysia.travel/explore/batu-caves',
                'official_website_label' => 'Official tourism guide',
                'wikipedia_url' => 'https://en.wikipedia.org/wiki/Batu_Caves',
                'tripadvisor_url' => 'https://www.tripadvisor.com.my/Attraction_Review-g3198092-d317520-Reviews-Batu_Caves-Batu_Caves_Selangor.html',
                'rating' => 4.0,
                'review_count' => 14174,
                'price_level' => 1,
                'tags' => ['culture', 'temple', 'outdoor', 'photography'],
                'latitude' => 3.2374,
                'longitude' => 101.6839,
            ],
            [
                'name' => 'Kuala Lumpur Tower',
                'category' => 'Architecture & City Views',
                'area' => 'Bukit Nanas, Kuala Lumpur',
                'address' => '2 Jalan Punchak, Off Jalan P. Ramlee, 50250 Kuala Lumpur, Malaysia',
                'description' => 'A 421-metre telecommunications tower on Bukit Nanas with city-view experiences including an observation deck and Sky Terrace. Check the official website for current ticket options and visiting arrangements.',
                'image_path' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Kuala_Lumpur_Tower.JPG?width=1600',
                'photo_gallery' => [
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Kuala_Lumpur_Tower.JPG?width=1600',
                        'alt' => 'Kuala Lumpur Tower rising above the surrounding city',
                        'credit' => 'EurovisionNim',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Kuala_Lumpur_Tower.JPG',
                        'license' => 'CC BY-SA 4.0',
                        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Menara_Kuala_Lumpur_(Kuala_Lumpur_Tower)_(18972745702).jpg?width=1200',
                        'alt' => 'Kuala Lumpur Tower seen from the city below',
                        'credit' => 'Jorge Láscar',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Menara_Kuala_Lumpur_(Kuala_Lumpur_Tower)_(18972745702).jpg',
                        'license' => 'CC BY 2.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/2.0/deed.en',
                    ],
                    [
                        'url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Kuala_Lumpur,_Malaysia,_City_view_from_KL_Tower.jpg?width=1200',
                        'alt' => 'A panoramic Kuala Lumpur skyline view from KL Tower',
                        'credit' => 'Vyacheslav Argenberg',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Kuala_Lumpur,_Malaysia,_City_view_from_KL_Tower.jpg',
                        'license' => 'CC BY 4.0',
                        'license_url' => 'https://creativecommons.org/licenses/by/4.0/deed.en',
                    ],
                ],
                'official_website' => 'https://kltower.com/',
                'official_website_label' => 'Official website',
                'wikipedia_url' => 'https://en.wikipedia.org/wiki/Kuala_Lumpur_Tower',
                'tripadvisor_url' => 'https://www.tripadvisor.com.my/Attraction_Review-g298570-d454880-Reviews-KL_Tower-Kuala_Lumpur_Wilayah_Persekutuan.html',
                'rating' => 4.1,
                'review_count' => 8828,
                'price_level' => 2,
                'tags' => ['architecture', 'city views', 'family', 'photography'],
                'latitude' => 3.1528,
                'longitude' => 101.7038,
            ],
        ];

        foreach ($attractions as $attraction) {
            $slug = Str::slug($attraction['name']);

            Place::updateOrCreate(['slug' => $slug], $attraction + [
                'type' => 'attraction',
                'slug' => $slug,
            ]);
        }
    }
}
