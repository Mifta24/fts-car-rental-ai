<?php

namespace Tests\Feature;

use App\Models\Rental;
use App\Models\RentalAddon;
use App\Models\RentalKnowledgeItem;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $rental = Rental::create(['name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published']);
        $this->staff = User::factory()->create();
        $rental->users()->attach($this->staff->id, ['role' => 'owner', 'status' => 'active']);
    }

    public function test_staff_can_save_thai_and_taiwan_chinese_for_cars_knowledge_and_extras(): void
    {
        $this->actingAs($this->staff)->post(route('admin.vehicles.store'), [
            'name' => 'City Car', 'seats' => 4, 'luggage_capacity' => 2, 'transmission' => 'automatic', 'fuel_type' => 'petrol',
            'base_price' => 950000, 'is_active' => 1,
            'translations' => ['th' => ['name' => 'ซิตี้คาร์', 'description' => 'คำอธิบาย'], 'zh' => ['name' => '城市小車', 'description' => '說明']],
        ])->assertSessionHasNoErrors();

        $vehicle = Vehicle::firstOrFail();
        $this->assertSame('ซิตี้คาร์', $vehicle->translatedName('th'));
        $this->assertSame('城市小車', $vehicle->translatedName('zh'));
        $this->assertSame('說明', $vehicle->translatedDescription('zh'));

        $this->actingAs($this->staff)->post(route('admin.knowledge-items.store'), [
            'category' => 'general', 'title' => 'Deposit', 'body' => 'IDR 1,000,000', 'is_active' => 1,
            'translations' => ['th' => ['title' => 'เงินมัดจำ', 'body' => '1,000,000 IDR'], 'zh' => ['title' => '押金', 'body' => '1,000,000 IDR']],
        ])->assertSessionHasNoErrors();

        $item = RentalKnowledgeItem::firstOrFail();
        $this->assertSame('เงินมัดจำ', $item->translatedTitle('th'));
        $this->assertSame('押金', $item->translatedTitle('zh'));

        $this->actingAs($this->staff)->post(route('admin.addons.store'), [
            'name' => 'GPS', 'price' => 30000, 'charge' => 'per_day', 'is_active' => 1,
            'translations' => ['th' => ['name' => 'จีพีเอส'], 'zh' => ['name' => '導航']],
        ])->assertSessionHasNoErrors();

        $addon = RentalAddon::firstOrFail();
        $this->assertSame('จีพีเอส', $addon->translatedName('th'));
        $this->assertSame('導航', $addon->translatedName('zh'));
    }

    public function test_the_admin_forms_show_the_thai_and_chinese_fields(): void
    {
        $this->actingAs($this->staff)->get(route('admin.vehicles.create'))->assertOk()
            ->assertSee('name="translations[th][name]"', false)->assertSee('name="translations[zh][description]"', false);
        $this->actingAs($this->staff)->get(route('admin.knowledge-items.create'))->assertOk()
            ->assertSee('name="translations[th][body]"', false)->assertSee('name="translations[zh][title]"', false);
        $this->actingAs($this->staff)->get(route('admin.pricing.index'))->assertOk()
            ->assertSee('translations[th][name]', false)->assertSee('translations[zh][name]', false);
    }
}
