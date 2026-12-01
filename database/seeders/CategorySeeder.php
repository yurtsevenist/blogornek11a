<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            'İyi Yaşam', 'Kişisel Gelişim', 'Yaratıcılık', 'Kitaplar', 'Şehir Yaşamı',
            'Doğa', 'Öğrenme', 'Günlük Yaşam', 'Teknoloji', 'Seyahat',
            'Yemek', 'Sağlık', 'Kültür', 'Sinema', 'Tarih',
            'Bilim', 'İş Dünyası', 'İlişkiler', 'Sürdürülebilirlik', 'Dijital Denge',
        ];

        foreach ($categories as $name) {
            $slug = Str::slug($name);
            Category::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }
    }
}
