<?php

namespace Database\Seeders;

use App\Models\Rental;
use App\Models\RentalKnowledgeItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoRentalSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@ftscarrental.test'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $rental = Rental::firstOrCreate(
            ['name' => 'FTS Car Rental AI'],
            [
                'slug' => Rental::generateUniqueSlug('FTS Car Rental AI'),
                'description' => 'Rental mobil di Bali dengan pengantaran gratis ke bandara dan hotel, pilihan lepas kunci atau dengan sopir, serta armada terawat yang siap jalan.',
                'translations' => [
                    'id' => [
                        'description' => 'Rental mobil di Bali dengan pengantaran gratis ke bandara dan hotel, pilihan lepas kunci atau dengan sopir, serta armada terawat yang siap jalan.',
                    ],
                    'en' => [
                        'description' => 'A Bali car rental with free airport and hotel delivery, self-drive or with a driver, and a well-maintained fleet that is ready to go.',
                    ],
                    'ja' => [
                        'description' => 'バリ島のレンタカー会社です。空港・ホテルへの無料送迎、セルフドライブとドライバー付きの両方に対応し、整備の行き届いた車両をご用意しています。',
                    ],
                    'th' => [
                        'description' => 'บริการเช่ารถในบาหลี พร้อมบริการรับ-ส่งรถฟรีที่สนามบินและโรงแรม เลือกขับเองหรือพร้อมคนขับได้ และมีรถที่ดูแลอย่างดีพร้อมออกเดินทาง',
                    ],
                    'zh' => [
                        'description' => '峇里島租車公司，提供機場與飯店免費送車、自駕或含司機兩種選擇，車輛保養良好，隨時可以出發。',
                    ],
                ],
                'address' => 'Jl. Bypass Ngurah Rai No. 88, Sanur',
                'city' => 'Denpasar, Bali',
                'country' => 'Indonesia',
                'latitude' => -8.6905,
                'longitude' => 115.2430,
                'phone' => '+62 361 765432',
                'whatsapp' => '6281234567890',
                'email' => 'reservation@ftscarrental.test',
                'timezone' => 'Asia/Makassar',
                'currency' => 'IDR',
                'default_locale' => 'id',
                'open_time' => '07:00',
                'close_time' => '21:00',
                'cover_path' => '/images/scenes/showroom.webp',
                'public_status' => 'published',
            ]
        );

        $rental->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner', 'status' => 'active'],
        ]);

        $sort = 0;
        foreach ($this->vehicleDefinitions() as $definition) {
            $images = $definition['images'];
            $totalUnits = $definition['total_units'];
            unset($definition['images'], $definition['total_units']);

            $vehicle = $rental->vehicles()->updateOrCreate(
                ['slug' => $definition['slug']],
                [...$definition, 'sort_order' => $sort++, 'is_active' => true]
            );

            $imageSort = 0;
            foreach ($images as $image) {
                $vehicle->images()->updateOrCreate(
                    ['image_url' => $image['url']],
                    [
                        'tags' => $image['tags'],
                        'alt_text' => $image['alt'],
                        'sort_order' => $imageSort++,
                    ]
                );
            }

            $this->seedInventory($vehicle, $totalUnits);
        }

        $this->seedKnowledgeBase($rental);

        $this->command?->info('Demo login: owner@ftscarrental.test — password: password');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function vehicleDefinitions(): array
    {
        return [
            [
                'slug' => 'toyota-agya',
                'name' => 'Toyota Agya',
                'description' => 'Hatchback irit dan lincah, pas untuk keliling kota dan parkir di gang sempit. Cocok untuk 1–2 orang atau pasangan.',
                'translations' => [
                    'id' => ['name' => 'Toyota Agya', 'description' => 'Hatchback irit dan lincah, pas untuk keliling kota dan parkir di gang sempit. Cocok untuk 1–2 orang atau pasangan.'],
                    'en' => ['name' => 'Toyota Agya', 'description' => 'A fuel-efficient, nimble hatchback that is perfect for city driving and tight parking. Great for solo travellers or couples.'],
                    'ja' => ['name' => 'トヨタ アギヤ', 'description' => '燃費がよく小回りのきくハッチバックで、街乗りや狭い駐車場に最適です。お一人様やカップルにおすすめです。'],
                    'th' => ['name' => 'โตโยต้า อากียา', 'description' => 'แฮทช์แบ็กประหยัดน้ำมัน คล่องตัว เหมาะกับการขับในเมืองและจอดในที่แคบ เหมาะสำหรับนักเดินทางคนเดียวหรือคู่รัก'],
                    'zh' => ['name' => '豐田 Agya', 'description' => '省油又靈活的掀背車，非常適合市區駕駛與狹窄車位，適合單人旅行或情侶。'],
                ],
                'model_year' => 2023,
                'seats' => 5,
                'luggage_capacity' => 2,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'hatchback',
                'insurance_included' => false,
                'driver_available' => true,
                'driver_price' => 300000,
                'base_price' => 350000,
                'features' => ['air_conditioning', 'bluetooth', 'usb_charging', 'rear_camera'],
                'total_units' => 8,
                'images' => [
                    ['url' => '/images/vehicles/toyota-agya-1.webp', 'tags' => ['exterior'], 'alt' => 'Toyota Agya tampak samping'],
                    ['url' => '/images/vehicles/toyota-agya-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Toyota Agya di jalan'],
                ],
            ],
            [
                'slug' => 'toyota-avanza',
                'name' => 'Toyota Avanza',
                'description' => 'MPV keluarga yang lega dengan 7 kursi dan bagasi luas, andalan untuk liburan keluarga di Bali.',
                'translations' => [
                    'id' => ['name' => 'Toyota Avanza', 'description' => 'MPV keluarga yang lega dengan 7 kursi dan bagasi luas, andalan untuk liburan keluarga di Bali.'],
                    'en' => ['name' => 'Toyota Avanza', 'description' => 'A roomy family MPV with 7 seats and generous luggage space, the go-to choice for a family holiday in Bali.'],
                    'ja' => ['name' => 'トヨタ アバンザ', 'description' => '7人乗りで荷室も広いファミリー向けミニバン。バリ島での家族旅行の定番です。'],
                    'th' => ['name' => 'โตโยต้า อาวันซา', 'description' => 'รถ MPV สำหรับครอบครัว นั่งได้ 7 ที่นั่ง พื้นที่เก็บสัมภาระกว้างขวาง เป็นตัวเลือกยอดนิยมสำหรับทริปครอบครัวในบาหลี'],
                    'zh' => ['name' => '豐田 Avanza', 'description' => '7 人座的寬敞家庭 MPV，行李空間充裕，是峇里島家庭旅遊的首選。'],
                ],
                'model_year' => 2023,
                'seats' => 7,
                'luggage_capacity' => 3,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'mpv',
                'insurance_included' => false,
                'driver_available' => true,
                'driver_price' => 350000,
                'base_price' => 450000,
                'features' => ['air_conditioning', 'bluetooth', 'usb_charging', 'child_seat', 'third_row'],
                'total_units' => 10,
                'images' => [
                    ['url' => '/images/vehicles/toyota-avanza-1.webp', 'tags' => ['exterior'], 'alt' => 'Toyota Avanza tampak samping'],
                    ['url' => '/images/vehicles/toyota-avanza-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Toyota Avanza di jalan'],
                ],
            ],
            [
                'slug' => 'honda-hr-v',
                'name' => 'Honda HR-V',
                'description' => 'SUV kompak yang stylish dengan posisi duduk tinggi dan kabin nyaman, nyaman untuk jalan menanjak ke Kintamani maupun Ubud.',
                'translations' => [
                    'id' => ['name' => 'Honda HR-V', 'description' => 'SUV kompak yang stylish dengan posisi duduk tinggi dan kabin nyaman, nyaman untuk jalan menanjak ke Kintamani maupun Ubud.'],
                    'en' => ['name' => 'Honda HR-V', 'description' => 'A stylish compact SUV with a high seating position and a comfortable cabin, great for the hill roads to Kintamani and Ubud.'],
                    'ja' => ['name' => 'ホンダ HR-V', 'description' => '視点が高く快適なキャビンを備えたスタイリッシュなコンパクトSUV。キンタマーニやウブドの山道にも最適です。'],
                    'th' => ['name' => 'ฮอนด้า HR-V', 'description' => 'SUV ขนาดกะทัดรัดสไตล์สปอร์ต ตำแหน่งนั่งสูง ห้องโดยสารสบาย เหมาะกับเส้นทางบนเขาไปคินตามานีและอูบุด'],
                    'zh' => ['name' => '本田 HR-V', 'description' => '造型時尚的小型 SUV，座位視野高、車內舒適，很適合前往京打馬尼與烏布的山路。'],
                ],
                'model_year' => 2023,
                'seats' => 5,
                'luggage_capacity' => 3,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'suv',
                'insurance_included' => true,
                'driver_available' => true,
                'driver_price' => 350000,
                'base_price' => 750000,
                'features' => ['air_conditioning', 'bluetooth', 'gps', 'usb_charging', 'sunroof', 'rear_camera', 'cruise_control'],
                'total_units' => 5,
                'images' => [
                    ['url' => '/images/vehicles/honda-hr-v-1.webp', 'tags' => ['exterior'], 'alt' => 'Honda HR-V tampak samping'],
                    ['url' => '/images/vehicles/honda-hr-v-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Honda HR-V di jalan'],
                ],
            ],
            [
                'slug' => 'toyota-innova-zenix-hybrid',
                'name' => 'Toyota Innova Zenix Hybrid',
                'description' => 'MPV premium berteknologi hybrid yang senyap dan irit, dengan kabin luas untuk 7 penumpang dan bagasi besar.',
                'translations' => [
                    'id' => ['name' => 'Toyota Innova Zenix Hybrid', 'description' => 'MPV premium berteknologi hybrid yang senyap dan irit, dengan kabin luas untuk 7 penumpang dan bagasi besar.'],
                    'en' => ['name' => 'Toyota Innova Zenix Hybrid', 'description' => 'A premium hybrid MPV that is quiet and fuel-efficient, with a spacious cabin for 7 passengers and a large boot.'],
                    'ja' => ['name' => 'トヨタ イノーバ ゼニックス ハイブリッド', 'description' => '静かで燃費に優れたプレミアムハイブリッドミニバン。7名が快適に乗れる広い室内と大きなラゲッジを備えています。'],
                    'th' => ['name' => 'โตโยต้า อินโนว่า เซนิกซ์ ไฮบริด', 'description' => 'MPV ไฮบริดระดับพรีเมียม เงียบและประหยัดน้ำมัน ห้องโดยสารกว้างขวางสำหรับผู้โดยสาร 7 คน และมีท้ายรถขนาดใหญ่'],
                    'zh' => ['name' => '豐田 Innova Zenix Hybrid', 'description' => '安靜又省油的高級油電 MPV，車內寬敞可舒適乘坐 7 人，後車廂空間也很大。'],
                ],
                'model_year' => 2024,
                'seats' => 7,
                'luggage_capacity' => 4,
                'transmission' => 'automatic',
                'fuel_type' => 'hybrid',
                'body_type' => 'mpv',
                'insurance_included' => true,
                'driver_available' => true,
                'driver_price' => 400000,
                'base_price' => 950000,
                'features' => ['air_conditioning', 'bluetooth', 'gps', 'usb_charging', 'sunroof', 'rear_camera', 'cruise_control', 'leather_seats', 'third_row'],
                'total_units' => 4,
                'images' => [
                    ['url' => '/images/vehicles/toyota-innova-zenix-hybrid-1.webp', 'tags' => ['exterior'], 'alt' => 'Toyota Innova Zenix Hybrid tampak samping'],
                    ['url' => '/images/vehicles/toyota-innova-zenix-hybrid-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Toyota Innova Zenix Hybrid di jalan'],
                ],
            ],
            [
                'slug' => 'mercedes-benz-e-class',
                'name' => 'Mercedes-Benz E-Class',
                'description' => 'Sedan mewah untuk tamu VIP, pernikahan, dan perjalanan bisnis, sangat disarankan dengan sopir berseragam.',
                'translations' => [
                    'id' => ['name' => 'Mercedes-Benz E-Class', 'description' => 'Sedan mewah untuk tamu VIP, pernikahan, dan perjalanan bisnis, sangat disarankan dengan sopir berseragam.'],
                    'en' => ['name' => 'Mercedes-Benz E-Class', 'description' => 'A luxury sedan for VIP guests, weddings and business travel, best enjoyed with a uniformed driver.'],
                    'ja' => ['name' => 'メルセデス・ベンツ Eクラス', 'description' => 'VIPのお客様、ウェディング、ビジネス出張向けのラグジュアリーセダン。制服姿のドライバー付きがおすすめです。'],
                    'th' => ['name' => 'เมอร์เซเดส-เบนซ์ อี-คลาส', 'description' => 'รถเก๋งหรูสำหรับแขกวีไอพี งานแต่งงาน และการเดินทางเพื่อธุรกิจ แนะนำให้ใช้บริการพร้อมคนขับในเครื่องแบบ'],
                    'zh' => ['name' => '賓士 E-Class', 'description' => '適合貴賓、婚禮與商務出行的豪華轎車，建議搭配穿著制服的司機一同享用。'],
                ],
                'model_year' => 2022,
                'seats' => 5,
                'luggage_capacity' => 3,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'luxury',
                'insurance_included' => true,
                'driver_available' => true,
                'driver_price' => 500000,
                'base_price' => 2200000,
                'features' => ['air_conditioning', 'bluetooth', 'gps', 'usb_charging', 'sunroof', 'rear_camera', 'cruise_control', 'leather_seats'],
                'total_units' => 2,
                'images' => [
                    ['url' => '/images/vehicles/mercedes-benz-e-class-1.webp', 'tags' => ['exterior'], 'alt' => 'Mercedes-Benz E-Class tampak samping'],
                    ['url' => '/images/vehicles/mercedes-benz-e-class-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Mercedes-Benz E-Class di jalan'],
                ],
            ],
            [
                'slug' => 'toyota-hiace-commuter',
                'name' => 'Toyota HiAce Commuter',
                'description' => 'Van 15 kursi untuk rombongan, keluarga besar, atau acara kantor, lengkap dengan AC dingin dan bagasi besar.',
                'translations' => [
                    'id' => ['name' => 'Toyota HiAce Commuter', 'description' => 'Van 15 kursi untuk rombongan, keluarga besar, atau acara kantor, lengkap dengan AC dingin dan bagasi besar.'],
                    'en' => ['name' => 'Toyota HiAce Commuter', 'description' => 'A 15-seat van for groups, large families or company outings, with strong air conditioning and a big luggage bay.'],
                    'ja' => ['name' => 'トヨタ ハイエース コミューター', 'description' => 'グループや大家族、社員旅行に最適な15人乗りバン。よく効くエアコンと大きな荷室を備えています。'],
                    'th' => ['name' => 'โตโยต้า ไฮเอซ คอมมิวเตอร์', 'description' => 'รถตู้ 15 ที่นั่งสำหรับกลุ่ม ครอบครัวใหญ่ หรือทริปบริษัท แอร์เย็นฉ่ำ และมีช่องเก็บสัมภาระขนาดใหญ่'],
                    'zh' => ['name' => '豐田 HiAce Commuter', 'description' => '15 人座廂型車，適合團體、大家庭或公司旅遊，冷氣強勁，行李空間寬大。'],
                ],
                'model_year' => 2022,
                'seats' => 15,
                'luggage_capacity' => 8,
                'transmission' => 'manual',
                'fuel_type' => 'diesel',
                'body_type' => 'van',
                'insurance_included' => true,
                'driver_available' => true,
                'driver_price' => 450000,
                'base_price' => 1300000,
                'features' => ['air_conditioning', 'bluetooth', 'usb_charging', 'rear_camera'],
                'total_units' => 3,
                'images' => [
                    ['url' => '/images/vehicles/toyota-hiace-commuter-1.webp', 'tags' => ['exterior'], 'alt' => 'Toyota HiAce Commuter tampak samping'],
                    ['url' => '/images/vehicles/toyota-hiace-commuter-2.webp', 'tags' => ['exterior', 'road'], 'alt' => 'Toyota HiAce Commuter di jalan'],
                ],
            ],
        ];
    }

    private function seedInventory(Vehicle $vehicle, int $totalUnits): void
    {
        $start = now()->startOfDay();

        for ($i = 0; $i < 120; $i++) {
            $date = $start->copy()->addDays($i);
            $isWeekend = $date->isFriday() || $date->isSaturday();
            $price = $isWeekend
                ? (float) $vehicle->base_price * 1.15
                : (float) $vehicle->base_price;

            // Deterministic pseudo-occupancy so the demo shows realistic
            // partial availability instead of every date being wide open.
            $booked = ($i * 7 + $vehicle->id * 3) % ($totalUnits + 2);
            $booked = min($booked, $totalUnits);

            // Match on the same value the date cast stores, so re-seeding
            // updates the existing day instead of colliding with it.
            VehicleInventory::updateOrCreate(
                ['vehicle_id' => $vehicle->id, 'rental_date' => $date],
                [
                    'total_units' => $totalUnits,
                    'booked_units' => $booked,
                    'price' => round($price, -3),
                ]
            );
        }
    }

    private function seedKnowledgeBase(Rental $rental): void
    {
        $items = [
            [
                'category' => RentalKnowledgeItem::CATEGORY_GENERAL,
                'title' => 'Tentang FTS Car Rental AI',
                'body' => 'FTS Car Rental AI adalah rental mobil di Denpasar, Bali, dengan lebih dari 30 unit mulai dari hatchback hingga van 15 kursi. Kami melayani lepas kunci maupun dengan sopir, dengan pengantaran gratis ke Bandara Ngurah Rai dan hotel di area Denpasar, Kuta, Seminyak, Sanur, dan Nusa Dua.',
                'translations' => [
                    'en' => ['title' => 'About FTS Car Rental AI', 'body' => 'FTS Car Rental AI is a car rental company in Denpasar, Bali, with more than 30 vehicles from hatchbacks to 15-seat vans. We offer self-drive and chauffeured rentals, with free delivery to Ngurah Rai Airport and to hotels in Denpasar, Kuta, Seminyak, Sanur and Nusa Dua.'],
                    'ja' => ['title' => 'FTS Car Rental AI について', 'body' => 'FTS Car Rental AI はバリ島デンパサールのレンタカー会社で、ハッチバックから15人乗りバンまで30台以上を保有しています。セルフドライブとドライバー付きの両方に対応し、ングラライ空港およびデンパサール、クタ、スミニャック、サヌール、ヌサドゥアのホテルへ無料でお届けします。'],
                    'th' => ['title' => 'เกี่ยวกับ FTS Car Rental AI', 'body' => 'FTS Car Rental AI เป็นบริษัทเช่ารถในเดนปาซาร์ บาหลี มีรถมากกว่า 30 คัน ตั้งแต่แฮทช์แบ็กไปจนถึงรถตู้ 15 ที่นั่ง เรามีบริการทั้งขับเองและพร้อมคนขับ พร้อมส่งรถฟรีที่สนามบินงูระห์ไร และโรงแรมในเดนปาซาร์ กูตา เซมินยัค ซานูร์ และนูซาดัว'],
                    'zh' => ['title' => '關於 FTS Car Rental AI', 'body' => 'FTS Car Rental AI 是位於峇里島登巴薩的租車公司，擁有超過 30 輛車，從掀背車到 15 人座廂型車一應俱全。我們提供自駕與含司機兩種租車方式，並免費將車輛送到伍拉．賴國際機場，以及登巴薩、庫塔、水明漾、沙努爾與努沙杜瓦的飯店。'],
                ],
                'tags' => ['overview', 'introduction', 'about'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_SERVICES,
                'title' => 'Sewa dengan sopir',
                'image_url' => '/images/services/driver.webp',
                'body' => 'Sopir profesional berpengalaman dan paham rute Bali tersedia untuk semua mobil, mulai dari Rp 300.000 per hari (lihat tarif tiap mobil). Satu hari sewa dengan sopir mencakup 12 jam pemakaian; kelebihan jam dikenakan Rp 50.000 per jam. Bensin, tol, dan parkir ditanggung penyewa, dan untuk perjalanan menginap di luar kota biaya makan dan penginapan sopir ditanggung penyewa.',
                'translations' => [
                    'en' => ['title' => 'Rent with a driver', 'body' => 'An experienced professional driver who knows the roads of Bali is available for every car, from IDR 300,000 per day (see each car for its rate). A chauffeured day covers 12 hours; extra hours are IDR 50,000 each. Fuel, tolls and parking are paid by the renter, and for overnight trips the driver\'s meals and lodging are also covered by the renter.'],
                    'ja' => ['title' => 'ドライバー付きレンタル', 'body' => 'バリ島の道に詳しい経験豊富なプロのドライバーを、すべての車両でご利用いただけます（1日300,000 IDRから、料金は各車両をご確認ください）。ドライバー付きの1日は12時間で、超過は1時間50,000 IDRです。燃料・高速料金・駐車料金はお客様負担で、宿泊を伴う場合はドライバーの食事と宿泊費もお客様負担となります。'],
                    'th' => ['title' => 'เช่ารถพร้อมคนขับ', 'body' => 'มีคนขับมืออาชีพที่ชำนาญเส้นทางในบาหลีให้บริการทุกคัน เริ่มต้น 300,000 IDR ต่อวัน (ดูอัตราของแต่ละคัน) หนึ่งวันพร้อมคนขับครอบคลุม 12 ชั่วโมง ชั่วโมงเพิ่มเติมชั่วโมงละ 50,000 IDR ค่าน้ำมัน ค่าทางด่วน และค่าจอดรถผู้เช่าเป็นผู้ชำระ และกรณีค้างคืน ค่าอาหารและที่พักของคนขับผู้เช่าเป็นผู้รับผิดชอบเช่นกัน'],
                    'zh' => ['title' => '含司機租車', 'body' => '每輛車都可選擇熟悉峇里島道路的專業司機，每日 300,000 IDR 起（各車款費率請見車輛頁面）。含司機的一天為 12 小時，超時每小時 50,000 IDR。油資、過路費與停車費由承租人負擔；若需過夜，司機的餐費與住宿費也由承租人負擔。'],
                ],
                'tags' => ['driver', 'sopir', 'chauffeur', 'with driver'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_DELIVERY,
                'title' => 'Antar-jemput bandara dan hotel',
                'image_url' => '/images/services/airport.webp',
                'body' => 'Pengantaran dan pengambilan mobil gratis di Bandara Internasional Ngurah Rai untuk sewa 3 hari atau lebih (di bawah itu Rp 100.000). Pengantaran ke hotel atau vila di Denpasar, Kuta, Seminyak, Sanur, dan Nusa Dua gratis; Canggu dan Ubud dikenakan Rp 100.000 per arah. Mohon pesan minimal 24 jam sebelumnya dan sertakan nomor penerbangan.',
                'translations' => [
                    'en' => ['title' => 'Airport and hotel delivery', 'body' => 'Free car delivery and pick-up at Ngurah Rai International Airport for rentals of 3 days or more (IDR 100,000 for shorter rentals). Delivery to hotels and villas in Denpasar, Kuta, Seminyak, Sanur and Nusa Dua is free; Canggu and Ubud are IDR 100,000 each way. Please book at least 24 hours ahead and share your flight number.'],
                    'ja' => ['title' => '空港・ホテルへのお届け', 'body' => '3日以上のレンタルでは、ングラライ国際空港での車両お届けと返却が無料です（それ未満は100,000 IDR）。デンパサール、クタ、スミニャック、サヌール、ヌサドゥアのホテル・ヴィラへのお届けは無料で、チャングーとウブドは片道100,000 IDRです。24時間前までに、フライト番号とあわせてご予約ください。'],
                    'th' => ['title' => 'บริการส่งรถที่สนามบินและโรงแรม', 'body' => 'ส่งและรับรถฟรีที่สนามบินนานาชาติงูระห์ไร สำหรับการเช่าตั้งแต่ 3 วันขึ้นไป (การเช่าที่สั้นกว่านั้น 100,000 IDR) ส่งรถที่โรงแรมและวิลล่าในเดนปาซาร์ กูตา เซมินยัค ซานูร์ และนูซาดัวฟรี ส่วนจางกูและอูบุดเที่ยวละ 100,000 IDR กรุณาจองล่วงหน้าอย่างน้อย 24 ชั่วโมงและแจ้งหมายเลขเที่ยวบิน'],
                    'zh' => ['title' => '機場與飯店送車', 'body' => '租期 3 天以上，伍拉．賴國際機場的送車與還車免費（較短租期為 100,000 IDR）。登巴薩、庫塔、水明漾、沙努爾與努沙杜瓦的飯店及別墅送車免費；倉古與烏布則單程各 100,000 IDR。請至少提前 24 小時預約，並提供班機編號。'],
                ],
                'tags' => ['airport', 'bandara', 'delivery', 'antar', 'jemput', 'hotel', 'ngurah rai'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_SERVICES,
                'title' => 'Kursi bayi dan perlengkapan tambahan',
                'image_url' => '/images/services/child-seat.webp',
                'body' => 'Kursi bayi/anak Rp 50.000 per hari, GPS portabel Rp 40.000 per hari, Wi-Fi portabel Rp 60.000 per hari, dan pemegang ponsel gratis. Perlengkapan tambahan harus diminta saat reservasi karena jumlahnya terbatas.',
                'translations' => [
                    'en' => ['title' => 'Child seats and extras', 'body' => 'Baby and child seats are IDR 50,000 per day, a portable GPS is IDR 40,000 per day, a portable Wi-Fi router is IDR 60,000 per day, and phone holders are free. Extras must be requested when you reserve because stock is limited.'],
                    'ja' => ['title' => 'チャイルドシートとオプション', 'body' => 'チャイルドシートは1日50,000 IDR、ポータブルGPSは1日40,000 IDR、ポータブルWi-Fiは1日60,000 IDRで、スマートフォンホルダーは無料です。数に限りがあるため、オプションはご予約時にお申し付けください。'],
                    'th' => ['title' => 'เบาะนั่งเด็กและบริการเสริม', 'body' => 'เบาะนั่งสำหรับทารกและเด็กวันละ 50,000 IDR, GPS พกพาวันละ 40,000 IDR, ไวไฟพกพาวันละ 60,000 IDR และที่วางโทรศัพท์ฟรี บริการเสริมต้องแจ้งตอนจองเพราะมีจำนวนจำกัด'],
                    'zh' => ['title' => '兒童座椅與加購項目', 'body' => '嬰幼兒與兒童座椅每日 50,000 IDR，攜帶式 GPS 每日 40,000 IDR，攜帶式 Wi-Fi 分享器每日 60,000 IDR，手機架免費。由於數量有限，加購項目請於預約時提出。'],
                ],
                'tags' => ['child seat', 'kursi bayi', 'gps', 'wifi', 'extras', 'perlengkapan'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_SERVICES,
                'title' => 'Asuransi dan perlindungan kerusakan',
                'image_url' => '/images/services/insurance.webp',
                'body' => 'Semua mobil dilindungi asuransi dasar (all-risk) dengan risiko sendiri (excess) Rp 3.000.000 per kejadian untuk mobil biasa dan Rp 10.000.000 untuk mobil premium. Asuransi dasar sudah termasuk pada HR-V, Innova Zenix Hybrid, E-Class, dan HiAce. Paket perlindungan penuh (CDW) Rp 75.000 per hari menurunkan risiko sendiri menjadi Rp 500.000. Ban, kaca, dan kerusakan akibat kelalaian tidak ditanggung.',
                'translations' => [
                    'en' => ['title' => 'Insurance and damage protection', 'body' => 'Every car is covered by basic all-risk insurance with an excess of IDR 3,000,000 per incident for standard cars and IDR 10,000,000 for premium cars. Basic insurance is already included on the HR-V, Innova Zenix Hybrid, E-Class and HiAce. A full-protection package (CDW) for IDR 75,000 per day lowers the excess to IDR 500,000. Tyres, glass and damage from negligence are not covered.'],
                    'ja' => ['title' => '保険と損害補償', 'body' => 'すべての車両に基本のオールリスク保険が付いており、免責額は一般車で1事故あたり3,000,000 IDR、プレミアム車で10,000,000 IDRです。HR-V、イノーバ ゼニックス ハイブリッド、Eクラス、ハイエースには基本保険が含まれています。フルプロテクション（CDW）は1日75,000 IDRで、免責額が500,000 IDRになります。タイヤ、ガラス、過失による損害は対象外です。'],
                    'th' => ['title' => 'ประกันภัยและความคุ้มครองความเสียหาย', 'body' => 'รถทุกคันมีประกันภัยชั้นหนึ่งพื้นฐาน โดยมีค่าเสียหายส่วนแรก 3,000,000 IDR ต่อครั้งสำหรับรถทั่วไป และ 10,000,000 IDR สำหรับรถพรีเมียม ประกันพื้นฐานรวมอยู่แล้วใน HR-V, อินโนว่า เซนิกซ์ ไฮบริด, อี-คลาส และไฮเอซ แพ็กเกจคุ้มครองเต็มรูปแบบ (CDW) วันละ 75,000 IDR ลดค่าเสียหายส่วนแรกเหลือ 500,000 IDR ไม่คุ้มครองยางรถ กระจก และความเสียหายจากความประมาท'],
                    'zh' => ['title' => '保險與車損保障', 'body' => '每輛車都含基本全險，一般車款每次事故自負額為 3,000,000 IDR，高級車款為 10,000,000 IDR。HR-V、Innova Zenix Hybrid、E-Class 與 HiAce 已含基本保險。每日 75,000 IDR 的全額保障方案（CDW）可將自負額降至 500,000 IDR。輪胎、玻璃與因疏忽造成的損壞不在保障範圍內。'],
                ],
                'tags' => ['insurance', 'asuransi', 'cdw', 'damage', 'kerusakan', 'excess'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_SERVICES,
                'title' => 'Bantuan darurat 24 jam',
                'image_url' => '/images/services/support.webp',
                'body' => 'Tim kami siap membantu 24 jam jika mobil mogok, ban bocor, atau terjadi kecelakaan. Hubungi nomor darurat yang tertera di kunci mobil; kami akan mengirim bantuan atau mobil pengganti untuk wilayah Bali, biasanya dalam 60–90 menit.',
                'translations' => [
                    'en' => ['title' => '24-hour roadside support', 'body' => 'Our team is on call 24 hours if the car breaks down, a tyre goes flat or there is an accident. Call the emergency number printed on your key tag and we will send help or a replacement car anywhere in Bali, usually within 60–90 minutes.'],
                    'ja' => ['title' => '24時間ロードサービス', 'body' => '故障、パンク、事故の際は24時間体制でサポートします。キータグに記載の緊急番号へご連絡いただければ、バリ島内であれば通常60〜90分以内に救援または代車を手配します。'],
                    'th' => ['title' => 'บริการช่วยเหลือฉุกเฉิน 24 ชั่วโมง', 'body' => 'ทีมงานพร้อมให้ความช่วยเหลือ 24 ชั่วโมงหากรถเสีย ยางแบน หรือเกิดอุบัติเหตุ โทรไปที่เบอร์ฉุกเฉินบนป้ายกุญแจ เราจะส่งความช่วยเหลือหรือรถทดแทนไปทั่วบาหลี โดยปกติภายใน 60–90 นาที'],
                    'zh' => ['title' => '24 小時道路救援', 'body' => '若車輛故障、爆胎或發生事故，我們的團隊 24 小時待命。請撥打鑰匙吊牌上的緊急電話，我們會派人協助或提供替代車輛，峇里島境內通常在 60–90 分鐘內抵達。'],
                ],
                'tags' => ['support', 'breakdown', 'emergency', 'darurat', 'roadside', 'accident', 'mogok'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_PACKAGES,
                'title' => 'Paket wisata Bali dengan sopir',
                'image_url' => '/images/services/tour.webp',
                'body' => 'Paket 10 jam dengan sopir untuk rute populer seperti Ubud–Tegallalang–Tirta Empul, Uluwatu–Pantai Padang Padang, atau Kintamani–Batur. Tersedia dengan semua mobil; harga mengikuti tarif mobil ditambah sopir, dengan bensin, tol, dan parkir ditanggung penyewa. Sopir akan membantu mengatur urutan tujuan agar perjalanan efisien.',
                'translations' => [
                    'en' => ['title' => 'Bali tour packages with a driver', 'body' => 'A 10-hour chauffeured package for popular routes such as Ubud–Tegallalang–Tirta Empul, Uluwatu–Padang Padang Beach, or Kintamani–Batur. Available with every car; the price follows the car rate plus the driver, with fuel, tolls and parking paid by the renter. Your driver can help sequence the stops so the day runs smoothly.'],
                    'ja' => ['title' => 'ドライバー付きバリ島ツアープラン', 'body' => 'ウブド〜テガララン〜ティルタ・エンプル、ウルワツ〜パダンパダンビーチ、キンタマーニ〜バトゥールなど人気ルートを巡る10時間のドライバー付きプランです。全車両でご利用いただけ、料金は車両料金にドライバー料金を加えたもので、燃料・高速料金・駐車料金はお客様負担です。ドライバーが効率のよい訪問順をご案内します。'],
                    'th' => ['title' => 'แพ็กเกจทัวร์บาหลีพร้อมคนขับ', 'body' => 'แพ็กเกจพร้อมคนขับ 10 ชั่วโมงสำหรับเส้นทางยอดนิยม เช่น อูบุด–เตกัลลาลัง–ติร์ตาเอ็มปุล, อูลูวาตู–หาดปาดังปาดัง หรือคินตามานี–บาตูร์ ใช้ได้กับรถทุกคัน ราคาเท่ากับอัตราค่าเช่ารถรวมคนขับ โดยค่าน้ำมัน ค่าทางด่วน และค่าจอดรถผู้เช่าเป็นผู้ชำระ คนขับช่วยจัดลำดับจุดแวะเพื่อให้การเดินทางราบรื่น'],
                    'zh' => ['title' => '含司機峇里島旅遊方案', 'body' => '10 小時含司機的包車方案，適合熱門路線，例如烏布–德格拉朗–聖泉寺、烏魯瓦圖–帕當帕當海灘，或京打馬尼–巴杜爾。所有車款皆可選用，價格為車輛費率加上司機費用，油資、過路費與停車費由承租人負擔。司機可協助安排停靠順序，讓行程更順暢。'],
                ],
                'tags' => ['package', 'paket', 'tour', 'wisata', 'ubud', 'uluwatu', 'kintamani', 'route', 'rute'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_PACKAGES,
                'title' => 'Diskon sewa mingguan dan bulanan',
                'image_url' => '/images/services/monthly.webp',
                'body' => 'Sewa 7 hari atau lebih mendapat diskon 10% dari tarif harian, dan sewa 30 hari atau lebih diskon 25%. Diskon dihitung otomatis saat tim kami mengonfirmasi reservasi. Untuk sewa lebih dari 30 hari, silakan hubungi staf kami untuk penawaran khusus.',
                'translations' => [
                    'en' => ['title' => 'Weekly and monthly discounts', 'body' => 'Rentals of 7 days or more get 10% off the daily rate, and rentals of 30 days or more get 25% off. Discounts are applied when our team confirms the reservation. For rentals longer than 30 days, please contact our staff for a special quote.'],
                    'ja' => ['title' => '週割・月割プラン', 'body' => '7日以上のレンタルは日額料金から10%引き、30日以上は25%引きです。割引はスタッフが予約を確認する際に適用されます。30日を超える長期レンタルは、スタッフまでお問い合わせください。'],
                    'th' => ['title' => 'ส่วนลดรายสัปดาห์และรายเดือน', 'body' => 'การเช่าตั้งแต่ 7 วันขึ้นไปลด 10% จากอัตรารายวัน และการเช่าตั้งแต่ 30 วันขึ้นไปลด 25% ส่วนลดจะมีผลเมื่อทีมงานยืนยันการจอง สำหรับการเช่าที่นานกว่า 30 วัน กรุณาติดต่อทีมงานเพื่อขอใบเสนอราคาพิเศษ'],
                    'zh' => ['title' => '週租與月租折扣', 'body' => '租期 7 天以上，日租金享 10% 折扣；租期 30 天以上享 25% 折扣。折扣將於我們的團隊確認預約時套用。租期超過 30 天，請聯絡工作人員取得專屬報價。'],
                ],
                'tags' => ['discount', 'diskon', 'weekly', 'monthly', 'mingguan', 'bulanan', 'long term'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Syarat dan dokumen sewa',
                'body' => 'Penyewa minimal berusia 21 tahun dan memiliki SIM A yang masih berlaku minimal 1 tahun. Wisatawan asing wajib membawa paspor dan SIM Internasional (IDP) dengan SIM negara asal. WNI cukup menunjukkan KTP dan SIM A. Deposit Rp 1.000.000 untuk mobil biasa dan Rp 5.000.000 untuk mobil premium, dikembalikan saat mobil dikembalikan dalam kondisi baik.',
                'translations' => [
                    'en' => ['title' => 'Rental requirements and documents', 'body' => 'Renters must be at least 21 years old and hold a valid driving licence for at least 1 year. Foreign visitors must bring their passport and an International Driving Permit (IDP) with their home licence. Indonesian renters need an ID card (KTP) and a Class A licence (SIM A). A deposit of IDR 1,000,000 applies to standard cars and IDR 5,000,000 to premium cars, refunded when the car is returned in good condition.'],
                    'ja' => ['title' => 'ご利用条件と必要書類', 'body' => 'ご利用には21歳以上で、有効な運転免許を1年以上お持ちであることが必要です。外国人のお客様はパスポートと、母国の免許証に加えて国際運転免許証（IDP）をご持参ください。インドネシア国籍の方はKTPとSIM Aが必要です。保証金は一般車1,000,000 IDR、プレミアム車5,000,000 IDRで、車両を良好な状態で返却いただいた際に返金します。'],
                    'th' => ['title' => 'คุณสมบัติผู้เช่าและเอกสาร', 'body' => 'ผู้เช่าต้องมีอายุไม่ต่ำกว่า 21 ปี และถือใบขับขี่ที่ยังไม่หมดอายุไม่น้อยกว่า 1 ปี ชาวต่างชาติต้องนำหนังสือเดินทางและใบอนุญาตขับขี่ระหว่างประเทศ (IDP) พร้อมใบขับขี่ของประเทศตนเอง ผู้เช่าชาวอินโดนีเซียต้องมีบัตรประชาชน (KTP) และใบขับขี่ประเภท A (SIM A) เงินมัดจำ 1,000,000 IDR สำหรับรถทั่วไป และ 5,000,000 IDR สำหรับรถพรีเมียม คืนให้เมื่อส่งคืนรถในสภาพดี'],
                    'zh' => ['title' => '租車資格與應備文件', 'body' => '承租人須年滿 21 歲，且持有效駕照至少 1 年。外國旅客須攜帶護照與國際駕照（IDP），並附上本國駕照。印尼籍承租人須提供身分證（KTP）與 A 類駕照（SIM A）。一般車款押金為 1,000,000 IDR，高級車款為 5,000,000 IDR，於車輛狀況良好歸還時退還。'],
                ],
                'tags' => ['requirements', 'syarat', 'documents', 'license', 'sim', 'idp', 'deposit', 'age', 'umur'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Jam sewa dan keterlambatan pengembalian',
                'body' => 'Satu hari sewa berarti 24 jam sejak waktu pengambilan. Konter kami buka pukul 07:00–21:00. Keterlambatan hingga 3 jam dikenakan 10% dari tarif harian per jam, dan lebih dari 3 jam dihitung satu hari penuh. Serah terima di luar jam konter (21:00–07:00) bisa diatur dengan biaya Rp 100.000.',
                'translations' => [
                    'en' => ['title' => 'Rental hours and late returns', 'body' => 'One rental day is 24 hours from the pick-up time. Our counter is open from 7:00 AM to 9:00 PM. Returns up to 3 hours late are charged 10% of the daily rate per hour, and anything beyond 3 hours counts as a full extra day. After-hours handover (9:00 PM to 7:00 AM) can be arranged for IDR 100,000.'],
                    'ja' => ['title' => 'レンタル時間と返却遅延', 'body' => 'レンタルの1日は受取時刻から24時間です。カウンターの営業時間は7:00〜21:00です。3時間までの遅延は1時間あたり日額の10%、3時間を超えると1日分が加算されます。営業時間外（21:00〜7:00）の受け渡しは100,000 IDRで手配できます。'],
                    'th' => ['title' => 'เวลาเช่าและการคืนรถล่าช้า', 'body' => 'หนึ่งวันเช่าคือ 24 ชั่วโมงนับจากเวลารับรถ เคาน์เตอร์เปิดให้บริการเวลา 7:00 ถึง 21:00 น. การคืนรถล่าช้าไม่เกิน 3 ชั่วโมง คิดชั่วโมงละ 10% ของอัตรารายวัน และหากเกิน 3 ชั่วโมงจะนับเป็นเพิ่มอีกหนึ่งวันเต็ม สามารถจัดการรับ-ส่งรถนอกเวลาทำการ (21:00 ถึง 7:00 น.) ได้ในราคา 100,000 IDR'],
                    'zh' => ['title' => '租車時間與逾時還車', 'body' => '一個租車日為自取車時間起算 24 小時。櫃檯營業時間為上午 7:00 至晚上 9:00。逾時 3 小時內，每小時收取日租金的 10%；超過 3 小時則以多一整天計算。營業時間外（晚上 9:00 至上午 7:00）的交車可安排，費用為 100,000 IDR。'],
                ],
                'tags' => ['hours', 'jam', 'late', 'terlambat', 'return', 'pengembalian', 'after hours'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Bahan bakar, tol, dan parkir',
                'body' => 'Mobil diserahkan dengan bensin penuh dan harus dikembalikan penuh (full-to-full). Jika kurang, kami mengisi dan menagih biaya bensin ditambah biaya layanan Rp 50.000. Tol, parkir, dan denda lalu lintas selama masa sewa sepenuhnya menjadi tanggung jawab penyewa. Jarak tempuh tanpa batas di dalam Bali.',
                'translations' => [
                    'en' => ['title' => 'Fuel, tolls and parking', 'body' => 'The car is handed over with a full tank and must be returned full (full-to-full). If it is short, we refuel and charge the fuel plus a IDR 50,000 service fee. Tolls, parking and any traffic fines during the rental are the renter\'s responsibility. Mileage is unlimited within Bali.'],
                    'ja' => ['title' => '燃料・高速料金・駐車料金', 'body' => '車両は満タンでお渡しし、満タンで返却いただきます（満タン返し）。不足している場合は当社で給油し、燃料代に手数料50,000 IDRを加えて請求します。レンタル期間中の高速料金、駐車料金、交通違反の罰金はお客様の負担です。バリ島内は走行距離無制限です。'],
                    'th' => ['title' => 'น้ำมัน ค่าทางด่วน และค่าจอดรถ', 'body' => 'รถจะส่งมอบพร้อมน้ำมันเต็มถังและต้องคืนเต็มถังเช่นกัน (เต็มต่อเต็ม) หากน้ำมันขาด เราจะเติมให้และเรียกเก็บค่าน้ำมันพร้อมค่าบริการ 50,000 IDR ค่าทางด่วน ค่าจอดรถ และค่าปรับจราจรระหว่างการเช่าเป็นความรับผิดชอบของผู้เช่า ไม่จำกัดระยะทางภายในบาหลี'],
                    'zh' => ['title' => '油資、過路費與停車費', 'body' => '車輛交車時為加滿油，歸還時也須加滿油（滿油交、滿油還）。若油量不足，我們會代為加油，並收取油資加 50,000 IDR 服務費。租期內的過路費、停車費與交通罰單由承租人負責。峇里島境內不限里程。'],
                ],
                'tags' => ['fuel', 'bensin', 'toll', 'tol', 'parking', 'parkir', 'mileage', 'fine', 'denda'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Kebijakan pembatalan',
                'body' => 'Pembatalan gratis hingga 48 jam sebelum waktu pengambilan. Pembatalan dalam 48 jam terakhir dikenakan biaya 50% dari tarif satu hari. Tidak hadir tanpa pemberitahuan (no-show) dikenakan biaya satu hari penuh. Ubah tanggal gratis satu kali selama mobil masih tersedia.',
                'translations' => [
                    'en' => ['title' => 'Cancellation policy', 'body' => 'Free cancellation up to 48 hours before pick-up. Cancellations within 48 hours are charged 50% of one day\'s rate. A no-show is charged one full day. One free date change is allowed as long as the car is still available.'],
                    'ja' => ['title' => 'キャンセルポリシー', 'body' => '受取の48時間前まで無料でキャンセルいただけます。48時間以内のキャンセルは1日分の料金の50%が発生します。無連絡のキャンセル（ノーショー）は1日分の全額を請求します。車両に空きがある限り、日程変更は1回まで無料です。'],
                    'th' => ['title' => 'นโยบายการยกเลิก', 'body' => 'ยกเลิกฟรีได้ก่อนเวลารับรถ 48 ชั่วโมง การยกเลิกภายใน 48 ชั่วโมงคิด 50% ของอัตราหนึ่งวัน หากไม่มารับรถ (no-show) คิดหนึ่งวันเต็ม เปลี่ยนวันที่ได้ฟรีหนึ่งครั้ง หากยังมีรถว่าง'],
                    'zh' => ['title' => '取消政策', 'body' => '取車前 48 小時之前可免費取消。48 小時內取消，收取一天租金的 50%。未到場（no-show）則收取一整天租金。只要車輛仍有空檔，可免費更改日期一次。'],
                ],
                'tags' => ['cancellation', 'pembatalan', 'refund', 'no-show', 'reschedule'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Jika terjadi kecelakaan atau kerusakan',
                'body' => 'Hentikan mobil di tempat aman, jangan memindahkan kendaraan bila ada korban, dan segera hubungi bantuan darurat 24 jam kami. Laporkan kejadian dalam 1 jam dan jangan menandatangani apa pun dengan pihak lain tanpa konfirmasi tim kami. Kecelakaan akibat mengemudi di bawah pengaruh alkohol atau obat-obatan tidak ditanggung asuransi.',
                'translations' => [
                    'en' => ['title' => 'If there is an accident or damage', 'body' => 'Stop in a safe place, do not move the vehicle if anyone is injured, and call our 24-hour emergency support right away. Report the incident within 1 hour and do not sign anything with another party without confirming with our team. Accidents caused by driving under the influence of alcohol or drugs are not covered by insurance.'],
                    'ja' => ['title' => '事故・故障が起きたとき', 'body' => '安全な場所に停車し、負傷者がいる場合は車を動かさず、すぐに24時間の緊急サポートへご連絡ください。1時間以内にご報告いただき、当社に確認せずに相手方と書類に署名しないでください。飲酒や薬物の影響下での運転による事故は保険の対象外です。'],
                    'th' => ['title' => 'หากเกิดอุบัติเหตุหรือความเสียหาย', 'body' => 'จอดในที่ปลอดภัย อย่าเคลื่อนย้ายรถหากมีผู้บาดเจ็บ และโทรหาทีมช่วยเหลือฉุกเฉิน 24 ชั่วโมงของเราทันที แจ้งเหตุภายใน 1 ชั่วโมง และอย่าลงนามในเอกสารใดกับอีกฝ่ายโดยไม่ยืนยันกับทีมงานของเรา อุบัติเหตุที่เกิดจากการขับขี่ภายใต้ฤทธิ์แอลกอฮอล์หรือยาเสพติดไม่อยู่ในความคุ้มครองของประกันภัย'],
                    'zh' => ['title' => '發生事故或車損時', 'body' => '請在安全的地方停車；若有人受傷，請勿移動車輛，並立即撥打我們的 24 小時緊急支援專線。請於 1 小時內通報，且未與我們的團隊確認前，請勿與對方簽署任何文件。酒後或服用藥物後駕駛所造成的事故，不在保險理賠範圍內。'],
                ],
                'tags' => ['accident', 'kecelakaan', 'damage', 'insurance', 'emergency', 'darurat'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bolehkah wisatawan asing menyetir sendiri?',
                'body' => 'Boleh, selama membawa paspor, SIM dari negara asal, dan SIM Internasional (IDP) yang berlaku. Mengemudi di Bali berada di lajur kiri dengan banyak sepeda motor, jadi kami menyarankan Anda memilih mobil otomatis atau menambah sopir jika belum terbiasa.',
                'translations' => [
                    'en' => ['title' => 'Can foreign visitors drive themselves?', 'body' => 'Yes, as long as you bring your passport, your home-country licence and a valid International Driving Permit (IDP). Driving in Bali is on the left with lots of motorbikes, so we suggest choosing an automatic or adding a driver if you are not used to it.'],
                    'ja' => ['title' => '外国人観光客は自分で運転できますか？', 'body' => 'パスポート、母国の運転免許証、有効な国際運転免許証（IDP）をお持ちであれば運転できます。バリ島は左側通行でバイクが多いため、不慣れな方はオートマチック車の選択やドライバーの追加をおすすめします。'],
                    'th' => ['title' => 'นักท่องเที่ยวต่างชาติขับรถเองได้หรือไม่', 'body' => 'ได้ หากนำหนังสือเดินทาง ใบขับขี่ของประเทศตนเอง และใบอนุญาตขับขี่ระหว่างประเทศ (IDP) ที่ยังไม่หมดอายุมาด้วย การขับขี่ในบาหลีใช้ช่องทางด้านซ้ายและมีมอเตอร์ไซค์จำนวนมาก จึงแนะนำให้เลือกรถเกียร์อัตโนมัติหรือเพิ่มคนขับหากไม่คุ้นเคย'],
                    'zh' => ['title' => '外國旅客可以自駕嗎？', 'body' => '可以，只要攜帶護照、本國駕照與有效的國際駕照（IDP）即可。峇里島靠左行駛且機車很多，若您不習慣，建議選擇自排車或加購司機。'],
                ],
                'tags' => ['foreign', 'tourist', 'self-drive', 'lepas kunci', 'idp', 'license'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bolehkah membawa mobil ke luar Bali?',
                'body' => 'Mobil dapat dibawa ke Jawa melalui kapal feri Gilimanuk–Ketapang dengan persetujuan tertulis dari kami minimal 3 hari sebelumnya dan biaya tambahan Rp 300.000 per hari. Perjalanan ke pulau lain seperti Lombok tidak diperbolehkan.',
                'translations' => [
                    'en' => ['title' => 'Can I take the car outside Bali?', 'body' => 'The car can go to Java via the Gilimanuk–Ketapang ferry with our written approval at least 3 days in advance and an extra fee of IDR 300,000 per day. Trips to other islands such as Lombok are not permitted.'],
                    'ja' => ['title' => 'バリ島の外へ車を持ち出せますか？', 'body' => 'ギリマヌク〜ケタパンのフェリーでジャワ島へ行くことは、3日前までの当社の書面による承認と、1日300,000 IDRの追加料金で可能です。ロンボクなど他の島への持ち出しはできません。'],
                    'th' => ['title' => 'นำรถออกนอกบาหลีได้หรือไม่', 'body' => 'สามารถนำรถไปเกาะชวาผ่านเรือเฟอร์รี่กิลิมานุก–เกตาปังได้ โดยต้องได้รับอนุมัติเป็นลายลักษณ์อักษรจากเราล่วงหน้าอย่างน้อย 3 วัน และมีค่าธรรมเนียมเพิ่มวันละ 300,000 IDR ไม่อนุญาตให้นำรถไปเกาะอื่น เช่น ลอมบอก'],
                    'zh' => ['title' => '可以把車開出峇里島嗎？', 'body' => '經我們事先至少 3 天書面核准，並加收每日 300,000 IDR 費用，車輛可搭乘吉利馬奴克–克打邦渡輪前往爪哇島。不得前往龍目島等其他島嶼。'],
                ],
                'tags' => ['java', 'jawa', 'ferry', 'outside bali', 'luar bali', 'lombok'],
            ],
            [
                'category' => RentalKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bagaimana cara pembayaran?',
                'body' => 'Permintaan reservasi di website tidak memerlukan pembayaran. Setelah tim kami mengonfirmasi ketersediaan, Anda akan menerima instruksi pembayaran lewat WhatsApp atau email. Kami menerima transfer bank, kartu kredit, dan tunai saat serah terima; deposit dibayar saat pengambilan mobil.',
                'translations' => [
                    'en' => ['title' => 'How do I pay?', 'body' => 'A reservation request on the website needs no payment. Once our team confirms availability, you will receive payment instructions by WhatsApp or email. We accept bank transfer, credit card, and cash at handover; the deposit is paid when you collect the car.'],
                    'ja' => ['title' => 'お支払い方法は？', 'body' => 'ウェブサイトからの予約リクエストにお支払いは不要です。スタッフが空車を確認した後、WhatsAppまたはメールでお支払い方法をご案内します。銀行振込、クレジットカード、お受け渡し時の現金に対応しており、保証金は車両のお受け取り時にお支払いいただきます。'],
                    'th' => ['title' => 'ชำระเงินอย่างไร', 'body' => 'การส่งคำขอจองบนเว็บไซต์ไม่ต้องชำระเงิน เมื่อทีมงานยืนยันว่ามีรถว่างแล้ว คุณจะได้รับวิธีการชำระเงินทาง WhatsApp หรืออีเมล เรารับโอนเงินผ่านธนาคาร บัตรเครดิต และเงินสดเมื่อรับรถ โดยเงินมัดจำชำระเมื่อมารับรถ'],
                    'zh' => ['title' => '如何付款？', 'body' => '在網站上送出預約申請無須付款。待我們的團隊確認車況後，會透過 WhatsApp 或電子郵件提供付款方式。我們接受銀行轉帳、信用卡，以及交車時的現金；押金於取車時支付。'],
                ],
                'tags' => ['payment', 'pembayaran', 'transfer', 'credit card', 'cash', 'deposit'],
            ],
        ];

        $sort = 0;
        foreach ($items as $item) {
            $rental->knowledgeItems()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category' => $item['category'],
                    'body' => $item['body'],
                    'translations' => $item['translations'],
                    'tags' => $item['tags'],
                    'image_url' => $item['image_url'] ?? null,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
        }
    }
}
