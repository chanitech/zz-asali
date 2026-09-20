<?php

namespace Database\Seeders;

use App\Models\AttributeValue;
use App\Models\ProductAttribute;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $attributes = [
            'Honey type' => ['Raw', 'Creamed', 'Comb', 'Infused'],
            'Floral source' => ['Wildflower', 'Acacia', 'Miombo forest', 'Sunflower', 'Citrus', 'Baobab', 'Highland'],
        ];

        foreach ($attributes as $name => $values) {
            $attribute = ProductAttribute::firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);

            foreach ($values as $i => $value) {
                AttributeValue::firstOrCreate(
                    ['attribute_id' => $attribute->id, 'slug' => str($value)->slug()->toString()],
                    ['value' => $value, 'sort_order' => $i],
                );
            }
        }
    }
}
