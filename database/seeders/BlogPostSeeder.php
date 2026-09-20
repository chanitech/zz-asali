<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::role(User::ROLE_ADMIN)->first();

        $posts = [
            [
                'title' => 'How to Tell Real Honey From Fake: What Actually Works',
                'category' => 'Honey Knowledge',
                'excerpt' => 'Most home tests for honey purity are unreliable. Here is what to look for instead.',
                'days' => 5,
                'body' => "You will find plenty of \"purity tests\" online: dropping honey in water, lighting it with a match, pressing it on paper. Honestly, none of them is conclusive. Sugar syrups are now made to fool exactly these tests, and real honey can fail them.\n\n## What to check instead\n\n**Ask where it comes from.** An honest seller can tell you the region, the season and often the apiary. If the label says only \"product of several countries\", be cautious.\n\n**Look at the ingredient list.** Real honey has one ingredient. Anything else, such as glucose, syrup or flavouring, means it is not pure.\n\n**Expect variation.** Colour, flavour and texture change from harvest to harvest. Perfectly uniform honey year-round is a sign of blending or heavy processing.\n\n**Crystallisation is a good sign.** Most raw honey crystallises sooner or later. It means the honey has not been heavily filtered or heated.\n\nThe most reliable test is laboratory analysis, which is why we publish lab results for our batches.",
            ],
            [
                'title' => 'Raw vs Processed Honey: What Is the Difference?',
                'category' => 'Honey Knowledge',
                'excerpt' => 'Raw, filtered, pasteurised: what the labels mean and why it matters for taste.',
                'days' => 12,
                'body' => "\"Raw\" is not a strictly regulated word everywhere, so it helps to know what we mean by it. To us, raw honey is honey taken from the hive, strained to remove wax and debris, and then jarred: never heated beyond hive temperature and never ultra-filtered.\n\n## Processed honey\n\nCommercial honey is often heated (pasteurised) to keep it runny and to delay crystallisation, then pushed through very fine filters. That also removes most pollen, and often a good deal of flavour.\n\n## Why we prefer raw\n\nRaw honey keeps its full aroma and its pollen, which is also how honey can be traced to a flower source and region. It is a matter of taste and traceability as much as anything else.\n\nEither way, honey is a sweetener: enjoy it in moderation.",
            ],
            [
                'title' => 'Why Honey Crystallises, and How to Make It Runny Again',
                'category' => 'Honey Knowledge',
                'excerpt' => 'Grainy honey is not spoiled honey. Here is the science and the fix.',
                'days' => 20,
                'body' => "If your honey has turned thick and grainy, nothing is wrong with it. Honey is a super-saturated solution of sugars, mostly glucose and fructose. Over time, glucose naturally forms crystals.\n\nHow fast it happens depends on the flower source (sunflower and clover crystallise fast, acacia slowly) and on storage temperature (around 14 °C is the fastest).\n\n## How to liquefy it\n\n1. Stand the sealed jar in a bowl of warm water, around 40 °C.\n2. Stir gently every ten minutes until the crystals dissolve.\n3. Do not use a microwave or boiling water: excess heat damages flavour.\n\nPrefer it creamy? Just stir it and spread it. Many people like crystallised honey best.",
            ],
            [
                'title' => 'Five Ways to Cook and Bake With Honey',
                'category' => 'Recipes',
                'excerpt' => 'From glazes to granola, our favourite everyday uses for honey in the kitchen.',
                'days' => 27,
                'body' => "Honey is more than something to stir into tea. Here are five easy ways to use it every week.\n\n1. **Sticky glaze.** Mix 3 tbsp honey with 2 tbsp soy sauce, a crushed garlic clove and a squeeze of lime. Brush over chicken wings for the last 10 minutes of roasting.\n2. **Honey granola.** Toss oats and nuts with honey and a little oil, then bake at 150 °C, stirring twice, until golden.\n3. **Salad dressing.** Whisk 1 tbsp honey with 3 tbsp olive oil, 1 tbsp lemon juice and a pinch of salt.\n4. **Swap for sugar in baking.** Use about three-quarters as much honey as sugar, reduce other liquid slightly and lower the oven by 15 °C.\n5. **Cheese board.** A slab of honeycomb next to a sharp cheese is hard to beat.",
            ],
            [
                'title' => 'A Day at the Apiary: How We Harvest Our Honey',
                'category' => 'Behind the Hive',
                'excerpt' => 'Follow our beekeepers from smoke and hive tool to the jar on your shelf.',
                'days' => 35,
                'body' => "Harvest days start early, while the bees are calm. Our beekeepers light a smoker and puff gently at the hive entrance, which masks the alarm scent bees release and keeps them settled.\n\n## 1. Choose the frames\n\nWe only take frames where the honey is capped: sealed with wax, which means the bees have judged it ripe. We always leave enough honey for the colony.\n\n## 2. Uncap and extract\n\nThe wax cappings are sliced off and the frames are spun in an extractor. The honey flows out and the wax comb stays intact, so the bees can refill it.\n\n## 3. Strain and rest\n\nThe honey is strained once through cloth and left to settle for a couple of days so air bubbles rise.\n\n## 4. Jar and label\n\nFinally we jar it by hand and label each batch with its apiary and harvest date.",
            ],
            [
                'title' => 'Getting Started With a Top-Bar Hive',
                'category' => 'Beekeeping',
                'excerpt' => 'A beginner-friendly look at the top-bar hive and what you need to start.',
                'days' => 48,
                'body' => "Top-bar hives are popular with new beekeepers because they are affordable, need no heavy lifting and let bees build natural comb.\n\n## What you need\n\n- A top-bar hive with 25–30 bars\n- A veil, gloves and a smoker\n- A hive tool\n- A colony: a swarm or a nucleus from a local beekeeper\n\n## First steps\n\nPlace the hive in a spot with morning sun, some shade in the afternoon and a source of water nearby. Face the entrance away from prevailing winds. Inspect gently every one to two weeks and never take all the honey.\n\nJoin a local beekeepers association: the best teacher is a neighbour who keeps bees.",
            ],
        ];

        foreach ($posts as $data) {
            BlogPost::firstOrCreate(
                ['slug' => str($data['title'])->slug()->toString()],
                [
                    'author_id' => $author?->id,
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'excerpt' => $data['excerpt'],
                    'body' => $data['body'],
                    'is_published' => true,
                    'published_at' => now()->subDays($data['days']),
                ],
            );
        }
    }
}
