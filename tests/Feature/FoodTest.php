<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FoodTest extends TestCase
{
    use RefreshDatabase;

    private const KETCHUP = '8715700110622';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    private function fakeProduct(array $product): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response(['status' => 1, 'product' => $product])]);
    }

    private function ketchup(): Food
    {
        return Food::create(['barcode' => self::KETCHUP, 'name' => 'Ketchup', 'kcal' => 102, 'serving' => 15]);
    }

    public function test_a_scanned_product_is_fetched_once_and_then_kept(): void
    {
        $this->fakeProduct([
            'product_name' => 'Ketchup à la tomate',
            'product_name_nl' => 'Tomatenketchup',
            'brands' => 'Heinz, Kraft',
            'serving_quantity' => '15',
            'serving_quantity_unit' => 'g',
            'nutriments' => ['energy-kcal_100g' => 102, 'proteins_100g' => 1.2, 'carbohydrates_100g' => 23.21, 'fat_100g' => 0.1],
        ]);

        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertOk()->assertJson([
            'food' => ['name' => 'Tomatenketchup', 'brand' => 'Heinz', 'kcal' => 102, 'protein' => 1.2, 'carbs' => 23.2, 'fat' => 0.1],
            'suggestedGrams' => 15,
        ]);
        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertOk()->assertJsonPath('food.name', 'Tomatenketchup');
        Http::assertSentCount(1);
    }

    public function test_calories_are_worked_out_from_kilojoules(): void
    {
        $this->fakeProduct(['product_name' => 'Soup', 'nutriments' => ['energy-kj_100g' => 418.4]]);

        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertJsonPath('food.kcal', 100);
    }

    public function test_a_product_without_calories_is_not_saved_but_its_name_is_offered(): void
    {
        $this->fakeProduct(['product_name' => 'Mystery', 'nutriments' => ['energy-kcal_100g' => 4000]]);

        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertOk()
            ->assertJsonPath('food', null)->assertJsonPath('incompleteProduct.name', 'Mystery')->assertJsonPath('lookupFailed', false);
        $this->assertSame(0, Food::count());
    }

    public function test_unknown_products_and_failures_are_told_apart(): void
    {
        Http::fakeSequence()->push(['status' => 0], 404)->push('', 503)->pushFailedConnection();

        $lookUpKetchup = fn () => $this->getJson('/foods/barcode/'.self::KETCHUP)->assertOk()->assertJsonPath('food', null);
        $lookUpKetchup()->assertJsonPath('lookupFailed', false);
        $lookUpKetchup()->assertJsonPath('lookupFailed', true);
        $lookUpKetchup()->assertJsonPath('lookupFailed', true);
    }

    #[DataProvider('badBarcodes')]
    public function test_rejects_bad_barcodes(string $barcode): void
    {
        $this->getJson("/foods/barcode/{$barcode}")->assertUnprocessable();
    }

    public static function badBarcodes(): array
    {
        return ['misread digit' => ['8715700110623'], 'too short' => ['12345'], 'letters' => ['87157001106ab']];
    }

    public function test_twelve_digits_are_the_same_product_as_thirteen_with_a_zero(): void
    {
        Food::create(['barcode' => '0036000291452', 'name' => 'Tissues', 'kcal' => 0]);

        $this->getJson('/foods/barcode/036000291452')->assertJsonPath('food.name', 'Tissues');
    }

    public function test_a_product_can_be_entered_by_hand_and_corrected(): void
    {
        $values = ['barcode' => self::KETCHUP, 'name' => 'Ketchup', 'kcal' => 110.5, 'protein' => null];
        $id = $this->postJson('/foods', $values)->assertOk()->json('id');
        $this->postJson('/foods', $values)->assertOk()->assertJsonPath('id', $id);
        $this->putJson("/foods/{$id}", ['name' => 'Ketchup', 'kcal' => 102])->assertOk()->assertJsonPath('kcal', 102);
        $this->putJson("/foods/{$id}", ['name' => 'Ketchup', 'kcal' => 901])->assertJsonValidationErrors('kcal');

        $this->assertSame(self::KETCHUP, Food::sole()->barcode);
    }

    public function test_logs_grams_on_a_day_without_duplicates(): void
    {
        $food = $this->ketchup();
        $uuid = (string) Str::uuid();
        $saveGrams = fn (float $grams) => $this->putJson("/food-logs/{$uuid}", ['food_id' => $food->id, 'eaten_on' => '2026-12-20', 'grams' => $grams]);

        $saveGrams(30)->assertNoContent();
        $saveGrams(42.5)->assertNoContent();
        $saveGrams(0)->assertJsonValidationErrors('grams');

        $this->get('/food?date=2026-12-20')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Food/Index')
            ->where('date', '2026-12-20')
            ->has('entries', 1)
            ->where('entries.0.grams', 42.5)
            ->where('entries.0.food.name', 'Ketchup'));
        $this->get('/food?date=2026-12-19')->assertInertia(fn ($page) => $page->has('entries', 0));
        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertJsonPath('suggestedGrams', 42.5);

        $this->delete("/food-logs/{$uuid}")->assertNoContent();
        $this->assertSame(0, FoodLog::count());
    }

    public function test_a_missing_or_invalid_day_goes_to_today(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $this->get('/food')->assertRedirect('/food?date=2026-12-20');
        $this->get('/food?date=nonsense')->assertRedirect('/food?date=2026-12-20');
    }

    public function test_requires_a_login(): void
    {
        $this->post('/logout');
        $this->get('/food')->assertRedirect('/login');
        $this->getJson('/foods/barcode/'.self::KETCHUP)->assertUnauthorized();
        $this->putJson('/food-logs/'.Str::uuid())->assertUnauthorized();
    }
}
