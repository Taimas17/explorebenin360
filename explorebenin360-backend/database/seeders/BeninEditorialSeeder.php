<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Place;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BeninEditorialSeeder extends Seeder
{
    private function degrees(array $dms): float
    {
        return round($dms[0] + $dms[1] / 60 + $dms[2] / 3600, 7);
    }

    public function run(): void
    {
        $content = require database_path('content/benin.php');
        DB::transaction(function () use ($content) {
            $source = '<p><a href="https://whc.unesco.org/fr/listesindicatives/6512/">Dossier du Bénin sur la liste indicative de l’UNESCO</a></p>';
            foreach ($content['places'] as $slug => [$title, $city, $lat, $lng, $text]) {
                Place::withTrashed()->firstOrCreate(['slug' => $slug], [
                    'title' => $title, 'city' => $city, 'type' => 'history',
                    'lat' => $this->degrees($lat), 'lng' => $this->degrees($lng),
                    'description' => '<p>'.e($text).'</p>'.$source,
                    'tags' => ['histoire', 'mémoire'], 'status' => 'draft',
                ]);
            }
            foreach ($content['articles'] as $slug => [$id, $title, $category, $excerpt, $first, $second]) {
                Article::withTrashed()->firstOrCreate(['slug' => $slug], [
                    'title' => $title, 'category' => $category, 'excerpt' => $excerpt,
                    'body' => '<p>'.e($first).'</p><p>'.e($second).'</p>'
                        .'<p><a href="https://whc.unesco.org/fr/list/'.$id.'/">Consulter la fiche du patrimoine mondial de l’UNESCO</a></p>',
                    'author_name' => 'ExploreBenin360', 'status' => 'draft',
                ]);
            }
        });
    }
}
