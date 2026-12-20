<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            ['name' => 'রাহিম উদ্দিন', 'role' => 'Landlord', 'rating' => 5, 'text' => 'আমার ফ্ল্যাট খুব দ্রুত ভাড়া হয়েছে। ছবি ও বিবরণ আপলোড করা সহজ ছিল এবং দ্রুত সাড়া পেয়েছি।', 'sort_order' => 1],
            ['name' => 'ফাতেমা বেগম', 'role' => 'Tenant', 'rating' => 5, 'text' => 'পছন্দের এলাকায় বাসা খুঁজতে গিয়ে অনেক ভালো অপশন পেয়েছি। যাচাই করা তথ্য থাকায় সিদ্ধান্ত নেওয়া সহজ হয়েছে।', 'sort_order' => 2],
            ['name' => 'তানভীর হাসান', 'role' => 'User', 'rating' => 5, 'text' => 'ওয়েবসাইটটি ব্যবহার করা খুবই সহজ। পছন্দের বাসা দ্রুত খুঁজে পেয়েছি এবং মালিকের সাথে যোগাযোগ করেছি।', 'sort_order' => 3],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(
                ['name' => $testimonial['name'], 'sort_order' => $testimonial['sort_order']],
                $testimonial + ['is_published' => true]
            );
        }
    }
}
