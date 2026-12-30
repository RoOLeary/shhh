<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * These defaults reflect the existing website. Reading the settings
     * does not create a database record or change the page content.
     */
    public static function homepageDefaults(): array
    {
        return [
            'hero' => [
                'use_defaults' => true,
                'heading' => ['ga' => 'CUISLE NA CATHRACH', 'en' => 'THE CITY’S PULSE'],
                'subtitle' => ['ga' => '106.4FM i mBaile Átha Cliath', 'en' => 'Music, culture and conversation.'],
                'slides' => [],
            ],
            'promotion' => [
                'enabled' => true,
                'type' => 'app',
                'heading' => ['ga' => 'Raidió na Life i do phóca.', 'en' => 'Raidió na Life in your pocket.'],
                'description' => ['ga' => 'Éist linn beo nó éist linn, cibé áit a bhfuil tú.', 'en' => 'Listen live or on demand, wherever you are.'],
                'image' => '/images/app-showcase.png',
                'image_alt' => ['ga' => 'Cuid den aip Raidió na Life', 'en' => 'Raidió na Life app preview'],
                'app_store_url' => null,
                'play_store_url' => null,
                'cta_label' => ['ga' => null, 'en' => null],
                'cta_url' => null,
            ],
            'news' => [
                'enabled' => true,
                'limit' => 8,
            ],
        ];
    }

    public static function homepage(): array
    {
        $stored = static::where('key', 'homepage')->first()?->value ?? [];

        // Merge stored fields with defaults while limiting the sections
        // exposed by the public endpoint to the homepage schema.
        $defaults = static::homepageDefaults();

        foreach ($defaults as $section => $values) {
            $saved = is_array($stored[$section] ?? null) ? $stored[$section] : [];
            $defaults[$section] = array_replace_recursive(
                $values,
                array_intersect_key($saved, $values),
            );
        }

        return $defaults;
    }
}
