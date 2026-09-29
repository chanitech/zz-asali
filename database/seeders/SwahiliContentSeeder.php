<?php

namespace Database\Seeders;

use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Kiswahili copy for the seeded catalogue and pages. Only fills what is missing, so running it
 * again never overwrites translations an admin has written or edited.
 */
class SwahiliContentSeeder extends Seeder
{
    private const HONEY_NUTRITION = 'Kiasi cha kawaida kwa g 100: nishati takriban kcal 304, wanga takriban g 82 (sukari takriban g 80), mafuta g 0, protini chini ya g 1. Ni bidhaa ya asili: viwango hubadilika kila mavuno.';

    private const HONEY_USAGE = 'Hifadhi mahali pakavu penye ubaridi, mfuniko ukiwa umefungwa; usiweke kwenye jokofu. Asali kuganda ni jambo la kawaida na haimaanishi imeharibika: weka chupa kwenye maji ya uvuguvugu (chini ya 40 °C) ili iyeyuke tena. Haifai kwa watoto wachanga chini ya miezi 12.';

    public function run(): void
    {
        $this->fill(Category::query(), 'slug', $this->categories());
        $this->fill(ProductAttribute::query(), 'slug', [
            'honey-type' => ['name' => 'Aina ya asali'],
            'floral-source' => ['name' => 'Chanzo cha maua'],
        ]);
        $this->fill(AttributeValue::query(), 'slug', $this->attributeValues());
        $this->fill(Product::query()->withTrashed(), 'slug', $this->products());
        $this->fill(ProductVariant::query()->withTrashed(), 'label', $this->variantLabels());
        $this->fill(Page::query(), 'slug', $this->pages());
        $this->fill(Banner::query(), 'title', $this->banners());
        $this->fill(Testimonial::query(), 'name', $this->testimonials());
        $this->fill(ShippingZone::query(), 'name', ['Rest of Tanzania' => ['name' => 'Mikoa mingine ya Tanzania']]);
        $this->fill(ShippingMethod::query(), 'name', $this->shippingMethods());
    }

    /**
     * Adds Kiswahili for fields that have English text and no Kiswahili yet.
     *
     * @param  array<string, array<string, string>>  $copy  lookup value => Kiswahili fields
     */
    private function fill(Builder $query, string $column, array $copy): void
    {
        $query->whereIn($column, array_keys($copy))->get()->each(function (Model $record) use ($column, $copy) {
            $existing = (array) ($record->translations['sw'] ?? []);
            $wanted = array_filter($copy[$record->{$column}], fn ($value, $field) => filled($record->getAttribute($field)), ARRAY_FILTER_USE_BOTH);
            $missing = array_diff_key($wanted, array_filter($existing, fn ($value) => filled($value)));

            if ($missing !== []) {
                $record->setTranslations('sw', [...$existing, ...$missing])->saveQuietly();
            }
        });
    }

    /** @return array<string, array<string, string>> */
    private function categories(): array
    {
        return [
            'raw-honey' => ['name' => 'Asali Mbichi', 'description' => 'Asali isiyochujwa wala kupashwa moto, kutoka chanzo kimoja cha maua: maua ya porini, mikakaya, msitu, alizeti, machungwa na mengineyo.'],
            'honeycomb-and-comb-honey' => ['name' => 'Masega ya Asali', 'description' => 'Asali kama walivyoitengeneza nyuki, bado ikiwa imefungwa ndani ya sega.'],
            'infused-and-flavoured-honey' => ['name' => 'Asali Iliyochanganywa na Viungo', 'description' => 'Asali mbichi iliyochanganywa na tangawizi, mdalasini, limau, kitunguu saumu na mlonge.'],
            'bee-products' => ['name' => 'Mazao ya Nyuki', 'description' => 'Propolisi, maziwa ya malkia, chavua ya nyuki na nta safi kutoka mizinga yetu.'],
            'honey-based-products' => ['name' => 'Bidhaa za Asali', 'description' => 'Sabuni, mafuta ya midomo, krimu ya ngozi, mishumaa, siki ya asali, chai na pipi zilizotengenezwa kwa asali na nta yetu.'],
            'gift-sets-and-hampers' => ['name' => 'Zawadi na Vikapu', 'description' => 'Seti za asali zilizo tayari kutolewa kama zawadi, zimefungwa kwa uzuri.'],
            'wholesale-and-bulk' => ['name' => 'Jumla na kwa Wingi', 'description' => 'Ndoo na mapipa kwa maduka, migahawa, hoteli na viwanda.'],
            'beekeeping-supplies' => ['name' => 'Vifaa vya Ufugaji Nyuki', 'description' => 'Mizinga, vifukizo, mavazi ya kujikinga na zana kwa wafugaji nyuki.'],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function attributeValues(): array
    {
        return [
            'raw' => ['value' => 'Mbichi'],
            'creamed' => ['value' => 'Laini'],
            'comb' => ['value' => 'Sega'],
            'infused' => ['value' => 'Yenye viungo'],
            'wildflower' => ['value' => 'Maua ya porini'],
            'acacia' => ['value' => 'Mikakaya'],
            'miombo-forest' => ['value' => 'Msitu wa miombo'],
            'sunflower' => ['value' => 'Alizeti'],
            'citrus' => ['value' => 'Machungwa na malimau'],
            'baobab' => ['value' => 'Mbuyu'],
            'highland' => ['value' => 'Nyanda za juu'],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function variantLabels(): array
    {
        return [
            'Hamper' => ['label' => 'Kikapu'],
            'Premium hamper' => ['label' => 'Kikapu maalum'],
            'Set of 3' => ['label' => 'Seti ya 3'],
            '20 L bucket' => ['label' => 'Ndoo ya lita 20'],
            '200 L drum' => ['label' => 'Pipa la lita 200'],
            '3-bar pack' => ['label' => 'Pakiti ya vipande 3'],
            '3-pack' => ['label' => 'Pakiti ya 3'],
            '20 sachets' => ['label' => 'Mifuko 20'],
            '50 sachets' => ['label' => 'Mifuko 50'],
            'Small' => ['label' => 'Ndogo'],
            'Large' => ['label' => 'Kubwa'],
            'Standard' => ['label' => 'Kawaida'],
            'Assembled' => ['label' => 'Iliyounganishwa'],
            'Flat-pack' => ['label' => 'Vipande vya kuunganisha'],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function products(): array
    {
        $honey = ['nutrition' => self::HONEY_NUTRITION, 'usage_instructions' => self::HONEY_USAGE];

        return [
            'tabora-forest-honey' => [...$honey,
                'name' => 'Asali ya Msitu wa Tabora',
                'short_description' => 'Asali nzito ya msitu wa miombo, yenye rangi nyeusi na ladha tamu ya kipekee.',
                'description' => "Asali yetu inayopendwa zaidi. Nyuki hutafuta chakula kwenye maua ya msitu wa miombo karibu na Tabora, na matokeo yake ni asali ya rangi ya kahawia iliyokolea, yenye ladha nzito inayodumu kinywani.\n\nHuvunwa kutoka mizinga ya kienyeji na ya kisasa, huchujwa mara moja kwa kitambaa na kujazwa ndani ya siku chache. Hakuna kilichoongezwa, hakuna kilichopunguzwa.",
                'tasting_notes' => 'Ladha ya kimea na matunda yaliyokaushwa, inayodumu kwa joto kinywani.',
            ],
            'wildflower-raw-honey' => [...$honey,
                'name' => 'Asali ya Maua Asili',
                'short_description' => 'Asali mbichi isiyopitishwa moto kutoka misitu ya Tanzania: ya dhahabu, yenye ladha ya kipekee, haijachanganywa na sukari.',
                'description' => "Asali yetu ni asali mbichi (isiyopitishwa moto) kutoka misitu safi ya Tanzania. Haijachanganywa na sukari wala kemikali zozote.\n\nHii ndiyo asali halisi, yenye ladha ya kipekee na rangi ya dhahabu. Tunaichukua kutoka kwa wafugaji nyuki wa kienyeji kwa njia safi na salama ili kuhakikisha ubora wa hali ya juu.",
                'tasting_notes' => 'Rangi ya dhahabu, yenye ladha ya kipekee ya maua asilia.',
            ],
            'acacia-honey' => [...$honey,
                'name' => 'Asali ya Mikakaya',
                'short_description' => 'Asali nyepesi na angavu inayobaki majimaji kwa muda mrefu bila kuzidi ladha.',
                'description' => "Nyeupe kiasi na laini, asali ya mikakaya huchelewa kuganda, hivyo hubaki rahisi kumimina kwa miezi kadhaa. Inapendwa sana kwenye chai, mtindi na jibini.\n\nHukusanywa kutoka mikakaya ya uwanda wa Dodoma katika kipindi kifupi cha kuchanua.",
                'tasting_notes' => 'Vanila laini na harufu ya maua, nyororo sana.',
            ],
            'sunflower-honey' => [...$honey,
                'name' => 'Asali ya Alizeti',
                'short_description' => 'Asali ya njano angavu inayoganda na kuwa laini kama krimu.',
                'description' => "Huvunwa kutoka mashamba ya alizeti ya Singida. Asali hii ina rangi ya njano kama jua na huganda kiasili kuwa chembechembe laini zinazopakika.\n\nNi laini na tamu kama siagi, asali mbichi nzuri kwa anayeanza kuonja asali halisi.",
                'tasting_notes' => 'Kama siagi, laini, yenye uchachu kidogo.',
            ],
            'citrus-blossom-honey' => [...$honey,
                'name' => 'Asali ya Maua ya Machungwa',
                'short_description' => 'Asali ya kahawia hafifu yenye harufu mpya ya maua ya machungwa.',
                'description' => "Mashamba ya machungwa na malimau karibu na Tanga yanapochanua, nyuki wetu huanza kazi. Asali hii ni ya kahawia hafifu yenye harufu isiyokosewa ya maua ya machungwa.\n\nNzuri juu ya chapati za maji, kwenye saladi, na kwenye maji ya moto na limau.",
                'tasting_notes' => 'Maua ya machungwa, ganda la limau, utamu wa wastani.',
            ],
            'baobab-blossom-honey' => [...$honey,
                'name' => 'Asali ya Maua ya Mbuyu',
                'short_description' => 'Asali adimu yenye ladha ya udongo, kutoka kwa nyuki wanaotafuta maua ya mbuyu.',
                'description' => "Mibuyu huchanua kwa muda mfupi tu kila mwaka, na usiku pekee. Mizinga yetu karibu na Lindi hunasa kipindi hicho kifupi, ikitoa asali chache yenye ladha ya kipekee.\n\nHutolewa kwa kiasi kidogo tu: ikiisha, imeisha hadi msimu ujao.",
                'tasting_notes' => 'Karameli ya udongo yenye uchachu kidogo.',
            ],
            'kilimanjaro-highland-honey' => [...$honey,
                'name' => 'Asali ya Nyanda za Juu za Kilimanjaro',
                'short_description' => 'Asali ya hali ya hewa ya baridi kutoka mizinga ya miteremko ya Kilimanjaro.',
                'description' => "Mizinga iliyowekwa kati ya mashamba ya kahawa na ukingo wa msitu wa mlimani hukusanya maua na mimea mbalimbali ya nyanda za juu.\n\nHali ya baridi hufanya asali hii iive taratibu na kuwa na harufu nzuri ya mimea.",
                'tasting_notes' => 'Ya mimea, baridi na tamu, kama chai nzuri.',
            ],
            'creamed-wildflower-honey' => [...$honey,
                'name' => 'Asali Laini ya Maua ya Porini',
                'short_description' => 'Imepigwa hadi kuwa laini na kupakika, haidondoki.',
                'description' => "Asali yetu ya maua ya porini, iliyopigwa taratibu hadi kuganda kuwa krimu laini. Inapakika kama siagi na inabaki pale unapoiweka.\n\nHaina viongezeo: ulaini wake unatokana na kuganda kwa asili kunakodhibitiwa.",
                'tasting_notes' => 'Tamu, laini kama pipi ya maziwa.',
            ],
            'whole-honeycomb-slab' => [...$honey,
                'name' => 'Sega Zima la Asali',
                'short_description' => 'Asali kama walivyoitengeneza nyuki, bado ikiwa imefungwa ndani ya sega.',
                'description' => "Kipande cha sega la asali ya maua ya porini: nta, asali na vyote. Kula kama lilivyo, paka kwenye mkate wa moto, au weka kwenye sahani ya jibini.\n\nNta ya juu inaliwa na ni ya asili kabisa.",
                'tasting_notes' => 'Asali safi yenye utafunaji laini wa nta.',
            ],
            'comb-in-honey-jar' => [...$honey,
                'name' => 'Sega Ndani ya Chupa ya Asali',
                'short_description' => 'Kipande cha sega kinachoelea ndani ya asali ya dhahabu ya maua ya porini.',
                'description' => "Bora ya pande zote mbili: kipande kikubwa cha sega ndani ya chupa ya asali mbichi, ili umimine kidogo na utafune kidogo.\n\nNi zawadi ya kuvutia.",
                'tasting_notes' => 'Tamu, ya maua, yenye kitafunio cha nta.',
            ],
            'acacia-honeycomb-square' => [...$honey,
                'name' => 'Kipande cha Sega la Mikakaya',
                'short_description' => 'Kipande laini cha sega la mikakaya, kila kimoja ndani ya boksi lake.',
                'description' => "Asali laini ya mikakaya ndani ya sega jembamba na laini. Kila kipande hukatwa kwa mkono na kufungwa kwenye boksi kukilinda.\n\nKinafaa kuliwa ndani ya wiki chache ili sega libaki laini zaidi.",
                'tasting_notes' => 'Vanila nyepesi na maua, sega laini sana.',
            ],
            'ginger-infused-honey' => [...$honey,
                'name' => 'Asali ya Tangawizi',
                'short_description' => 'Asali mbichi ya maua ya porini iliyochanganywa na tangawizi mbichi.',
                'description' => "Vipande vya tangawizi mbichi vilivyolowekwa kwenye asali mbichi hadi vikawa kitu kimoja. Inapasha joto, ina uchachu mzuri, na inafaa kwenye kikombe cha maji ya moto na limau.\n\nPia ni nzuri sana kwenye kuku wa kuchoma na mapishi ya kukaanga.",
                'tasting_notes' => 'Tangawizi ya joto na pilipili juu ya utamu wa maua.',
            ],
            'cinnamon-infused-honey' => [...$honey,
                'name' => 'Asali ya Mdalasini',
                'short_description' => 'Asali mbichi iliyolowekwa taratibu na mdalasini wa Zanzibar.',
                'description' => "Magome ya mdalasini yaliyolowekwa kwenye asali mbichi ya maua ya porini kwa wiki mbili. Tamu, yenye viungo na harufu nzuri.\n\nKoroga kwenye uji, mwagia juu ya matunda ya kuoka, au weka kwenye maziwa ya moto.",
                'tasting_notes' => 'Mdalasini mtamu, wa joto na wa kufariji.',
            ],
            'lemon-zest-honey' => [...$honey,
                'name' => 'Asali ya Ganda la Limau',
                'short_description' => 'Asali mbichi iliyoangazwa na ganda la limau lililokaushwa juani.',
                'description' => "Asali ya maua ya machungwa iliyoongezwa ganda la malimau yanayolimwa hapa nchini. Chachu, tamu na inaburudisha sana.\n\nNzuri kwenye chai baridi, saladi na kuloweka samaki.",
                'tasting_notes' => 'Ganda angavu la limau juu ya asali laini.',
            ],
            'garlic-infused-honey' => [...$honey,
                'name' => 'Asali ya Kitunguu Saumu',
                'short_description' => 'Asali tamu yenye ladha ya chakula, kwa kuloweka nyama na saladi.',
                'description' => "Punje nzima za kitunguu saumu zilizochachushwa taratibu ndani ya asali mbichi. Kitunguu hulainika na kuwa na ladha tamu inayofaa sana kwenye mapishi.\n\nPaka kwenye mboga za kuoka au tumia kwenye mabawa ya kuku.",
                'tasting_notes' => 'Kitunguu saumu kilichochomwa, kinaisha kwa utamu.',
            ],
            'moringa-honey' => [...$honey,
                'name' => 'Asali ya Mlonge',
                'short_description' => 'Asali mbichi iliyochanganywa na unga laini wa majani ya mlonge.',
                'description' => "Mlonge hustawi karibu kila mahali hapa, na majani yake hutoa unga laini wa kijani. Tunauchanganya na asali mbichi kupata kipaku chenye ladha ya asili na nguvu.\n\nJaribu kwenye sharubati ya matunda au juu ya mkate.",
                'tasting_notes' => 'Ya kijani, ya udongo na kama nyasi kidogo juu ya asali tamu.',
            ],
            'propolis-tincture' => [
                'name' => 'Kimiminika cha Propolisi',
                'short_description' => 'Dondoo ya propolisi isiyo na pombe, ndani ya chupa ya kioo yenye kidondoshi.',
                'description' => "Propolisi ni utomvu ambao nyuki hukusanya kutoka kwenye miti na kuutumia kuziba mzinga wao. Tunaukamua kuwa kimiminika kizito kisicho na pombe.\n\nHuuzwa kama zao la asili la mzinga. Si dawa: muulize daktari wako kabla ya kutumia kama una ujauzito, mzio wa mazao ya nyuki au unatumia dawa.",
                'usage_instructions' => 'Tikisa vizuri. Tumia kama ilivyoelekezwa kwenye lebo. Hifadhi mahali penye ubaridi na giza. Usitumie kama una mzio wa mazao ya nyuki.',
            ],
            'fresh-royal-jelly' => [
                'name' => 'Maziwa Mabichi ya Malkia',
                'short_description' => 'Maziwa mabichi ya malkia, huvunwa kwa kiasi kidogo na kusafirishwa yakiwa baridi.',
                'description' => "Maziwa ya malkia ni majimaji meupe ambayo nyuki wauguzi humlisha malkia wao. Huvunwa kwa mkono kwa kiasi kidogo sana, ndiyo maana ni ya thamani.\n\nHuletwa yakiwa baridi na yanafaa kuhifadhiwa kwenye jokofu.",
                'usage_instructions' => 'Hifadhi kwenye jokofu (2–5 °C) na tumia ndani ya miezi 3 baada ya kufungua. Usitumie kama una mzio wa mazao ya nyuki.',
            ],
            'bee-pollen-granules' => [
                'name' => 'Chavua ya Nyuki',
                'short_description' => 'Chembechembe za chavua zenye rangi, hukusanywa mbichi mlangoni mwa mzinga.',
                'description' => "Nyuki hufunga chavua kuwa vidonge vidogo miguuni mwao, na mitego yetu ya chavua hukusanya sehemu yake kwa upole. Chembechembe hukaushwa kwa joto dogo na kujazwa kwenye chupa.\n\nNyunyiza kwenye mtindi, uji wa shayiri, sharubati ya matunda au saladi.",
                'usage_instructions' => 'Hifadhi mahali pakavu penye ubaridi. Anza na kiasi kidogo. Usitumie kama una mzio wa chavua au mazao ya nyuki.',
            ],
            'pure-beeswax-block' => [
                'name' => 'Kipande cha Nta Safi ya Nyuki',
                'short_description' => 'Nta ya nyuki iliyochujwa na isiyopaushwa kwa mishumaa, mafuta na rangi za kung’arisha.',
                'description' => "Imeyeyushwa, kuchujwa na kumiminwa kwenye vipande safi. Haijapaushwa wala kuongezwa manukato, ina harufu laini ya asali ya nta halisi.\n\nNzuri kwa kutengeneza mishumaa yako, mafuta ya midomo, vifungashio vya chakula na dawa ya kung’arisha mbao.",
                'usage_instructions' => 'Yeyusha taratibu kwa chungu cha maji mawili. Usiipashe moto moja kwa moja.',
            ],
            'honey-oat-soap' => [
                'name' => 'Sabuni ya Asali na Shayiri',
                'short_description' => 'Sabuni laini ya mkono yenye asali mbichi na shayiri iliyosagwa.',
                'description' => "Sabuni iliyotengenezwa bila joto kwa asali mbichi, shayiri iliyosagwa na siagi ya shea. Inatoa povu laini na kuacha ngozi safi bila kukauka.\n\nKila kipande hukatwa na kuachwa kukomaa kwa mkono kwa wiki nne.",
                'usage_instructions' => 'Kwa matumizi ya nje. Acha sabuni ikauke kati ya matumizi ili idumu zaidi.',
            ],
            'beeswax-lip-balm' => [
                'name' => 'Mafuta ya Midomo ya Nta ya Nyuki',
                'short_description' => 'Mafuta ya midomo yanayotuliza, ya nta ya nyuki, asali na siagi ya shea.',
                'description' => "Viambato vitatu rahisi ndani ya kijiti cha mfukoni: nta ya nyuki, siagi ya shea na asali kidogo. Hayana mafuta ya petroli wala manukato ya kutengenezwa.\n\nLaini, yanang’aa na yanadumu.",
                'usage_instructions' => 'Paka kadiri unavyohitaji. Kwa matumizi ya nje tu.',
            ],
            'honey-shea-skin-cream' => [
                'name' => 'Krimu ya Ngozi ya Asali na Shea',
                'short_description' => 'Krimu nzito ya kila siku yenye asali, siagi ya shea na nta ya nyuki.',
                'description' => "Krimu nzito ya kufariji kwa mikono, viwiko na ngozi kavu. Asali na nta huhifadhi unyevu; siagi ya shea hulainisha.\n\nHutengenezwa kwa kiasi kidogo bila parabeni.",
                'usage_instructions' => 'Paka kwenye ngozi safi na kavu. Kwa matumizi ya nje. Jaribu kwanza sehemu ndogo kama una ngozi nyeti.',
            ],
            'beeswax-pillar-candle' => [
                'name' => 'Mshumaa wa Nta ya Nyuki',
                'short_description' => 'Mshumaa wa nta uliomiminwa kwa mkono, unaowaka safi kwa harufu hafifu ya asali.',
                'description' => "Mishumaa ya nta safi ya nyuki huwaka muda mrefu na safi kuliko ya mafuta ya taa, kwa harufu laini ya asali na mwali thabiti.\n\nImemiminwa kwa mkono kuzunguka utambi wa pamba.",
                'usage_instructions' => 'Kata utambi hadi mm 5 kabla ya kila kuwasha. Usiache mshumaa ukiwaka bila uangalizi.',
            ],
            'raw-honey-vinegar' => [
                'name' => 'Siki ya Asali Mbichi',
                'short_description' => 'Siki chachu na laini iliyochachushwa kutoka asali mbichi.',
                'description' => "Asali mbichi iliyochanganywa na maji, kuchachushwa na kuachwa kukomaa hadi kuwa siki laini yenye utamu kidogo. Laini kuliko siki ya divai, yenye harufu ya maua.\n\nNzuri kwenye saladi, kuloweka nyama na vinywaji.",
                'usage_instructions' => 'Tikisa taratibu. Weka kwenye jokofu baada ya kufungua. Uwingu wa "mama" ni wa asili.',
            ],
            'ginger-lemongrass-honey-tea' => [
                'name' => 'Chai ya Tangawizi na Mchaichai kwa Asali',
                'short_description' => 'Mifuko ya chai isiyo na kafeini, iliyotiwa utamu kidogo wa asali iliyokaushwa.',
                'description' => "Tangawizi nzima, mchaichai na asali kidogo iliyokaushwa ndani ya mifuko isiyopaushwa. Ya joto, yenye harufu ya limau na inafariji.\n\nInakuwa tayari ndani ya dakika tano.",
                'usage_instructions' => 'Loweka mfuko mmoja kwenye maji ya moto kwa dakika 5.',
            ],
            'honey-drops' => [
                'name' => 'Pipi za Asali',
                'short_description' => 'Pipi za zamani zilizotengenezwa kwa asali halisi.',
                'description' => "Pipi ngumu rahisi zilizotengenezwa kwa asali na limau kidogo. Kila pipi hufungwa kwa mkono.\n\nPipi nzuri ya mfukoni kwa familia nzima.",
                'usage_instructions' => 'Hifadhi mahali pakavu penye ubaridi.',
            ],
            'honey-tasting-trio' => [
                'name' => 'Seti ya Kuonja Asali Tatu',
                'short_description' => 'Chupa tatu za g 250: msitu, maua ya porini na mikakaya, ndani ya boksi la zawadi.',
                'description' => "Safari ya kuonja kwa wapenzi wa asali: Msitu wa Tabora, Maua ya Porini na Mikakaya, pamoja ndani ya boksi la zawadi na kadi ya kuonja.\n\nNjia rahisi zaidi ya kujifunza jinsi asali tofauti zinavyoonja.",
            ],
            'wellness-hamper' => [
                'name' => 'Kikapu cha Afya',
                'short_description' => 'Asali ya tangawizi, chai ya asali, mafuta ya midomo na sabuni ndani ya kikapu cha kusuka.',
                'description' => "Zawadi ya kufariji kwa mtu anayestahili kupumzika: Asali ya Tangawizi, Chai ya Tangawizi na Mchaichai, Mafuta ya Midomo ya Nta na Sabuni ya Asali na Shayiri.\n\nHufungwa ndani ya kikapu kilichosukwa kwa mkono, pamoja na ujumbe wako ukipenda.",
            ],
            'deluxe-honey-hamper' => [
                'name' => 'Kikapu Maalum cha Asali',
                'short_description' => 'Mkusanyiko mkubwa wa asali zetu bora na mazao ya mzinga.',
                'description' => "Ladha kamili ya Z&Z Asali: asali mbichi tatu, kipande cha sega, mshumaa wa nta na chupa ya pipi za asali, ndani ya kreti ya mbao.\n\nKikapu maalum kinaongeza maziwa ya malkia na krimu ya ngozi.",
            ],
            'wildflower-raw-honey-20-l-bucket' => [...$honey,
                'name' => 'Ndoo ya Lita 20 ya Asali Mbichi ya Maua ya Porini',
                'short_description' => 'Ndoo iliyofungwa, salama kwa chakula, ya asali mbichi kwa maduka na jikoni.',
                'description' => "Asali mbichi ya maua ya porini ndani ya ndoo ya lita 20 iliyofungwa na salama kwa chakula. Inafaa kwa migahawa, mikate, hoteli na wanaofunga upya.\n\nBei ya jumla inaanzia ndoo 5. Uliza kuhusu kuletewa mara kwa mara.",
            ],
            'wildflower-raw-honey-200-l-drum' => [...$honey,
                'name' => 'Pipa la Lita 200 la Asali Mbichi ya Maua ya Porini',
                'short_description' => 'Kiasi cha mapipa kwa viwanda na wasambazaji wakubwa.',
                'description' => "Pipa zima la lita 200 la asali mbichi ya maua ya porini. Kwa wasindikaji, wasambazaji na wanunuzi wa kuuza nje.\n\nKwa akaunti za jumla zilizoidhinishwa pekee. Vyeti vya uchunguzi vinapatikana ukiomba.",
            ],
            'bulk-beeswax-blocks-5-kg' => [
                'name' => 'Vipande vya Nta kwa Jumla (kg 5)',
                'short_description' => 'Nta iliyochujwa kwa mafungu ya kg 5 kwa watengenezaji wa mishumaa na vipodozi.',
                'description' => "Nta safi, iliyochujwa na isiyopaushwa katika vipande vya kg 5, inauzwa kwa watengenezaji wa mishumaa, vipodozi na vifungashio.\n\nKwa akaunti za jumla zilizoidhinishwa pekee.",
                'usage_instructions' => 'Yeyusha taratibu kwa chungu cha maji mawili. Usiipashe moto moja kwa moja.',
            ],
            'stainless-bee-smoker' => [
                'name' => 'Kifukizo cha Nyuki cha Chuma cha Pua',
                'short_description' => 'Kifukizo imara cha chuma cha pua chenye kinga ya joto na mvukuto.',
                'description' => "Kifukizo imara chenye chumba kipana cha moto kinachowaka kwa utulivu kwa saa nyingi. Kinga ya joto hulinda mikono na ndoano hukishikiza kwenye mzinga.\n\nTumia nyasi kavu, kadibodi au majani ya msonobari kama kuni.",
            ],
            'hive-tool' => [
                'name' => 'Kifaa cha Mzinga',
                'short_description' => 'Chuma bapa cha kufungua fremu na kukwangua propolisi.',
                'description' => "Kifaa imara kilichofuliwa, chenye kikwanguo upande mmoja na nyenzo yenye ndoano upande mwingine. Kifaa ambacho kila mfugaji nyuki hukibeba.\n\nKimepakwa rangi maalum kuzuia kutu.",
            ],
            'ventilated-bee-suit' => [
                'name' => 'Vazi la Kufugia Nyuki Lenye Hewa',
                'short_description' => 'Vazi la tabaka tatu linalopitisha hewa lenye kinga ya uso ya zipu.',
                'description' => "Vazi linalopitisha hewa na kuzuia miiba ya nyuki kwa maeneo yenye joto. Tabaka tatu za wavu hukufanya ubaki na ubaridi huku zikizuia miiba, na kinga ya uso ya zipu hukupa kuona vizuri.\n\nMikono na miguu yenye mpira huzuia nyuki kuingia.",
            ],
            'kenya-top-bar-hive' => [
                'name' => 'Mzinga wa Kenya (Top-Bar)',
                'short_description' => 'Mzinga wa gharama nafuu na rahisi kutunza unaofaa mazingira ya hapa.',
                'description' => "Mzinga wa Kenya top-bar ni muundo unaoaminika na wa bei nafuu kwa wafugaji nyuki wadogo. Hakuna kubeba mizigo mizito, na masega hubaki ya asili.\n\nHuja na viunzi 28 vya juu na paa.",
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function pages(): array
    {
        return [
            'about-us' => [
                'title' => 'Kuhusu sisi',
                'body' => "Z&Z Asali ilianza kwa imani moja rahisi: asali inapaswa kuonja kama msitu ilikotoka. Tunashirikiana na wafugaji nyuki wa kienyeji kote Tanzania kukuletea asali mbichi, isiyopitishwa moto, kutoka mzingani hadi mezani kwako, bila kuongeza wala kupunguza kitu.\n\nKila chupa ni asili kwa 100%: haina sukari, haina sharubati, haipitishwi moto. Unachoonja ndicho hasa walichotengeneza nyuki, pamoja na rangi ya dhahabu na ladha ya kipekee ambayo asali mbichi halisi pekee inayo.\n\nTunawalipa wafugaji wetu kwa haki na tunatumia njia safi na salama za uvunaji pekee, kwa sababu asali bora huanza na nyuki — na watu — wanaotunzwa vizuri.",
            ],
            'shipping-returns' => [
                'title' => 'Usafirishaji na urejeshaji',
                'body' => "## Usafirishaji\n\nOda hufungwa ndani ya siku moja ya kazi. Ndani ya Dar es Salaam tunafikisha siku hiyo hiyo au inayofuata. Mikoa mingine huchukua siku 2–4 kwa basi au siku 1–2 kwa kampuni ya usafirishaji. Gharama ya usafirishaji huonyeshwa wakati wa kulipa, na oda zinazozidi kiwango cha usafirishaji bure husafirishwa bure.\n\n## Bidhaa zilizoharibika au zisizo sahihi\n\nKama kitu chochote kitafika kimeharibika au si ulichoagiza, tutumie ujumbe ndani ya saa 48 pamoja na picha, nasi tutakubadilishia au kukurejeshea pesa.\n\n## Urejeshaji\n\nKwa kuwa asali ni chakula, hatuwezi kupokea chupa zilizofunguliwa. Bidhaa ambazo hazijafunguliwa zinaweza kurejeshwa ndani ya siku 7 zikiwa kwenye kifungashio chake cha awali.",
            ],
            'privacy-policy' => [
                'title' => 'Sera ya faragha',
                'body' => "Tunakusanya taarifa zinazohitajika tu kushughulikia oda yako na kuwasiliana nawe kuihusu: jina lako, namba ya simu, barua pepe na anwani ya kuletewa. Taarifa za malipo hushughulikiwa na watoa huduma wetu wa malipo na hazihifadhiwi kamwe kwenye seva zetu.\n\nHatuuzi taarifa zako. Unaweza kutuomba wakati wowote tukupe au tufute taarifa tulizo nazo kukuhusu.\n\n*Haya ni maandishi ya mfano. Yabadilishe na sera iliyopitiwa kwa mujibu wa sheria za nchi yako kabla ya kuanza.*",
            ],
            'terms-and-conditions' => [
                'title' => 'Vigezo na masharti',
                'body' => "Kwa kuweka oda unakubali kulipa bei inayoonyeshwa wakati wa kulipa na kutoa taarifa sahihi za kuletewa. Bei zinajumuisha kodi husika isipokuwa imeelezwa vinginevyo. Tuna haki ya kughairi oda kama bidhaa haipatikani, na hapo utarejeshewa pesa zote.\n\nAsali ni bidhaa ya asili: rangi, ladha na kuganda hutofautiana kati ya mavuno na si kasoro.\n\n*Haya ni maandishi ya mfano. Yabadilishe na masharti yaliyopitiwa kwa mujibu wa sheria za nchi yako kabla ya kuanza.*",
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function banners(): array
    {
        return [
            'Raw honey from *Tanzania’s forests*' => [
                'eyebrow' => 'Asali ya maua asili',
                'title' => 'Asali mbichi kutoka *misitu ya Tanzania*',
                'subtitle' => 'Haipitishwi moto wala kuchanganywa na sukari au kemikali: asali ya dhahabu kutoka kwa wafugaji nyuki wa kienyeji.',
                'cta_label' => 'Nunua asali',
                'secondary_cta_label' => 'Historia yetu',
            ],
            'A jar for *every home*' => [
                'eyebrow' => 'Kuanzia g 300 hadi kg 1',
                'title' => 'Chupa kwa *kila nyumba*',
                'subtitle' => 'Chupa za kukamua kwa mezani na chupa kubwa za familia kwa wiki nzima, tunakuletea Dar es Salaam na nchi nzima.',
                'cta_label' => 'Angalia bei',
                'secondary_cta_label' => 'Agiza kwa WhatsApp',
            ],
            'Good for health, *good for life*' => [
                'eyebrow' => 'Katika asali kuna ponyo kwa walimwengu',
                'title' => 'Afya bora, *maisha bora*',
                'subtitle' => 'Ina wingi wa vimeng’enya, vitamini na madini ya asili yanayosaidia mwili na kuongeza kinga.',
                'cta_label' => 'Faida za asali',
                'secondary_cta_label' => 'Jumla na kwa wingi',
            ],
            'Buying in bulk?' => [
                'title' => 'Unanunua kwa wingi?',
                'subtitle' => 'Ndoo na mapipa kwa maduka, hoteli na migahawa, kwa bei za viwango.',
                'cta_label' => 'Ulizia bei ya jumla',
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function testimonials(): array
    {
        return [
            'Amina J.' => ['quote' => 'Hatimaye najua asali halisi inaonjaje. Asali ya msitu sasa ni sehemu ya asubuhi yangu, na watoto wangu hawali nyingine yoyote.'],
            'Daniel M.' => ['quote' => 'Nilimwagizia mama yangu kikapu na alinipigia akilia kwa furaha. Kimefungwa kwa uzuri, na kilifika ndani ya siku mbili.'],
            'Chef Baraka' => ['quote' => 'Tunanunua ndoo za lita 20 kila mwezi. Ubora ni uleule, bei ya jumla ni ya haki na daima wanaleta kwa wakati.'],
            'Neema K.' => ['quote' => 'Asali ya tangawizi ni nzuri sana kwenye maji ya moto. Nilikuwa na shaka kununua asali mtandaoni, lakini ubora ni wa kweli.'],
            'Joseph T.' => ['quote' => 'Napenda kwamba naweza kujua asali yangu imetoka mzinga upi. Sega la asali ni tamu ajabu.'],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function shippingMethods(): array
    {
        return [
            'Standard delivery' => ['name' => 'Usafirishaji wa kawaida', 'delivery_estimate' => 'Siku hiyo hiyo au inayofuata'],
            'Express delivery' => ['name' => 'Usafirishaji wa haraka', 'delivery_estimate' => 'Ndani ya saa 3'],
            'Pick up at our shop' => ['name' => 'Chukua dukani kwetu', 'delivery_estimate' => 'Tayari ndani ya saa 1'],
            'Bus parcel' => ['name' => 'Mzigo kwa basi', 'delivery_estimate' => 'Siku 2–4'],
            'Courier' => ['name' => 'Kampuni ya usafirishaji', 'delivery_estimate' => 'Siku 1–2'],
        ];
    }
}
