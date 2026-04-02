# 실시간 경매 플랫폼 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Laravel 13.x + Reverb WebSocket 기반 실시간 경매 플랫폼 구축 (입찰, 자동연장, 낙찰알림, 이니시스 결제)

**Architecture:** Laravel 모놀리식 아키텍처. Blade + Alpine.js로 프론트엔드, Reverb WebSocket으로 실시간 입찰, Queue로 알림/이미지 비동기 처리, Scheduler로 경매 자동 종료/활성화.

**Tech Stack:** Laravel 13.x, Blade, Tailwind CSS 3.x, Alpine.js 3.x, Laravel Reverb, Laravel Echo, Laravel Breeze, Intervention Image, 이니시스 PG (INIStdPay)

**Spec:** `docs/superpowers/specs/2026-04-02-live-auction-platform-design.md`

---

## File Structure

```
live-auction-bidding-platform/
├── app/
│   ├── Console/Commands/
│   │   ├── CloseExpiredAuctions.php
│   │   └── ActivatePendingAuctions.php
│   ├── Events/
│   │   ├── BidPlaced.php
│   │   ├── AuctionEnded.php
│   │   ├── AuctionExtended.php
│   │   └── ViewerCountUpdated.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuctionController.php
│   │   │   ├── BidController.php
│   │   │   ├── BuyNowController.php
│   │   │   ├── AutoBidController.php
│   │   │   ├── QuestionController.php
│   │   │   ├── MyBidController.php
│   │   │   ├── MyAuctionController.php
│   │   │   ├── InquiryController.php
│   │   │   ├── PaymentController.php
│   │   │   ├── NotificationController.php
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php
│   │   │       ├── CategoryController.php
│   │   │       ├── AuctionController.php
│   │   │       ├── UserController.php
│   │   │       ├── InquiryController.php
│   │   │       └── PaymentController.php
│   │   ├── Middleware/
│   │   │   └── AdminMiddleware.php
│   │   └── Requests/
│   │       ├── StoreAuctionRequest.php
│   │       ├── UpdateAuctionRequest.php
│   │       ├── StoreBidRequest.php
│   │       └── StoreAutoBidRequest.php
│   ├── Models/
│   │   ├── User.php (modify)
│   │   ├── Auction.php
│   │   ├── AuctionImage.php
│   │   ├── Bid.php
│   │   ├── AutoBid.php
│   │   ├── AuctionViewer.php
│   │   ├── AuctionQuestion.php
│   │   ├── Category.php
│   │   ├── Inquiry.php
│   │   ├── InquiryMessage.php
│   │   └── Payment.php
│   ├── Notifications/
│   │   ├── AuctionWonNotification.php
│   │   └── AuctionSoldNotification.php
│   ├── Services/
│   │   └── AutoBidService.php
│   └── Jobs/
│       └── ResizeAuctionImage.php
├── database/
│   ├── migrations/
│   │   ├── xxxx_add_role_to_users_table.php
│   │   ├── xxxx_create_categories_table.php
│   │   ├── xxxx_create_auctions_table.php
│   │   ├── xxxx_create_auction_images_table.php
│   │   ├── xxxx_create_bids_table.php
│   │   ├── xxxx_create_auto_bids_table.php
│   │   ├── xxxx_create_auction_viewers_table.php
│   │   ├── xxxx_create_auction_questions_table.php
│   │   ├── xxxx_create_inquiries_table.php
│   │   ├── xxxx_create_inquiry_messages_table.php
│   │   └── xxxx_create_payments_table.php
│   ├── factories/
│   │   ├── AuctionFactory.php
│   │   ├── BidFactory.php
│   │   └── CategoryFactory.php
│   └── seeders/
│       ├── CategorySeeder.php
│       └── AdminUserSeeder.php
├── resources/views/
│   ├── layouts/app.blade.php
│   ├── auctions/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   ├── edit.blade.php
│   │   └── show.blade.php
│   ├── my/
│   │   ├── bids.blade.php
│   │   ├── auctions.blade.php
│   │   └── payments.blade.php
│   ├── inquiries/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── payments/
│   │   └── checkout.blade.php
│   ├── notifications/
│   │   └── index.blade.php
│   ├── admin/
│   │   ├── dashboard.blade.php
│   │   ├── categories/index.blade.php
│   │   ├── auctions/index.blade.php
│   │   ├── users/index.blade.php
│   │   ├── inquiries/index.blade.php
│   │   ├── inquiries/show.blade.php
│   │   └── payments/index.blade.php
│   └── components/
│       ├── auction-card.blade.php
│       ├── bid-form.blade.php
│       ├── countdown.blade.php
│       ├── image-gallery.blade.php
│       └── notification-bell.blade.php
├── routes/
│   ├── web.php (modify)
│   └── channels.php (modify)
└── tests/
    └── Feature/
        ├── AuctionTest.php
        ├── BidTest.php
        ├── AutoBidTest.php
        ├── BuyNowTest.php
        ├── AuctionSchedulerTest.php
        ├── NotificationTest.php
        ├── QuestionTest.php
        ├── InquiryTest.php
        ├── PaymentTest.php
        └── Admin/
            ├── CategoryTest.php
            ├── AuctionManagementTest.php
            ├── UserManagementTest.php
            └── DashboardTest.php
```

---

## Step 1: 프로젝트 초기 설정

### Task 1: Laravel 프로젝트 생성 및 패키지 설치

**Files:**
- Create: `live-auction-bidding-platform/` (Laravel project)

- [ ] **Step 1: Laravel 13.x 프로젝트 생성**

```bash
cd /home/kagla
composer create-project laravel/laravel live-auction-bidding-platform
cd live-auction-bidding-platform
```

- [ ] **Step 2: Laravel Breeze 설치 (Blade)**

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install && npm run build
```

- [ ] **Step 3: .env 설정**

`.env` 파일을 수정:

```env
APP_NAME="BidWar"
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb
```

- [ ] **Step 4: Laravel Reverb 설치 (Broadcasting)**

```bash
php artisan install:broadcasting
```

설치 과정에서 Reverb 선택. `.env`에 REVERB_APP_ID, REVERB_APP_KEY 등 자동 추가됨.

- [ ] **Step 5: Queue 테이블 생성**

```bash
php artisan queue:table
php artisan migrate
```

- [ ] **Step 6: Intervention Image 설치**

```bash
composer require intervention/image-with-gd
```

- [ ] **Step 7: 스토리지 심볼릭 링크 생성**

```bash
php artisan storage:link
```

- [ ] **Step 8: 동작 확인**

```bash
php artisan serve
```

Run: 브라우저에서 `http://localhost:8000` 접속, 회원가입/로그인 확인

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -m "chore: initial Laravel 13.x project with Breeze, Reverb, Queue"
```

---

## Step 2: 데이터베이스 스키마 & 모델

### Task 2: users 테이블에 role 컬럼 추가

**Files:**
- Create: `database/migrations/xxxx_add_role_to_users_table.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/UserRoleTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/UserRoleTest.php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_default_role(): void
    {
        $user = User::factory()->create();
        $this->assertEquals('user', $user->role);
    }

    public function test_user_can_be_admin(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->assertEquals('admin', $user->role);
        $this->assertTrue($user->isAdmin());
    }

    public function test_regular_user_is_not_admin(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->isAdmin());
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/UserRoleTest.php`
Expected: FAIL — role 컬럼 없음

- [ ] **Step 3: 마이그레이션 생성 및 작성**

```bash
php artisan make:migration add_role_to_users_table --table=users
```

```php
// database/migrations/xxxx_add_role_to_users_table.php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->enum('role', ['user', 'admin'])->default('user')->after('password');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn('role');
    });
}
```

- [ ] **Step 4: User 모델 수정**

```php
// app/Models/User.php — fillable 배열에 'role' 추가, isAdmin() 메서드 추가
protected $fillable = [
    'name',
    'email',
    'password',
    'role',
];

protected $attributes = [
    'role' => 'user',
];

public function isAdmin(): bool
{
    return $this->role === 'admin';
}
```

- [ ] **Step 5: 마이그레이션 실행 및 테스트 통과 확인**

```bash
php artisan migrate
php artisan test tests/Feature/UserRoleTest.php
```

Expected: 3 tests PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/*add_role* app/Models/User.php tests/Feature/UserRoleTest.php
git commit -m "feat: add role column to users table with isAdmin helper"
```

### Task 3: categories 테이블 및 모델

**Files:**
- Create: `database/migrations/xxxx_create_categories_table.php`
- Create: `app/Models/Category.php`
- Create: `database/factories/CategoryFactory.php`
- Create: `database/seeders/CategorySeeder.php`
- Test: `tests/Feature/Admin/CategoryTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/Admin/CategoryTest.php
<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created(): void
    {
        $category = Category::create([
            'name' => '전자제품',
            'slug' => 'electronics',
            'description' => '전자제품 카테고리',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('categories', ['slug' => 'electronics']);
        $this->assertEquals('전자제품', $category->name);
    }

    public function test_active_scope_filters_inactive(): void
    {
        Category::create(['name' => '활성', 'slug' => 'active', 'is_active' => true]);
        Category::create(['name' => '비활성', 'slug' => 'inactive', 'is_active' => false]);

        $this->assertCount(1, Category::active()->get());
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/Admin/CategoryTest.php`
Expected: FAIL — categories 테이블 없음

- [ ] **Step 3: 마이그레이션, 모델, 팩토리, 시더 생성**

```bash
php artisan make:model Category -mfs
```

```php
// database/migrations/xxxx_create_categories_table.php
public function up(): void
{
    Schema::create('categories', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('slug')->unique();
        $table->text('description')->nullable();
        $table->integer('sort_order')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
}
```

```php
// app/Models/Category.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
```

```php
// database/factories/CategoryFactory.php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->word();
        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(),
            'sort_order' => $this->faker->numberBetween(0, 10),
            'is_active' => true,
        ];
    }
}
```

```php
// database/seeders/CategorySeeder.php
<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => '전자제품', 'slug' => 'electronics', 'sort_order' => 1],
            ['name' => '패션', 'slug' => 'fashion', 'sort_order' => 2],
            ['name' => '가구/인테리어', 'slug' => 'furniture', 'sort_order' => 3],
            ['name' => '스포츠/레저', 'slug' => 'sports', 'sort_order' => 4],
            ['name' => '도서/음반', 'slug' => 'books', 'sort_order' => 5],
            ['name' => '기타', 'slug' => 'etc', 'sort_order' => 99],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
```

- [ ] **Step 4: 마이그레이션 실행 및 테스트 통과 확인**

```bash
php artisan migrate
php artisan test tests/Feature/Admin/CategoryTest.php
```

Expected: 2 tests PASS

- [ ] **Step 5: 시더 실행 확인**

```bash
php artisan db:seed --class=CategorySeeder
```

- [ ] **Step 6: Commit**

```bash
git add app/Models/Category.php database/migrations/*categories* database/factories/CategoryFactory.php database/seeders/CategorySeeder.php tests/Feature/Admin/CategoryTest.php
git commit -m "feat: add categories table with model, factory, seeder"
```

### Task 4: auctions, auction_images, bids, auto_bids, auction_viewers 테이블 및 모델

**Files:**
- Create: 5개 마이그레이션, 5개 모델, `AuctionFactory.php`, `BidFactory.php`
- Modify: `app/Models/User.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/AuctionTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuctionTest extends TestCase
{
    use RefreshDatabase;

    public function test_auction_belongs_to_user_and_category(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $auction = Auction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $this->assertEquals($user->id, $auction->user->id);
        $this->assertEquals($category->id, $auction->category->id);
    }

    public function test_auction_has_many_images(): void
    {
        $auction = Auction::factory()->create();
        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'auctions/test.jpg',
            'sort_order' => 0,
        ]);

        $this->assertCount(1, $auction->images);
    }

    public function test_auction_has_many_bids(): void
    {
        $auction = Auction::factory()->create();
        $user = User::factory()->create();
        Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $user->id,
        ]);

        $this->assertCount(1, $auction->bids);
    }

    public function test_auction_is_active(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'active',
            'ends_at' => now()->addHours(2),
        ]);

        $this->assertTrue($auction->isActive());
    }

    public function test_ended_auction_is_not_active(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'ends_at' => now()->subHour(),
        ]);

        $this->assertFalse($auction->isActive());
    }

    public function test_user_has_many_auctions(): void
    {
        $user = User::factory()->create();
        Auction::factory()->create(['user_id' => $user->id]);

        $this->assertCount(1, $user->auctions);
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/AuctionTest.php`
Expected: FAIL — auctions 테이블 없음

- [ ] **Step 3: 마이그레이션 생성**

```bash
php artisan make:migration create_auctions_table
php artisan make:migration create_auction_images_table
php artisan make:migration create_bids_table
php artisan make:migration create_auto_bids_table
php artisan make:migration create_auction_viewers_table
```

```php
// create_auctions_table
public function up(): void
{
    Schema::create('auctions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->foreignId('category_id')->constrained()->onDelete('cascade');
        $table->string('title');
        $table->text('description');
        $table->decimal('starting_price', 12, 2);
        $table->decimal('current_price', 12, 2);
        $table->decimal('buy_now_price', 12, 2)->nullable();
        $table->decimal('bid_increment', 10, 2)->default(1000);
        $table->integer('bid_count')->default(0);
        $table->timestamp('starts_at');
        $table->timestamp('ends_at');
        $table->enum('status', ['pending', 'active', 'ended'])->default('pending');
        $table->foreignId('winner_id')->nullable()->constrained('users')->onDelete('set null');
        $table->timestamps();

        $table->index(['status', 'ends_at']);
        $table->index('user_id');
    });
}
```

```php
// create_auction_images_table
public function up(): void
{
    Schema::create('auction_images', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->string('path');
        $table->integer('sort_order')->default(0);
        $table->timestamps();
    });
}
```

```php
// create_bids_table
public function up(): void
{
    Schema::create('bids', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->decimal('amount', 12, 2);
        $table->boolean('is_auto_bid')->default(false);
        $table->timestamps();

        $table->index(['auction_id', 'created_at']);
        $table->index('user_id');
    });
}
```

```php
// create_auto_bids_table
public function up(): void
{
    Schema::create('auto_bids', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->decimal('max_amount', 12, 2);
        $table->boolean('is_active')->default(true);
        $table->timestamps();

        $table->unique(['auction_id', 'user_id']);
    });
}
```

```php
// create_auction_viewers_table
public function up(): void
{
    Schema::create('auction_viewers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->timestamp('last_seen_at');

        $table->unique(['auction_id', 'user_id']);
    });
}
```

- [ ] **Step 4: 모델 생성**

```php
// app/Models/Auction.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Auction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'title', 'description',
        'starting_price', 'current_price', 'buy_now_price',
        'bid_increment', 'bid_count', 'starts_at', 'ends_at',
        'status', 'winner_id',
    ];

    protected $casts = [
        'starting_price' => 'decimal:2',
        'current_price' => 'decimal:2',
        'buy_now_price' => 'decimal:2',
        'bid_increment' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(AuctionImage::class)->orderBy('sort_order');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    public function autoBids(): HasMany
    {
        return $this->hasMany(AutoBid::class);
    }

    public function viewers(): HasMany
    {
        return $this->hasMany(AuctionViewer::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AuctionQuestion::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->ends_at->isFuture();
    }

    public function timeRemaining(): string
    {
        if ($this->ends_at->isPast()) {
            return '종료';
        }
        return $this->ends_at->diffForHumans();
    }
}
```

```php
// app/Models/AuctionImage.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionImage extends Model
{
    protected $fillable = ['auction_id', 'path', 'sort_order'];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }
}
```

```php
// app/Models/Bid.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bid extends Model
{
    use HasFactory;

    protected $fillable = ['auction_id', 'user_id', 'amount', 'is_auto_bid'];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_auto_bid' => 'boolean',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
// app/Models/AutoBid.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoBid extends Model
{
    protected $fillable = ['auction_id', 'user_id', 'max_amount', 'is_active'];

    protected $casts = [
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
// app/Models/AuctionViewer.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionViewer extends Model
{
    public $timestamps = false;

    protected $fillable = ['auction_id', 'user_id', 'last_seen_at'];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

- [ ] **Step 5: User 모델에 관계 추가**

```php
// app/Models/User.php — 기존 코드에 추가
use Illuminate\Database\Eloquent\Relations\HasMany;

public function auctions(): HasMany
{
    return $this->hasMany(Auction::class);
}

public function bids(): HasMany
{
    return $this->hasMany(Bid::class);
}
```

- [ ] **Step 6: Factory 생성**

```php
// database/factories/AuctionFactory.php
<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuctionFactory extends Factory
{
    public function definition(): array
    {
        $startingPrice = $this->faker->numberBetween(10000, 1000000);
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'starting_price' => $startingPrice,
            'current_price' => $startingPrice,
            'buy_now_price' => $startingPrice * 2,
            'bid_increment' => 1000,
            'bid_count' => 0,
            'starts_at' => now(),
            'ends_at' => now()->addHours(24),
            'status' => 'active',
            'winner_id' => null,
        ];
    }
}
```

```php
// database/factories/BidFactory.php
<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BidFactory extends Factory
{
    public function definition(): array
    {
        return [
            'auction_id' => Auction::factory(),
            'user_id' => User::factory(),
            'amount' => $this->faker->numberBetween(10000, 1000000),
            'is_auto_bid' => false,
        ];
    }
}
```

- [ ] **Step 7: 마이그레이션 실행 및 테스트 통과**

```bash
php artisan migrate
php artisan test tests/Feature/AuctionTest.php
```

Expected: 6 tests PASS

- [ ] **Step 8: Commit**

```bash
git add app/Models/ database/migrations/ database/factories/ tests/Feature/AuctionTest.php
git commit -m "feat: add auction, bid, auto_bid, auction_image, auction_viewer models and migrations"
```

### Task 5: auction_questions, inquiries, inquiry_messages, payments 테이블 및 모델

**Files:**
- Create: 4개 마이그레이션, 4개 모델

- [ ] **Step 1: 마이그레이션 생성**

```bash
php artisan make:migration create_auction_questions_table
php artisan make:migration create_inquiries_table
php artisan make:migration create_inquiry_messages_table
php artisan make:migration create_payments_table
```

```php
// create_auction_questions_table
public function up(): void
{
    Schema::create('auction_questions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->text('question');
        $table->text('answer')->nullable();
        $table->timestamp('answered_at')->nullable();
        $table->timestamps();
    });
}
```

```php
// create_inquiries_table
public function up(): void
{
    Schema::create('inquiries', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('subject');
        $table->enum('status', ['open', 'closed'])->default('open');
        $table->timestamps();
    });
}
```

```php
// create_inquiry_messages_table
public function up(): void
{
    Schema::create('inquiry_messages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('inquiry_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->text('message');
        $table->timestamps();
    });
}
```

```php
// create_payments_table
public function up(): void
{
    Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('auction_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->decimal('amount', 12, 2);
        $table->string('pg_tid')->nullable();
        $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
        $table->timestamp('paid_at')->nullable();
        $table->timestamps();
    });
}
```

- [ ] **Step 2: 모델 생성**

```php
// app/Models/AuctionQuestion.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionQuestion extends Model
{
    protected $fillable = ['auction_id', 'user_id', 'question', 'answer', 'answered_at'];

    protected $casts = [
        'answered_at' => 'datetime',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
// app/Models/Inquiry.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    protected $fillable = ['user_id', 'subject', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(InquiryMessage::class);
    }
}
```

```php
// app/Models/InquiryMessage.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryMessage extends Model
{
    protected $fillable = ['inquiry_id', 'user_id', 'message'];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
// app/Models/Payment.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['auction_id', 'user_id', 'amount', 'pg_tid', 'status', 'paid_at'];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

- [ ] **Step 3: 마이그레이션 실행**

```bash
php artisan migrate
```

- [ ] **Step 4: AdminUserSeeder 생성**

```php
// database/seeders/AdminUserSeeder.php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => '관리자',
            'email' => 'admin@bidwar.kr',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }
}
```

```bash
php artisan db:seed --class=AdminUserSeeder
```

- [ ] **Step 5: Commit**

```bash
git add app/Models/ database/migrations/ database/seeders/AdminUserSeeder.php
git commit -m "feat: add auction_questions, inquiries, inquiry_messages, payments models"
```

---

## Step 3: 경매 상품 등록 & 목록 페이지

### Task 6: StoreAuctionRequest 검증 및 AuctionController (store)

**Files:**
- Create: `app/Http/Requests/StoreAuctionRequest.php`
- Create: `app/Http/Controllers/AuctionController.php`
- Create: `app/Jobs/ResizeAuctionImage.php`
- Modify: `routes/web.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/AuctionTest.php — 기존 파일에 메서드 추가
public function test_authenticated_user_can_create_auction(): void
{
    $user = User::factory()->create();
    $category = Category::factory()->create();

    $response = $this->actingAs($user)->post('/auctions', [
        'title' => '테스트 경매 상품',
        'description' => '상세 설명입니다.',
        'category_id' => $category->id,
        'starting_price' => 100000,
        'buy_now_price' => 500000,
        'bid_increment' => 10000,
        'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'images' => [
            \Illuminate\Http\UploadedFile::fake()->image('test.jpg', 800, 600),
        ],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('auctions', ['title' => '테스트 경매 상품']);
    $this->assertCount(1, Auction::first()->images);
}

public function test_guest_cannot_create_auction(): void
{
    $response = $this->post('/auctions', []);
    $response->assertRedirect('/login');
}

public function test_auction_requires_valid_fields(): void
{
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/auctions', []);

    $response->assertSessionHasErrors(['title', 'description', 'category_id', 'starting_price', 'bid_increment', 'starts_at', 'ends_at', 'images']);
}

public function test_auction_index_shows_active_auctions(): void
{
    $auction = Auction::factory()->create(['status' => 'active']);
    AuctionImage::create(['auction_id' => $auction->id, 'path' => 'test.jpg']);

    $response = $this->get('/auctions');

    $response->assertStatus(200);
    $response->assertSee($auction->title);
}

public function test_auction_index_filters_by_status(): void
{
    $active = Auction::factory()->create(['status' => 'active']);
    $ended = Auction::factory()->create(['status' => 'ended']);
    AuctionImage::create(['auction_id' => $active->id, 'path' => 'test.jpg']);
    AuctionImage::create(['auction_id' => $ended->id, 'path' => 'test.jpg']);

    $response = $this->get('/auctions?status=active');

    $response->assertStatus(200);
    $response->assertSee($active->title);
    $response->assertDontSee($ended->title);
}

public function test_auction_show_displays_details(): void
{
    $auction = Auction::factory()->create(['status' => 'active']);
    AuctionImage::create(['auction_id' => $auction->id, 'path' => 'test.jpg']);

    $response = $this->get("/auctions/{$auction->id}");

    $response->assertStatus(200);
    $response->assertSee($auction->title);
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/AuctionTest.php`
Expected: FAIL — 라우트, 컨트롤러 없음

- [ ] **Step 3: StoreAuctionRequest 작성**

```php
// app/Http/Requests/StoreAuctionRequest.php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAuctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|max:255',
            'description' => 'required',
            'images' => 'required|array|min:1',
            'images.*' => 'image|max:2048',
            'category_id' => 'required|exists:categories,id',
            'starting_price' => 'required|numeric|min:1000',
            'buy_now_price' => 'nullable|numeric|gt:starting_price',
            'bid_increment' => 'required|numeric|min:100',
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => '제목을 입력해주세요.',
            'images.required' => '최소 1장의 이미지를 업로드해주세요.',
            'images.*.max' => '이미지는 2MB 이하만 가능합니다.',
            'starting_price.min' => '시작가는 최소 1,000원 이상이어야 합니다.',
            'buy_now_price.gt' => '즉시구매가는 시작가보다 높아야 합니다.',
            'starts_at.after' => '시작 시간은 현재 이후여야 합니다.',
            'ends_at.after' => '종료 시간은 시작 시간 이후여야 합니다.',
        ];
    }
}
```

- [ ] **Step 4: ResizeAuctionImage Job 작성**

```php
// app/Jobs/ResizeAuctionImage.php
<?php

namespace App\Jobs;

use App\Models\AuctionImage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ResizeAuctionImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public AuctionImage $auctionImage
    ) {}

    public function handle(): void
    {
        $manager = new ImageManager(new Driver());
        $path = Storage::disk('public')->path($this->auctionImage->path);

        if (!file_exists($path)) {
            return;
        }

        // 원본을 1200px로 리사이징
        $image = $manager->read($path);
        $image->scaleDown(width: 1200);
        $image->save($path);

        // 썸네일 생성 (300px)
        $thumbPath = str_replace('auctions/', 'auctions/thumbs/', $this->auctionImage->path);
        Storage::disk('public')->makeDirectory('auctions/thumbs');
        $thumb = $manager->read($path);
        $thumb->scaleDown(width: 300);
        $thumb->save(Storage::disk('public')->path($thumbPath));
    }
}
```

- [ ] **Step 5: AuctionController 작성**

```php
// app/Http/Controllers/AuctionController.php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuctionRequest;
use App\Jobs\ResizeAuctionImage;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\AuctionViewer;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AuctionController extends Controller
{
    public function index(Request $request)
    {
        $query = Auction::with(['images', 'category', 'user'])
            ->withCount('bids');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'active');
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $auctions = $query->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('ends_at', 'asc')
            ->paginate(15);

        $categories = Category::active()->orderBy('sort_order')->get();

        return view('auctions.index', compact('auctions', 'categories'));
    }

    public function create()
    {
        $categories = Category::active()->orderBy('sort_order')->get();
        return view('auctions.create', compact('categories'));
    }

    public function store(StoreAuctionRequest $request)
    {
        $auction = Auction::create([
            'user_id' => auth()->id(),
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'starting_price' => $request->starting_price,
            'current_price' => $request->starting_price,
            'buy_now_price' => $request->buy_now_price,
            'bid_increment' => $request->bid_increment,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
            'status' => 'pending',
        ]);

        foreach ($request->file('images') as $index => $image) {
            $path = $image->store('auctions', 'public');
            $auctionImage = AuctionImage::create([
                'auction_id' => $auction->id,
                'path' => $path,
                'sort_order' => $index,
            ]);
            ResizeAuctionImage::dispatch($auctionImage);
        }

        return redirect()->route('auctions.show', $auction)
            ->with('success', '경매가 등록되었습니다!');
    }

    public function show(Auction $auction)
    {
        $auction->load(['images', 'category', 'user', 'bids.user', 'questions.user']);

        if (auth()->check()) {
            AuctionViewer::updateOrCreate(
                ['auction_id' => $auction->id, 'user_id' => auth()->id()],
                ['last_seen_at' => now()]
            );
        }

        $viewerCount = $auction->viewers()
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->count();

        return view('auctions.show', compact('auction', 'viewerCount'));
    }

    public function edit(Auction $auction)
    {
        $this->authorize('update', $auction);
        $categories = Category::active()->orderBy('sort_order')->get();
        return view('auctions.edit', compact('auction', 'categories'));
    }

    public function update(StoreAuctionRequest $request, Auction $auction)
    {
        $this->authorize('update', $auction);

        $auction->update($request->only([
            'title', 'description', 'category_id', 'starting_price',
            'buy_now_price', 'bid_increment', 'starts_at', 'ends_at',
        ]));

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('auctions', 'public');
                $auctionImage = AuctionImage::create([
                    'auction_id' => $auction->id,
                    'path' => $path,
                    'sort_order' => $auction->images()->count() + $index,
                ]);
                ResizeAuctionImage::dispatch($auctionImage);
            }
        }

        return redirect()->route('auctions.show', $auction)
            ->with('success', '경매가 수정되었습니다!');
    }
}
```

- [ ] **Step 6: 라우트 등록**

```php
// routes/web.php — 기존 auth 라우트 아래에 추가
use App\Http\Controllers\AuctionController;

// Public routes
Route::get('/', [AuctionController::class, 'index'])->name('home');
Route::get('/auctions', [AuctionController::class, 'index'])->name('auctions.index');
Route::get('/auctions/{auction}', [AuctionController::class, 'show'])->name('auctions.show');

// Auth routes
Route::middleware('auth')->group(function () {
    Route::get('/auctions/create', [AuctionController::class, 'create'])->name('auctions.create');
    Route::post('/auctions', [AuctionController::class, 'store'])->name('auctions.store');
    Route::get('/auctions/{auction}/edit', [AuctionController::class, 'edit'])->name('auctions.edit');
    Route::put('/auctions/{auction}', [AuctionController::class, 'update'])->name('auctions.update');
});
```

주의: `/auctions/create` 라우트가 `/auctions/{auction}` 보다 **위에** 있어야 함.

- [ ] **Step 7: 테스트 통과 확인**

```bash
php artisan test tests/Feature/AuctionTest.php
```

Expected: 모든 테스트 PASS

- [ ] **Step 8: Commit**

```bash
git add app/Http/ app/Jobs/ routes/web.php tests/Feature/AuctionTest.php
git commit -m "feat: add AuctionController with CRUD, image upload, filtering"
```

### Task 7: Blade 뷰 — 레이아웃, 목록, 등록, 상세 페이지

**Files:**
- Modify: `resources/views/layouts/app.blade.php`
- Create: `resources/views/auctions/index.blade.php`
- Create: `resources/views/auctions/create.blade.php`
- Create: `resources/views/auctions/show.blade.php`
- Create: `resources/views/auctions/edit.blade.php`
- Create: `resources/views/components/auction-card.blade.php`
- Create: `resources/views/components/countdown.blade.php`
- Create: `resources/views/components/image-gallery.blade.php`

- [ ] **Step 1: 공통 레이아웃 수정 (네비게이션)**

`resources/views/layouts/app.blade.php`의 navigation 섹션에 경매 메뉴 추가:

```blade
{{-- 기존 Breeze 네비게이션에 추가할 링크들 --}}
<x-nav-link :href="route('auctions.index')" :active="request()->routeIs('auctions.index')">
    경매 목록
</x-nav-link>
@auth
<x-nav-link :href="route('auctions.create')" :active="request()->routeIs('auctions.create')">
    경매 등록
</x-nav-link>
@endauth
```

- [ ] **Step 2: auction-card 컴포넌트 작성**

```blade
{{-- resources/views/components/auction-card.blade.php --}}
@props(['auction'])

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
    <div class="aspect-video bg-gray-100 overflow-hidden">
        @if($auction->images->isNotEmpty())
            <img src="{{ Storage::url($auction->images->first()->path) }}"
                 alt="{{ $auction->title }}"
                 class="w-full h-full object-cover">
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-400">이미지 없음</div>
        @endif
    </div>
    <div class="p-4">
        <div class="flex justify-between items-center mb-1">
            <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded">{{ $auction->category->name }}</span>
            <span class="text-xs text-gray-500">👁 {{ $auction->viewers()->where('last_seen_at', '>=', now()->subMinutes(5))->count() }}명</span>
        </div>
        <h3 class="font-bold text-sm mt-2 truncate">{{ $auction->title }}</h3>
        <p class="text-red-500 font-bold text-lg mt-1">₩{{ number_format($auction->current_price) }}</p>
        <p class="text-xs text-gray-500 mt-1">
            입찰 {{ $auction->bid_count }}회
            @if($auction->buy_now_price)
                | 즉시구매 ₩{{ number_format($auction->buy_now_price) }}
            @endif
        </p>
        <div class="flex justify-between items-center mt-3">
            @if($auction->status === 'active')
                <x-countdown :ends-at="$auction->ends_at" />
            @elseif($auction->status === 'ended')
                <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded">종료됨</span>
            @else
                <span class="text-xs bg-yellow-100 text-yellow-600 px-2 py-1 rounded">예정</span>
            @endif
            <a href="{{ route('auctions.show', $auction) }}"
               class="text-xs bg-blue-500 text-white px-3 py-1.5 rounded-md hover:bg-blue-600">
                입찰하기
            </a>
        </div>
    </div>
</div>
```

- [ ] **Step 3: countdown 컴포넌트 작성**

```blade
{{-- resources/views/components/countdown.blade.php --}}
@props(['endsAt'])

<span x-data="countdown('{{ $endsAt->toIso8601String() }}')"
      x-text="display"
      :class="{
          'bg-yellow-100 text-yellow-700': remaining > 300,
          'bg-red-100 text-red-600 animate-pulse': remaining <= 300 && remaining > 0,
          'bg-gray-100 text-gray-500': remaining <= 0,
      }"
      class="text-xs font-bold px-2 py-1 rounded">
</span>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('countdown', (endsAt) => ({
        remaining: 0,
        display: '',
        interval: null,
        init() {
            this.tick();
            this.interval = setInterval(() => this.tick(), 1000);
        },
        tick() {
            const diff = Math.max(0, Math.floor((new Date(endsAt) - new Date()) / 1000));
            this.remaining = diff;
            if (diff <= 0) {
                this.display = '종료';
                clearInterval(this.interval);
                return;
            }
            const h = Math.floor(diff / 3600);
            const m = Math.floor((diff % 3600) / 60);
            const s = diff % 60;
            this.display = `⏱ ${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        },
        destroy() { clearInterval(this.interval); }
    }));
});
</script>
```

- [ ] **Step 4: image-gallery 컴포넌트 작성**

```blade
{{-- resources/views/components/image-gallery.blade.php --}}
@props(['images'])

<div x-data="{ selected: 0 }">
    <div class="aspect-video bg-gray-100 rounded-lg overflow-hidden mb-2">
        @foreach($images as $index => $image)
            <img x-show="selected === {{ $index }}"
                 src="{{ Storage::url($image->path) }}"
                 alt="상품 이미지"
                 class="w-full h-full object-contain">
        @endforeach
    </div>
    <div class="flex gap-2 overflow-x-auto">
        @foreach($images as $index => $image)
            <button @click="selected = {{ $index }}"
                    :class="selected === {{ $index }} ? 'ring-2 ring-blue-500' : ''"
                    class="flex-shrink-0 w-16 h-16 rounded overflow-hidden">
                <img src="{{ Storage::url($image->path) }}" alt="" class="w-full h-full object-cover">
            </button>
        @endforeach
    </div>
</div>
```

- [ ] **Step 5: 경매 목록 페이지 작성**

```blade
{{-- resources/views/auctions/index.blade.php --}}
<x-app-layout>
    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold mb-6">경매 목록</h1>

        {{-- 필터 --}}
        <form method="GET" action="{{ route('auctions.index') }}" class="flex flex-wrap gap-3 mb-6">
            <select name="category" class="rounded-md border-gray-300 text-sm" onchange="this.form.submit()">
                <option value="">전체 카테고리</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-1">
                @foreach(['active' => '진행중', 'pending' => '예정', 'ended' => '종료'] as $status => $label)
                    <a href="{{ route('auctions.index', ['status' => $status, 'category' => request('category')]) }}"
                       class="px-3 py-1.5 rounded-md text-sm {{ request('status', 'active') === $status ? 'bg-blue-500 text-white' : 'bg-gray-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="검색..."
                   class="flex-1 rounded-md border-gray-300 text-sm">
            <button type="submit" class="bg-blue-500 text-white px-4 py-1.5 rounded-md text-sm">검색</button>
        </form>

        {{-- 카드 그리드 --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($auctions as $auction)
                <x-auction-card :auction="$auction" />
            @empty
                <p class="col-span-3 text-center text-gray-500 py-12">등록된 경매가 없습니다.</p>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $auctions->withQueryString()->links() }}
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 6: 경매 등록 페이지 작성**

```blade
{{-- resources/views/auctions/create.blade.php --}}
<x-app-layout>
    <div class="max-w-3xl mx-auto py-6 px-4">
        <h1 class="text-2xl font-bold mb-6">경매 등록</h1>

        <form method="POST" action="{{ route('auctions.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700">제목</label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       class="mt-1 block w-full rounded-md border-gray-300">
                @error('title') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">카테고리</label>
                <select name="category_id" required class="mt-1 block w-full rounded-md border-gray-300">
                    <option value="">선택해주세요</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">상세 설명</label>
                <textarea name="description" rows="5" required
                          class="mt-1 block w-full rounded-md border-gray-300">{{ old('description') }}</textarea>
                @error('description') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ previews: [] }">
                <label class="block text-sm font-medium text-gray-700">상품 이미지 (개당 2MB 이하)</label>
                <input type="file" name="images[]" multiple accept="image/*"
                       @change="previews = Array.from($event.target.files).map(f => URL.createObjectURL(f))"
                       class="mt-1 block w-full text-sm">
                <div class="flex gap-2 mt-2">
                    <template x-for="(src, i) in previews" :key="i">
                        <img :src="src" class="w-20 h-20 object-cover rounded">
                    </template>
                </div>
                @error('images') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                @error('images.*') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">시작가 (원)</label>
                    <input type="number" name="starting_price" value="{{ old('starting_price') }}" min="1000" required
                           class="mt-1 block w-full rounded-md border-gray-300">
                    @error('starting_price') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">즉시구매가 (원, 선택)</label>
                    <input type="number" name="buy_now_price" value="{{ old('buy_now_price') }}"
                           class="mt-1 block w-full rounded-md border-gray-300">
                    @error('buy_now_price') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">최소 입찰 단위 (원)</label>
                <input type="number" name="bid_increment" value="{{ old('bid_increment', 1000) }}" min="100" required
                       class="mt-1 block w-full rounded-md border-gray-300">
                @error('bid_increment') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">경매 시작 시간</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300">
                    @error('starts_at') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">경매 종료 시간</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300">
                    @error('ends_at') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" class="w-full bg-blue-500 text-white py-3 rounded-lg font-bold hover:bg-blue-600">
                경매 등록
            </button>
        </form>
    </div>
</x-app-layout>
```

- [ ] **Step 7: 경매 상세 페이지 작성**

```blade
{{-- resources/views/auctions/show.blade.php --}}
<x-app-layout>
    <div class="max-w-7xl mx-auto py-6 px-4">
        @if(session('success'))
            <div class="mb-4 bg-green-100 text-green-700 p-4 rounded-lg">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            {{-- 좌측: 이미지 갤러리 --}}
            <x-image-gallery :images="$auction->images" />

            {{-- 우측: 입찰 정보 --}}
            <div>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-1 rounded">{{ $auction->category->name }}</span>
                <h1 class="text-2xl font-bold mt-2">{{ $auction->title }}</h1>
                <p class="text-sm text-gray-500 mt-1">판매자: {{ $auction->user->name }} | 👁 {{ $viewerCount }}명 참여중</p>

                <div class="bg-gray-50 p-4 rounded-lg mt-4 space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-500">현재가</span>
                        <span class="text-red-500 font-bold text-2xl" id="current-price">₩{{ number_format($auction->current_price) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">시작가</span>
                        <span>₩{{ number_format($auction->starting_price) }}</span>
                    </div>
                    @if($auction->buy_now_price)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">즉시구매가</span>
                        <span class="text-yellow-600 font-bold">₩{{ number_format($auction->buy_now_price) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">최소 입찰 단위</span>
                        <span>₩{{ number_format($auction->bid_increment) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">남은 시간</span>
                        <x-countdown :ends-at="$auction->ends_at" />
                    </div>
                </div>

                {{-- 입찰 폼은 Step 4 (Task 8)에서 추가 --}}
                @if($auction->isActive())
                    <p class="mt-4 text-center text-gray-400 text-sm">입찰 기능은 곧 추가됩니다.</p>
                @endif
            </div>
        </div>

        {{-- 하단 탭: 상품 설명, 입찰 히스토리, Q&A --}}
        <div class="mt-8" x-data="{ tab: 'description' }">
            <div class="flex gap-1 border-b">
                <button @click="tab = 'description'"
                        :class="tab === 'description' ? 'bg-blue-500 text-white' : 'bg-gray-100'"
                        class="px-4 py-2 rounded-t-lg text-sm">상품 설명</button>
                <button @click="tab = 'history'"
                        :class="tab === 'history' ? 'bg-blue-500 text-white' : 'bg-gray-100'"
                        class="px-4 py-2 rounded-t-lg text-sm">입찰 히스토리 ({{ $auction->bid_count }})</button>
                <button @click="tab = 'qna'"
                        :class="tab === 'qna' ? 'bg-blue-500 text-white' : 'bg-gray-100'"
                        class="px-4 py-2 rounded-t-lg text-sm">Q&A ({{ $auction->questions->count() }})</button>
            </div>
            <div class="p-4 bg-gray-50 rounded-b-lg">
                <div x-show="tab === 'description'" class="prose max-w-none">
                    {!! nl2br(e($auction->description)) !!}
                </div>
                <div x-show="tab === 'history'">
                    @forelse($auction->bids->sortByDesc('created_at') as $bid)
                        <div class="flex justify-between py-2 border-b border-gray-200 text-sm">
                            <span>{{ $bid->user->name }}</span>
                            <span class="font-bold">₩{{ number_format($bid->amount) }}</span>
                            <span class="text-gray-500">{{ $bid->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500 text-center py-4">아직 입찰이 없습니다.</p>
                    @endforelse
                </div>
                <div x-show="tab === 'qna'">
                    {{-- Q&A는 Step 9 (Task 16)에서 추가 --}}
                    <p class="text-gray-500 text-center py-4">Q&A 기능은 곧 추가됩니다.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 8: 브라우저에서 확인**

```bash
php artisan serve
```

경매 등록 → 목록 → 상세 페이지 동작 확인

- [ ] **Step 9: Commit**

```bash
git add resources/views/
git commit -m "feat: add auction Blade views - index, create, show with card grid and gallery"
```

---

## Step 4: 실시간 입찰 (WebSocket)

### Task 8: BidController + BidPlaced 이벤트

**Files:**
- Create: `app/Http/Controllers/BidController.php`
- Create: `app/Http/Requests/StoreBidRequest.php`
- Create: `app/Events/BidPlaced.php`
- Create: `app/Events/AuctionExtended.php`
- Modify: `routes/web.php`
- Modify: `routes/channels.php`
- Test: `tests/Feature/BidTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/BidTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BidTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveAuction(array $attrs = []): Auction
    {
        $auction = Auction::factory()->create(array_merge([
            'status' => 'active',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'ends_at' => now()->addHours(2),
        ], $attrs));
        AuctionImage::create(['auction_id' => $auction->id, 'path' => 'test.jpg']);
        return $auction;
    }

    public function test_user_can_place_bid(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bids', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'amount' => 110000,
        ]);
        $this->assertEquals(110000, $auction->fresh()->current_price);
    }

    public function test_bid_must_meet_minimum_amount(): void
    {
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/bids", [
            'amount' => 105000, // 100000 + 10000 = 110000 미만
        ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_cannot_bid_on_own_auction(): void
    {
        $auction = $this->createActiveAuction();
        $seller = User::find($auction->user_id);

        $response = $this->actingAs($seller)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_cannot_rebid_when_already_highest(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        Bid::create([
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'amount' => 110000,
        ]);
        $auction->update(['current_price' => 110000]);

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/bids", [
            'amount' => 120000,
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_bid_extends_auction_when_ending_soon(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction([
            'ends_at' => now()->addMinutes(3),
        ]);
        $user = User::factory()->create();
        $originalEndsAt = $auction->ends_at->copy();

        $this->actingAs($user)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $this->assertTrue($auction->fresh()->ends_at->gt($originalEndsAt));
    }

    public function test_cannot_bid_on_ended_auction(): void
    {
        $auction = $this->createActiveAuction([
            'status' => 'ended',
            'ends_at' => now()->subHour(),
        ]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_guest_cannot_bid(): void
    {
        $auction = $this->createActiveAuction();

        $response = $this->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $response->assertRedirect('/login');
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/BidTest.php`
Expected: FAIL

- [ ] **Step 3: BidPlaced, AuctionExtended 이벤트 작성**

```php
// app/Events/BidPlaced.php
<?php

namespace App\Events;

use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BidPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Auction $auction,
        public Bid $bid,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('auction.' . $this->auction->id);
    }

    public function broadcastWith(): array
    {
        return [
            'current_price' => $this->auction->current_price,
            'bid_count' => $this->auction->bid_count,
            'ends_at' => $this->auction->ends_at->toIso8601String(),
            'latest_bid' => [
                'user_name' => $this->bid->user->name,
                'amount' => $this->bid->amount,
                'time' => $this->bid->created_at->diffForHumans(),
            ],
        ];
    }
}
```

```php
// app/Events/AuctionExtended.php
<?php

namespace App\Events;

use App\Models\Auction;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AuctionExtended implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Auction $auction,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('auction.' . $this->auction->id);
    }

    public function broadcastWith(): array
    {
        return [
            'auction_id' => $this->auction->id,
            'new_ends_at' => $this->auction->ends_at->toIso8601String(),
        ];
    }
}
```

- [ ] **Step 4: BidController 작성**

```php
// app/Http/Controllers/BidController.php
<?php

namespace App\Http\Controllers;

use App\Events\AuctionExtended;
use App\Events\BidPlaced;
use App\Models\Auction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(Request $request, Auction $auction)
    {
        $minAmount = $auction->current_price + $auction->bid_increment;

        $request->validate([
            'amount' => "required|numeric|min:{$minAmount}",
        ], [
            'amount.min' => "입찰 금액은 ₩" . number_format($minAmount) . " 이상이어야 합니다.",
        ]);

        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '경매가 종료되었거나 시작되지 않았습니다.']);
        }

        if ($auction->user_id === auth()->id()) {
            return back()->withErrors(['auction' => '본인의 경매에는 입찰할 수 없습니다.']);
        }

        $lastBid = $auction->bids()->latest()->first();
        if ($lastBid && $lastBid->user_id === auth()->id()) {
            return back()->withErrors(['auction' => '이미 최고가 입찰자입니다.']);
        }

        DB::transaction(function () use ($request, $auction) {
            $auction->lockForUpdate();

            $bid = $auction->bids()->create([
                'user_id' => auth()->id(),
                'amount' => $request->amount,
            ]);

            $auction->update([
                'current_price' => $request->amount,
                'bid_count' => $auction->bid_count + 1,
            ]);

            if ($auction->ends_at->diffInMinutes(now()) < 5) {
                $auction->update(['ends_at' => $auction->ends_at->addMinutes(5)]);
                broadcast(new AuctionExtended($auction));
            }

            broadcast(new BidPlaced($auction->fresh(), $bid))->toOthers();
        });

        return back()->with('success', '입찰이 완료되었습니다!');
    }
}
```

- [ ] **Step 5: 라우트 등록**

```php
// routes/web.php — auth 미들웨어 그룹에 추가
use App\Http\Controllers\BidController;

Route::post('/auctions/{auction}/bids', [BidController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('bids.store');
```

- [ ] **Step 6: 테스트 통과 확인**

```bash
php artisan test tests/Feature/BidTest.php
```

Expected: 7 tests PASS

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/BidController.php app/Events/ routes/web.php tests/Feature/BidTest.php
git commit -m "feat: add real-time bidding with BidPlaced event and auto-extension"
```

### Task 9: 경매 상세 페이지에 입찰 폼 + Laravel Echo 실시간 업데이트

**Files:**
- Modify: `resources/views/auctions/show.blade.php`
- Modify: `resources/js/bootstrap.js` (Echo 설정 확인)

- [ ] **Step 1: show.blade.php 입찰 폼 추가**

경매 상세 페이지의 "입찰 기능은 곧 추가됩니다." 부분을 다음으로 교체:

```blade
@auth
    @if($auction->isActive() && $auction->user_id !== auth()->id())
        <form method="POST" action="{{ route('bids.store', $auction) }}" class="mt-4">
            @csrf
            <div class="mb-3">
                <input type="number" name="amount"
                       value="{{ $auction->current_price + $auction->bid_increment }}"
                       min="{{ $auction->current_price + $auction->bid_increment }}"
                       step="{{ $auction->bid_increment }}"
                       class="w-full p-3 border-2 border-blue-500 rounded-lg text-lg font-bold text-right">
                @error('amount') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                @error('auction') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-blue-500 text-white py-3 rounded-lg font-bold hover:bg-blue-600">
                    입찰하기
                </button>
                @if($auction->buy_now_price)
                    <a href="#" onclick="event.preventDefault(); document.getElementById('buy-now-form').submit();"
                       class="bg-yellow-500 text-white py-3 px-4 rounded-lg font-bold hover:bg-yellow-600">
                        즉시구매
                    </a>
                @endif
            </div>
        </form>

        @if($auction->buy_now_price)
            <form id="buy-now-form" method="POST" action="{{ route('buy-now.store', $auction) }}" class="hidden">
                @csrf
            </form>
        @endif
    @endif
@else
    <p class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-blue-500 underline">로그인</a> 후 입찰할 수 있습니다.
    </p>
@endauth
```

- [ ] **Step 2: Alpine.js + Laravel Echo 실시간 업데이트 스크립트 추가**

show.blade.php 하단 `@push('scripts')` 섹션에 추가:

```blade
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof window.Echo !== 'undefined') {
            window.Echo.channel('auction.{{ $auction->id }}')
                .listen('BidPlaced', (e) => {
                    document.getElementById('current-price').textContent = '₩' + Number(e.current_price).toLocaleString();
                    // 입찰 폼의 최소 금액도 업데이트
                    const amountInput = document.querySelector('input[name="amount"]');
                    if (amountInput) {
                        const newMin = Number(e.current_price) + {{ $auction->bid_increment }};
                        amountInput.min = newMin;
                        amountInput.value = newMin;
                    }
                })
                .listen('AuctionExtended', (e) => {
                    // countdown 컴포넌트가 Alpine.js로 관리되므로 이벤트 디스패치
                    window.dispatchEvent(new CustomEvent('auction-extended', {
                        detail: { new_ends_at: e.new_ends_at }
                    }));
                })
                .listen('AuctionEnded', (e) => {
                    location.reload();
                });
        }
    });
</script>
@endpush
```

- [ ] **Step 3: 브라우저에서 확인**

```bash
php artisan serve &
php artisan reverb:start &
php artisan queue:work &
```

브라우저 2개로 같은 경매 페이지 접속 → 한쪽에서 입찰 → 다른 쪽에서 실시간 가격 업데이트 확인

- [ ] **Step 4: Commit**

```bash
git add resources/views/auctions/show.blade.php
git commit -m "feat: add bid form and Laravel Echo real-time updates to auction page"
```

---

## Step 5: 경매 자동 종료 & 낙찰 알림

### Task 10: CloseExpiredAuctions + ActivatePendingAuctions 명령어

**Files:**
- Create: `app/Console/Commands/CloseExpiredAuctions.php`
- Create: `app/Console/Commands/ActivatePendingAuctions.php`
- Create: `app/Events/AuctionEnded.php`
- Create: `app/Notifications/AuctionWonNotification.php`
- Create: `app/Notifications/AuctionSoldNotification.php`
- Modify: `routes/console.php` (Scheduler 등록)
- Test: `tests/Feature/AuctionSchedulerTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/AuctionSchedulerTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Notifications\AuctionWonNotification;
use App\Notifications\AuctionSoldNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuctionSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_expired_auctions_sets_winner(): void
    {
        Notification::fake();
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'status' => 'active',
            'ends_at' => now()->subMinute(),
            'current_price' => 150000,
        ]);

        Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 150000,
        ]);

        $this->artisan('auctions:close-expired')->assertExitCode(0);

        $auction->refresh();
        $this->assertEquals('ended', $auction->status);
        $this->assertEquals($bidder->id, $auction->winner_id);

        Notification::assertSentTo($bidder, AuctionWonNotification::class);
        Notification::assertSentTo($seller, AuctionSoldNotification::class);
    }

    public function test_close_expired_auctions_with_no_bids(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'active',
            'ends_at' => now()->subMinute(),
        ]);

        $this->artisan('auctions:close-expired')->assertExitCode(0);

        $this->assertEquals('ended', $auction->fresh()->status);
        $this->assertNull($auction->fresh()->winner_id);
    }

    public function test_activate_pending_auctions(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'pending',
            'starts_at' => now()->subMinute(),
        ]);

        $this->artisan('auctions:activate-pending')->assertExitCode(0);

        $this->assertEquals('active', $auction->fresh()->status);
    }

    public function test_does_not_activate_future_auctions(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'pending',
            'starts_at' => now()->addHour(),
        ]);

        $this->artisan('auctions:activate-pending')->assertExitCode(0);

        $this->assertEquals('pending', $auction->fresh()->status);
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/AuctionSchedulerTest.php`
Expected: FAIL

- [ ] **Step 3: AuctionEnded 이벤트 작성**

```php
// app/Events/AuctionEnded.php
<?php

namespace App\Events;

use App\Models\Auction;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AuctionEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Auction $auction,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('auction.' . $this->auction->id);
    }

    public function broadcastWith(): array
    {
        return [
            'auction_id' => $this->auction->id,
            'winner_name' => $this->auction->winner?->name,
            'final_price' => $this->auction->current_price,
        ];
    }
}
```

- [ ] **Step 4: Notification 작성**

```php
// app/Notifications/AuctionWonNotification.php
<?php

namespace App\Notifications;

use App\Models\Auction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuctionWonNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Auction $auction,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("축하합니다! '{$this->auction->title}' 경매에서 낙찰되었습니다.")
            ->line("'{$this->auction->title}' 경매에서 낙찰되셨습니다!")
            ->line('낙찰가: ₩' . number_format($this->auction->current_price))
            ->action('경매 보기', route('auctions.show', $this->auction))
            ->line('결제를 진행해주세요.');
    }

    public function toArray($notifiable): array
    {
        return [
            'auction_id' => $this->auction->id,
            'title' => $this->auction->title,
            'final_price' => $this->auction->current_price,
            'message' => "'{$this->auction->title}' 경매에서 낙찰되었습니다!",
            'type' => 'auction_won',
        ];
    }
}
```

```php
// app/Notifications/AuctionSoldNotification.php
<?php

namespace App\Notifications;

use App\Models\Auction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuctionSoldNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Auction $auction,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("'{$this->auction->title}' 경매가 낙찰되었습니다!")
            ->line("'{$this->auction->title}' 경매가 성공적으로 낙찰되었습니다.")
            ->line('낙찰가: ₩' . number_format($this->auction->current_price))
            ->line('낙찰자: ' . $this->auction->winner->name)
            ->action('경매 보기', route('auctions.show', $this->auction));
    }

    public function toArray($notifiable): array
    {
        return [
            'auction_id' => $this->auction->id,
            'title' => $this->auction->title,
            'final_price' => $this->auction->current_price,
            'winner_name' => $this->auction->winner->name,
            'message' => "'{$this->auction->title}' 경매가 ₩" . number_format($this->auction->current_price) . "에 낙찰되었습니다.",
            'type' => 'auction_sold',
        ];
    }
}
```

- [ ] **Step 5: 명령어 작성**

```php
// app/Console/Commands/CloseExpiredAuctions.php
<?php

namespace App\Console\Commands;

use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Console\Command;

class CloseExpiredAuctions extends Command
{
    protected $signature = 'auctions:close-expired';
    protected $description = '종료 시간이 지난 경매를 자동으로 종료하고 낙찰자를 결정합니다.';

    public function handle(): int
    {
        $auctions = Auction::where('status', 'active')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($auctions as $auction) {
            $highestBid = $auction->bids()->orderBy('amount', 'desc')->first();

            if ($highestBid) {
                $auction->update([
                    'status' => 'ended',
                    'winner_id' => $highestBid->user_id,
                ]);

                $highestBid->user->notify(new AuctionWonNotification($auction));
                $auction->user->notify(new AuctionSoldNotification($auction));

                $this->info("경매 #{$auction->id} 종료. 낙찰자: {$highestBid->user->name}");
            } else {
                $auction->update(['status' => 'ended']);
                $this->info("경매 #{$auction->id} 종료. 입찰자 없음.");
            }

            broadcast(new AuctionEnded($auction));
        }

        $this->info("총 {$auctions->count()}개 경매 처리 완료.");
        return 0;
    }
}
```

```php
// app/Console/Commands/ActivatePendingAuctions.php
<?php

namespace App\Console\Commands;

use App\Models\Auction;
use Illuminate\Console\Command;

class ActivatePendingAuctions extends Command
{
    protected $signature = 'auctions:activate-pending';
    protected $description = '시작 시간이 도래한 예정 경매를 활성화합니다.';

    public function handle(): int
    {
        $count = Auction::where('status', 'pending')
            ->where('starts_at', '<=', now())
            ->update(['status' => 'active']);

        $this->info("{$count}개 경매 활성화 완료.");
        return 0;
    }
}
```

- [ ] **Step 6: Scheduler 등록**

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('auctions:close-expired')->everyMinute()->withoutOverlapping()->runInBackground();
Schedule::command('auctions:activate-pending')->everyMinute()->withoutOverlapping()->runInBackground();
```

- [ ] **Step 7: 테스트 통과 확인**

```bash
php artisan test tests/Feature/AuctionSchedulerTest.php
```

Expected: 4 tests PASS

- [ ] **Step 8: Commit**

```bash
git add app/Console/ app/Events/AuctionEnded.php app/Notifications/ routes/console.php tests/Feature/AuctionSchedulerTest.php
git commit -m "feat: add auction auto-close scheduler and won/sold notifications"
```

### Task 11: 알림 벨 아이콘 + 알림 목록 페이지

**Files:**
- Create: `app/Http/Controllers/NotificationController.php`
- Create: `resources/views/components/notification-bell.blade.php`
- Create: `resources/views/notifications/index.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php`

- [ ] **Step 1: NotificationController 작성**

```php
// app/Http/Controllers/NotificationController.php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->paginate(20);
        return view('notifications.index', compact('notifications'));
    }

    public function readAll()
    {
        auth()->user()->unreadNotifications->markAsRead();
        return back()->with('success', '모든 알림을 읽음 처리했습니다.');
    }
}
```

- [ ] **Step 2: 알림 벨 컴포넌트 작성**

```blade
{{-- resources/views/components/notification-bell.blade.php --}}
@auth
<a href="{{ route('notifications.index') }}" class="relative">
    <svg class="w-6 h-6 text-gray-500 hover:text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
    </svg>
    @if(auth()->user()->unreadNotifications->count() > 0)
        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
            {{ auth()->user()->unreadNotifications->count() }}
        </span>
    @endif
</a>
@endauth
```

- [ ] **Step 3: 알림 목록 페이지 작성**

```blade
{{-- resources/views/notifications/index.blade.php --}}
<x-app-layout>
    <div class="max-w-3xl mx-auto py-6 px-4">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">알림</h1>
            @if(auth()->user()->unreadNotifications->count() > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-sm text-blue-500 hover:underline">전체 읽음</button>
                </form>
            @endif
        </div>

        <div class="space-y-3">
            @forelse($notifications as $notification)
                <div class="p-4 rounded-lg {{ $notification->read_at ? 'bg-white' : 'bg-blue-50' }} border">
                    <p class="text-sm">{{ $notification->data['message'] ?? '' }}</p>
                    @if(isset($notification->data['auction_id']))
                        <a href="{{ route('auctions.show', $notification->data['auction_id']) }}"
                           class="text-xs text-blue-500 hover:underline mt-1 inline-block">경매 보기 →</a>
                    @endif
                    <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-center text-gray-500 py-12">알림이 없습니다.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $notifications->links() }}</div>
    </div>
</x-app-layout>
```

- [ ] **Step 4: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\NotificationController;

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
```

- [ ] **Step 5: 레이아웃에 알림 벨 추가**

`resources/views/layouts/app.blade.php`의 네비게이션 우측에 `<x-notification-bell />` 추가

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/NotificationController.php resources/views/components/notification-bell.blade.php resources/views/notifications/ routes/web.php resources/views/layouts/app.blade.php
git commit -m "feat: add notification bell and notifications page"
```

---

## Step 6: 고급 기능

### Task 12: AutoBidService + AutoBidController

**Files:**
- Create: `app/Services/AutoBidService.php`
- Create: `app/Http/Controllers/AutoBidController.php`
- Create: `app/Http/Requests/StoreAutoBidRequest.php`
- Modify: `app/Http/Controllers/BidController.php` (AutoBid 트리거 추가)
- Modify: `routes/web.php`
- Test: `tests/Feature/AutoBidTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/AutoBidTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\AutoBid;
use App\Models\Bid;
use App\Models\User;
use App\Services\AutoBidService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AutoBidTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveAuction(array $attrs = []): Auction
    {
        $auction = Auction::factory()->create(array_merge([
            'status' => 'active',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'ends_at' => now()->addHours(2),
        ], $attrs));
        AuctionImage::create(['auction_id' => $auction->id, 'path' => 'test.jpg']);
        return $auction;
    }

    public function test_user_can_set_auto_bid(): void
    {
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/auto-bid", [
            'max_amount' => 200000,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('auto_bids', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);
    }

    public function test_auto_bid_triggers_on_new_bid(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction();
        $autoBidder = User::factory()->create();
        $manualBidder = User::factory()->create();

        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // 수동 입찰 → 자동 입찰 트리거
        $this->actingAs($manualBidder)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $autoBid = Bid::where('user_id', $autoBidder->id)->first();
        $this->assertNotNull($autoBid);
        $this->assertEquals(120000, $autoBid->amount);
        $this->assertTrue($autoBid->is_auto_bid);
    }

    public function test_auto_bid_deactivates_when_max_exceeded(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction(['current_price' => 190000]);
        $autoBidder = User::factory()->create();
        $manualBidder = User::factory()->create();

        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // current_price 190000 + bid_increment 10000 = 200000 → 자동 입찰 실행
        // 그 다음 수동 입찰 시 max_amount 초과 → is_active=false
        $this->actingAs($manualBidder)->post("/auctions/{$auction->id}/bids", [
            'amount' => 200000,
        ]);

        // 자동 입찰은 210000이 필요하지만 max 200000 → 비활성화
        $this->assertFalse(AutoBid::where('user_id', $autoBidder->id)->first()->is_active);
    }

    public function test_auto_bid_skips_when_already_highest(): void
    {
        Event::fake();
        $auction = $this->createActiveAuction();
        $autoBidder = User::factory()->create();

        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // autoBidder가 직접 입찰 → 이미 최고가 → 자동 입찰 스킵
        $this->actingAs($autoBidder)->post("/auctions/{$auction->id}/bids", [
            'amount' => 110000,
        ]);

        $this->assertCount(1, Bid::where('auction_id', $auction->id)->get());
    }

    public function test_user_can_cancel_auto_bid(): void
    {
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete("/auctions/{$auction->id}/auto-bid");

        $response->assertRedirect();
        $this->assertFalse(AutoBid::where('user_id', $user->id)->first()->is_active);
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/AutoBidTest.php`
Expected: FAIL

- [ ] **Step 3: AutoBidService 작성**

```php
// app/Services/AutoBidService.php
<?php

namespace App\Services;

use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\AutoBid;
use Illuminate\Support\Facades\DB;

class AutoBidService
{
    public function trigger(Auction $auction): void
    {
        $lastBid = $auction->bids()->latest()->first();
        if (!$lastBid) {
            return;
        }

        $nextAmount = $auction->current_price + $auction->bid_increment;

        // 활성 자동입찰 중 max_amount >= nextAmount 이고, 현재 최고가가 아닌 것
        $autoBid = AutoBid::where('auction_id', $auction->id)
            ->where('is_active', true)
            ->where('user_id', '!=', $lastBid->user_id)
            ->where('max_amount', '>=', $nextAmount)
            ->orderBy('max_amount', 'desc')
            ->first();

        if (!$autoBid) {
            // max_amount 부족한 자동입찰은 비활성화
            AutoBid::where('auction_id', $auction->id)
                ->where('is_active', true)
                ->where('user_id', '!=', $lastBid->user_id)
                ->where('max_amount', '<', $nextAmount)
                ->update(['is_active' => false]);
            return;
        }

        DB::transaction(function () use ($auction, $autoBid, $nextAmount) {
            $auction->lockForUpdate();

            $bid = $auction->bids()->create([
                'user_id' => $autoBid->user_id,
                'amount' => $nextAmount,
                'is_auto_bid' => true,
            ]);

            $auction->update([
                'current_price' => $nextAmount,
                'bid_count' => $auction->bid_count + 1,
            ]);

            broadcast(new BidPlaced($auction->fresh(), $bid))->toOthers();
        });

        // 다음 자동입찰 금액이 max를 초과하면 비활성화
        $nextNextAmount = $nextAmount + $auction->bid_increment;
        if ($autoBid->max_amount < $nextNextAmount) {
            $autoBid->update(['is_active' => false]);
        }
    }
}
```

- [ ] **Step 4: AutoBidController, StoreAutoBidRequest 작성**

```php
// app/Http/Requests/StoreAutoBidRequest.php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAutoBidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $auction = $this->route('auction');
        $minAmount = $auction->current_price + $auction->bid_increment;

        return [
            'max_amount' => "required|numeric|min:{$minAmount}",
        ];
    }

    public function messages(): array
    {
        return [
            'max_amount.min' => '최대 금액은 현재가 + 입찰단위 이상이어야 합니다.',
        ];
    }
}
```

```php
// app/Http/Controllers/AutoBidController.php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAutoBidRequest;
use App\Models\Auction;
use App\Models\AutoBid;

class AutoBidController extends Controller
{
    public function store(StoreAutoBidRequest $request, Auction $auction)
    {
        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '경매가 진행 중이 아닙니다.']);
        }

        AutoBid::updateOrCreate(
            ['auction_id' => $auction->id, 'user_id' => auth()->id()],
            ['max_amount' => $request->max_amount, 'is_active' => true]
        );

        return back()->with('success', '자동 입찰이 설정되었습니다!');
    }

    public function destroy(Auction $auction)
    {
        AutoBid::where('auction_id', $auction->id)
            ->where('user_id', auth()->id())
            ->update(['is_active' => false]);

        return back()->with('success', '자동 입찰이 취소되었습니다.');
    }
}
```

- [ ] **Step 5: BidController에 AutoBid 트리거 추가**

`app/Http/Controllers/BidController.php`의 `store()` 메서드, 트랜잭션 종료 후에 추가:

```php
// DB::transaction(...) 이후에 추가
app(AutoBidService::class)->trigger($auction->fresh());
```

상단에 import 추가: `use App\Services\AutoBidService;`

- [ ] **Step 6: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\AutoBidController;

Route::post('/auctions/{auction}/auto-bid', [AutoBidController::class, 'store'])->name('auto-bid.store');
Route::delete('/auctions/{auction}/auto-bid', [AutoBidController::class, 'destroy'])->name('auto-bid.destroy');
```

- [ ] **Step 7: 테스트 통과 확인**

```bash
php artisan test tests/Feature/AutoBidTest.php
```

Expected: 5 tests PASS

- [ ] **Step 8: Commit**

```bash
git add app/Services/ app/Http/Controllers/AutoBidController.php app/Http/Requests/StoreAutoBidRequest.php app/Http/Controllers/BidController.php routes/web.php tests/Feature/AutoBidTest.php
git commit -m "feat: add auto-bid system with AutoBidService"
```

### Task 13: BuyNowController (즉시구매)

**Files:**
- Create: `app/Http/Controllers/BuyNowController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/BuyNowTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/BuyNowTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\User;
use App\Notifications\AuctionWonNotification;
use App\Notifications\AuctionSoldNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BuyNowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_buy_now(): void
    {
        Notification::fake();
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'status' => 'active',
            'buy_now_price' => 500000,
            'ends_at' => now()->addHours(2),
        ]);
        AuctionImage::create(['auction_id' => $auction->id, 'path' => 'test.jpg']);

        $response = $this->actingAs($buyer)->post("/auctions/{$auction->id}/buy-now");

        $response->assertRedirect();
        $auction->refresh();
        $this->assertEquals('ended', $auction->status);
        $this->assertEquals($buyer->id, $auction->winner_id);
        $this->assertEquals(500000, $auction->current_price);

        Notification::assertSentTo($buyer, AuctionWonNotification::class);
        Notification::assertSentTo($seller, AuctionSoldNotification::class);
    }

    public function test_cannot_buy_now_without_price(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'active',
            'buy_now_price' => null,
            'ends_at' => now()->addHours(2),
        ]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/buy-now");
        $response->assertSessionHasErrors();
    }

    public function test_cannot_buy_own_auction(): void
    {
        $seller = User::factory()->create();
        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'status' => 'active',
            'buy_now_price' => 500000,
            'ends_at' => now()->addHours(2),
        ]);

        $response = $this->actingAs($seller)->post("/auctions/{$auction->id}/buy-now");
        $response->assertSessionHasErrors();
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/BuyNowTest.php`
Expected: FAIL

- [ ] **Step 3: BuyNowController 작성**

```php
// app/Http/Controllers/BuyNowController.php
<?php

namespace App\Http\Controllers;

use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Support\Facades\DB;

class BuyNowController extends Controller
{
    public function store(Auction $auction)
    {
        if (!$auction->buy_now_price) {
            return back()->withErrors(['auction' => '즉시구매가 설정되지 않았습니다.']);
        }

        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '경매가 이미 종료되었습니다.']);
        }

        if ($auction->user_id === auth()->id()) {
            return back()->withErrors(['auction' => '본인의 경매를 즉시구매할 수 없습니다.']);
        }

        DB::transaction(function () use ($auction) {
            $auction->lockForUpdate();

            $auction->update([
                'status' => 'ended',
                'winner_id' => auth()->id(),
                'current_price' => $auction->buy_now_price,
            ]);

            $auction->bids()->create([
                'user_id' => auth()->id(),
                'amount' => $auction->buy_now_price,
            ]);
        });

        auth()->user()->notify(new AuctionWonNotification($auction));
        $auction->user->notify(new AuctionSoldNotification($auction));
        broadcast(new AuctionEnded($auction));

        return redirect()->route('auctions.show', $auction)
            ->with('success', '즉시구매가 완료되었습니다!');
    }
}
```

- [ ] **Step 4: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\BuyNowController;

Route::post('/auctions/{auction}/buy-now', [BuyNowController::class, 'store'])->name('buy-now.store');
```

- [ ] **Step 5: 테스트 통과 확인**

```bash
php artisan test tests/Feature/BuyNowTest.php
```

Expected: 3 tests PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/BuyNowController.php routes/web.php tests/Feature/BuyNowTest.php
git commit -m "feat: add buy-now instant purchase with notifications"
```

### Task 14: MyBidController + MyAuctionController (마이페이지)

**Files:**
- Create: `app/Http/Controllers/MyBidController.php`
- Create: `app/Http/Controllers/MyAuctionController.php`
- Create: `resources/views/my/bids.blade.php`
- Create: `resources/views/my/auctions.blade.php`
- Modify: `routes/web.php`

- [ ] **Step 1: 컨트롤러 작성**

```php
// app/Http/Controllers/MyBidController.php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MyBidController extends Controller
{
    public function index(Request $request)
    {
        $query = auth()->user()->bids()->with('auction.images', 'auction.category')
            ->latest();

        if ($request->filled('status')) {
            $query->whereHas('auction', fn($q) => $q->where('status', $request->status));
        }

        $bids = $query->paginate(20);
        return view('my.bids', compact('bids'));
    }
}
```

```php
// app/Http/Controllers/MyAuctionController.php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MyAuctionController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $stats = [
            'total' => $user->auctions()->count(),
            'active' => $user->auctions()->where('status', 'active')->count(),
            'revenue' => $user->auctions()->where('status', 'ended')->whereNotNull('winner_id')->sum('current_price'),
            'total_bids' => $user->auctions()->sum('bid_count'),
        ];

        $query = $user->auctions()->with('images', 'category')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $auctions = $query->paginate(15);

        return view('my.auctions', compact('stats', 'auctions'));
    }
}
```

- [ ] **Step 2: Blade 뷰 작성**

```blade
{{-- resources/views/my/bids.blade.php --}}
<x-app-layout>
    <div class="max-w-5xl mx-auto py-6 px-4">
        <h1 class="text-2xl font-bold mb-6">내 입찰 내역</h1>

        <div class="flex gap-2 mb-4">
            @foreach(['' => '전체', 'active' => '진행중', 'ended' => '종료'] as $status => $label)
                <a href="{{ route('my.bids', ['status' => $status]) }}"
                   class="px-3 py-1.5 rounded-md text-sm {{ request('status', '') === $status ? 'bg-blue-500 text-white' : 'bg-gray-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse($bids as $bid)
                <div class="flex items-center gap-4 bg-white p-4 rounded-lg border">
                    <div class="w-16 h-16 bg-gray-100 rounded overflow-hidden flex-shrink-0">
                        @if($bid->auction->images->isNotEmpty())
                            <img src="{{ Storage::url($bid->auction->images->first()->path) }}" class="w-full h-full object-cover">
                        @endif
                    </div>
                    <div class="flex-1">
                        <a href="{{ route('auctions.show', $bid->auction) }}" class="font-bold hover:text-blue-500">{{ $bid->auction->title }}</a>
                        <p class="text-sm text-gray-500">{{ $bid->auction->category->name }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold {{ $bid->auction->winner_id === auth()->id() ? 'text-green-500' : 'text-gray-700' }}">
                            ₩{{ number_format($bid->amount) }}
                        </p>
                        <p class="text-xs text-gray-500">{{ $bid->created_at->diffForHumans() }}</p>
                        @if($bid->is_auto_bid)
                            <span class="text-xs bg-purple-100 text-purple-600 px-1 rounded">자동</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-center text-gray-500 py-12">입찰 내역이 없습니다.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $bids->withQueryString()->links() }}</div>
    </div>
</x-app-layout>
```

```blade
{{-- resources/views/my/auctions.blade.php --}}
<x-app-layout>
    <div class="max-w-5xl mx-auto py-6 px-4">
        <h1 class="text-2xl font-bold mb-6">판매자 대시보드</h1>

        <div class="grid grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg text-center">
                <p class="text-2xl font-bold text-blue-600">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500">총 경매</p>
            </div>
            <div class="bg-green-50 p-4 rounded-lg text-center">
                <p class="text-2xl font-bold text-green-600">{{ $stats['active'] }}</p>
                <p class="text-xs text-gray-500">진행 중</p>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg text-center">
                <p class="text-2xl font-bold text-yellow-600">₩{{ number_format($stats['revenue']) }}</p>
                <p class="text-xs text-gray-500">총 매출</p>
            </div>
            <div class="bg-red-50 p-4 rounded-lg text-center">
                <p class="text-2xl font-bold text-red-600">{{ $stats['total_bids'] }}</p>
                <p class="text-xs text-gray-500">총 입찰</p>
            </div>
        </div>

        <div class="flex gap-2 mb-4">
            @foreach(['' => '전체', 'active' => '진행중', 'pending' => '예정', 'ended' => '종료'] as $status => $label)
                <a href="{{ route('my.auctions', ['status' => $status]) }}"
                   class="px-3 py-1.5 rounded-md text-sm {{ request('status', '') === $status ? 'bg-blue-500 text-white' : 'bg-gray-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($auctions as $auction)
                <x-auction-card :auction="$auction" />
            @empty
                <p class="col-span-3 text-center text-gray-500 py-12">등록한 경매가 없습니다.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $auctions->withQueryString()->links() }}</div>
    </div>
</x-app-layout>
```

- [ ] **Step 3: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\MyBidController;
use App\Http\Controllers\MyAuctionController;

Route::get('/my/bids', [MyBidController::class, 'index'])->name('my.bids');
Route::get('/my/auctions', [MyAuctionController::class, 'index'])->name('my.auctions');
```

- [ ] **Step 4: 네비게이션에 마이페이지 링크 추가**

`resources/views/layouts/app.blade.php`에 추가:

```blade
@auth
<x-nav-link :href="route('my.bids')" :active="request()->routeIs('my.bids')">내 입찰</x-nav-link>
<x-nav-link :href="route('my.auctions')" :active="request()->routeIs('my.auctions')">내 경매</x-nav-link>
@endauth
```

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/MyBidController.php app/Http/Controllers/MyAuctionController.php resources/views/my/ routes/web.php resources/views/layouts/app.blade.php
git commit -m "feat: add my bids and seller dashboard pages"
```

---

## Step 7: 보안 & 성능 최적화

### Task 15: 보안 강화 및 성능 최적화

**Files:**
- Modify: 기존 컨트롤러/뷰 전반

- [ ] **Step 1: Rate Limiting 확인**

`routes/web.php`에서 입찰 라우트에 `throttle:10,1` 미들웨어가 이미 적용되어 있는지 확인. 안 되어 있으면 추가.

- [ ] **Step 2: Eager Loading 점검**

모든 컨트롤러에서 `with()` 사용 여부 확인. N+1 쿼리 방지:
- `AuctionController::index()` — `with(['images', 'category', 'user'])`
- `AuctionController::show()` — `with(['images', 'category', 'user', 'bids.user', 'questions.user'])`
- `MyBidController::index()` — `with('auction.images', 'auction.category')`

- [ ] **Step 3: 프로덕션 최적화 명령어 문서화**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
npm run build
```

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -m "chore: verify security (CSRF, rate limiting, XSS) and eager loading optimization"
```

---

## Step 8: 관리자 대시보드 & 카테고리 관리

### Task 16: Admin 미들웨어 + Admin 컨트롤러

**Files:**
- Create: `app/Http/Middleware/AdminMiddleware.php`
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `app/Http/Controllers/Admin/CategoryController.php`
- Create: `app/Http/Controllers/Admin/AuctionController.php`
- Create: `app/Http/Controllers/Admin/UserController.php`
- Create: `resources/views/admin/dashboard.blade.php`
- Create: `resources/views/admin/categories/index.blade.php`
- Create: `resources/views/admin/auctions/index.blade.php`
- Create: `resources/views/admin/users/index.blade.php`
- Modify: `routes/web.php`
- Modify: `bootstrap/app.php` (미들웨어 등록)
- Test: `tests/Feature/Admin/DashboardTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/Admin/DashboardTest.php
<?php

namespace Tests\Feature\Admin;

use App\Models\Auction;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $response = $this->actingAs($user)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_admin_can_create_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/categories', [
            'name' => '새 카테고리',
            'slug' => 'new-category',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'new-category']);
    }

    public function test_admin_can_suspend_auction(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $auction = Auction::factory()->create(['status' => 'active']);

        $response = $this->actingAs($admin)->patch("/admin/auctions/{$auction->id}/suspend");

        $response->assertRedirect();
        $this->assertEquals('ended', $auction->fresh()->status);
    }

    public function test_admin_can_change_user_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", [
            'role' => 'admin',
        ]);

        $response->assertRedirect();
        $this->assertEquals('admin', $user->fresh()->role);
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: FAIL

- [ ] **Step 3: AdminMiddleware 작성**

```php
// app/Http/Middleware/AdminMiddleware.php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403, '관리자만 접근할 수 있습니다.');
        }

        return $next($request);
    }
}
```

`bootstrap/app.php`에 미들웨어 별칭 등록:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'admin' => \App\Http\Middleware\AdminMiddleware::class,
    ]);
})
```

- [ ] **Step 4: Admin 컨트롤러 작성**

```php
// app/Http/Controllers/Admin/DashboardController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_auctions' => Auction::count(),
            'active_auctions' => Auction::where('status', 'active')->count(),
            'total_revenue' => Auction::where('status', 'ended')->whereNotNull('winner_id')->sum('current_price'),
            'total_bids' => Bid::count(),
        ];

        $recentAuctions = Auction::with('user')->latest()->limit(10)->get();
        $recentBids = Bid::with(['user', 'auction'])->latest()->limit(10)->get();

        return view('admin.dashboard', compact('stats', 'recentAuctions', 'recentBids'));
    }
}
```

```php
// app/Http/Controllers/Admin/CategoryController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('sort_order')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'slug' => 'required|unique:categories,slug|max:255',
            'sort_order' => 'integer',
        ]);

        Category::create($request->only(['name', 'slug', 'description', 'sort_order', 'is_active']));

        return back()->with('success', '카테고리가 생성되었습니다.');
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|max:255',
            'slug' => "required|unique:categories,slug,{$category->id}|max:255",
        ]);

        $category->update($request->only(['name', 'slug', 'description', 'sort_order', 'is_active']));

        return back()->with('success', '카테고리가 수정되었습니다.');
    }

    public function destroy(Category $category)
    {
        if ($category->auctions()->exists()) {
            return back()->withErrors(['category' => '이 카테고리에 경매가 있어 삭제할 수 없습니다.']);
        }

        $category->delete();
        return back()->with('success', '카테고리가 삭제되었습니다.');
    }
}
```

```php
// app/Http/Controllers/Admin/AuctionController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use Illuminate\Http\Request;

class AuctionController extends Controller
{
    public function index(Request $request)
    {
        $query = Auction::with(['user', 'category'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $auctions = $query->paginate(20);
        return view('admin.auctions.index', compact('auctions'));
    }

    public function suspend(Auction $auction)
    {
        $auction->update(['status' => 'ended']);
        return back()->with('success', "경매 #{$auction->id}이 정지되었습니다.");
    }

    public function destroy(Auction $auction)
    {
        $auction->delete();
        return back()->with('success', '경매가 삭제되었습니다.');
    }
}
```

```php
// app/Http/Controllers/Admin/UserController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::withCount(['auctions', 'bids'])->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user)
    {
        $request->validate(['role' => 'required|in:user,admin']);
        $user->update(['role' => $request->role]);
        return back()->with('success', "사용자 역할이 {$request->role}(으)로 변경되었습니다.");
    }

    public function ban(User $user)
    {
        // 간단한 구현: 사용자의 모든 활성 경매를 종료
        $user->auctions()->where('status', 'active')->update(['status' => 'ended']);
        return back()->with('success', "사용자 {$user->name}의 경매가 모두 정지되었습니다.");
    }
}
```

- [ ] **Step 5: 라우트 등록**

```php
// routes/web.php — 관리자 라우트
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\AuctionController as AdminAuctionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

    Route::get('/auctions', [AdminAuctionController::class, 'index'])->name('admin.auctions.index');
    Route::patch('/auctions/{auction}/suspend', [AdminAuctionController::class, 'suspend'])->name('admin.auctions.suspend');
    Route::delete('/auctions/{auction}', [AdminAuctionController::class, 'destroy'])->name('admin.auctions.destroy');

    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/users/{user}/ban', [AdminUserController::class, 'ban'])->name('admin.users.ban');
});
```

- [ ] **Step 6: Admin Blade 뷰 작성** (대시보드, 카테고리, 경매, 사용자 관리 — 각각 별도 커밋 아님, 한번에)

admin 뷰는 Task의 범위상 Blade 코드를 여기에 모두 나열하면 과도하게 길어지므로, 구현 시 위의 컨트롤러에서 반환하는 데이터를 기반으로 Tailwind CSS 테이블/카드 UI로 작성한다. 각 뷰의 핵심:

- `admin/dashboard.blade.php` — 통계 카드 4개 + 최근 경매/입찰 테이블
- `admin/categories/index.blade.php` — 카테고리 목록 테이블 + 생성/수정 모달
- `admin/auctions/index.blade.php` — 경매 테이블 + 정지/삭제 버튼
- `admin/users/index.blade.php` — 사용자 테이블 + 역할 변경/정지 버튼

- [ ] **Step 7: 테스트 통과 확인**

```bash
php artisan test tests/Feature/Admin/DashboardTest.php
```

Expected: 5 tests PASS

- [ ] **Step 8: Commit**

```bash
git add app/Http/Middleware/ app/Http/Controllers/Admin/ resources/views/admin/ routes/web.php bootstrap/app.php tests/Feature/Admin/
git commit -m "feat: add admin dashboard with category, auction, user management"
```

---

## Step 9: Q&A & 채팅형 1:1 문의

### Task 17: QuestionController (Q&A)

**Files:**
- Create: `app/Http/Controllers/QuestionController.php`
- Modify: `resources/views/auctions/show.blade.php` (Q&A 탭)
- Modify: `routes/web.php`
- Test: `tests/Feature/QuestionTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/QuestionTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_ask_question(): void
    {
        $auction = Auction::factory()->create(['status' => 'active']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/auctions/{$auction->id}/questions", [
            'question' => '배터리 사이클이 몇 회인가요?',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('auction_questions', [
            'auction_id' => $auction->id,
            'question' => '배터리 사이클이 몇 회인가요?',
        ]);
    }

    public function test_seller_can_answer_question(): void
    {
        $seller = User::factory()->create();
        $auction = Auction::factory()->create(['user_id' => $seller->id]);
        $question = AuctionQuestion::create([
            'auction_id' => $auction->id,
            'user_id' => User::factory()->create()->id,
            'question' => '질문입니다.',
        ]);

        $response = $this->actingAs($seller)->post("/questions/{$question->id}/answer", [
            'answer' => '42회입니다.',
        ]);

        $response->assertRedirect();
        $this->assertEquals('42회입니다.', $question->fresh()->answer);
        $this->assertNotNull($question->fresh()->answered_at);
    }

    public function test_non_seller_cannot_answer(): void
    {
        $auction = Auction::factory()->create();
        $question = AuctionQuestion::create([
            'auction_id' => $auction->id,
            'user_id' => User::factory()->create()->id,
            'question' => '질문입니다.',
        ]);
        $stranger = User::factory()->create();

        $response = $this->actingAs($stranger)->post("/questions/{$question->id}/answer", [
            'answer' => '답변',
        ]);

        $response->assertStatus(403);
    }
}
```

- [ ] **Step 2: QuestionController 작성**

```php
// app/Http/Controllers/QuestionController.php
<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\AuctionQuestion;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function store(Request $request, Auction $auction)
    {
        $request->validate(['question' => 'required|max:1000']);

        $auction->questions()->create([
            'user_id' => auth()->id(),
            'question' => $request->question,
        ]);

        return back()->with('success', '질문이 등록되었습니다.');
    }

    public function answer(Request $request, AuctionQuestion $question)
    {
        $auction = $question->auction;
        if ($auction->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate(['answer' => 'required|max:1000']);

        $question->update([
            'answer' => $request->answer,
            'answered_at' => now(),
        ]);

        return back()->with('success', '답변이 등록되었습니다.');
    }
}
```

- [ ] **Step 3: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\QuestionController;

Route::post('/auctions/{auction}/questions', [QuestionController::class, 'store'])->name('questions.store');
Route::post('/questions/{question}/answer', [QuestionController::class, 'answer'])->name('questions.answer');
```

- [ ] **Step 4: show.blade.php Q&A 탭 업데이트**

Q&A 탭의 "곧 추가됩니다" 부분을 실제 Q&A 목록 + 질문 폼으로 교체.

- [ ] **Step 5: 테스트 통과 확인**

```bash
php artisan test tests/Feature/QuestionTest.php
```

Expected: 3 tests PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/QuestionController.php routes/web.php resources/views/auctions/show.blade.php tests/Feature/QuestionTest.php
git commit -m "feat: add Q&A system for auction products"
```

### Task 18: InquiryController (채팅형 1:1 문의)

**Files:**
- Create: `app/Http/Controllers/InquiryController.php`
- Create: `app/Http/Controllers/Admin/InquiryController.php`
- Create: `resources/views/inquiries/index.blade.php`
- Create: `resources/views/inquiries/show.blade.php`
- Create: `resources/views/admin/inquiries/index.blade.php`
- Create: `resources/views/admin/inquiries/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/InquiryTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/InquiryTest.php
<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\InquiryMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_inquiry(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/inquiries', [
            'subject' => '결제 관련 문의',
            'message' => '낙찰 받은 상품 결제가 안 됩니다.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiries', ['subject' => '결제 관련 문의']);
        $this->assertDatabaseHas('inquiry_messages', ['message' => '낙찰 받은 상품 결제가 안 됩니다.']);
    }

    public function test_user_can_send_message(): void
    {
        $user = User::factory()->create();
        $inquiry = Inquiry::create(['user_id' => $user->id, 'subject' => '문의']);

        $response = $this->actingAs($user)->post("/inquiries/{$inquiry->id}/messages", [
            'message' => '추가 내용입니다.',
        ]);

        $response->assertRedirect();
        $this->assertCount(1, $inquiry->messages);
    }

    public function test_admin_can_reply(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $inquiry = Inquiry::create(['user_id' => $user->id, 'subject' => '문의']);

        $response = $this->actingAs($admin)->post("/admin/inquiries/{$inquiry->id}/messages", [
            'message' => '확인하겠습니다.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiry_messages', [
            'user_id' => $admin->id,
            'message' => '확인하겠습니다.',
        ]);
    }

    public function test_admin_can_close_inquiry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $inquiry = Inquiry::create(['user_id' => User::factory()->create()->id, 'subject' => '문의']);

        $response = $this->actingAs($admin)->patch("/admin/inquiries/{$inquiry->id}/close");

        $response->assertRedirect();
        $this->assertEquals('closed', $inquiry->fresh()->status);
    }

    public function test_other_user_cannot_access_inquiry(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $inquiry = Inquiry::create(['user_id' => $owner->id, 'subject' => '문의']);

        $response = $this->actingAs($other)->get("/inquiries/{$inquiry->id}");
        $response->assertStatus(403);
    }
}
```

- [ ] **Step 2: InquiryController + Admin\InquiryController 작성**

```php
// app/Http/Controllers/InquiryController.php
<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index()
    {
        $inquiries = auth()->user()->inquiries ?? Inquiry::where('user_id', auth()->id())->latest()->paginate(20);
        $inquiries = Inquiry::where('user_id', auth()->id())->latest()->paginate(20);
        return view('inquiries.index', compact('inquiries'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|max:255',
            'message' => 'required|max:2000',
        ]);

        $inquiry = Inquiry::create([
            'user_id' => auth()->id(),
            'subject' => $request->subject,
        ]);

        $inquiry->messages()->create([
            'user_id' => auth()->id(),
            'message' => $request->message,
        ]);

        return redirect()->route('inquiries.show', $inquiry)->with('success', '문의가 등록되었습니다.');
    }

    public function show(Inquiry $inquiry)
    {
        if ($inquiry->user_id !== auth()->id()) {
            abort(403);
        }

        $inquiry->load('messages.user');
        return view('inquiries.show', compact('inquiry'));
    }

    public function sendMessage(Request $request, Inquiry $inquiry)
    {
        if ($inquiry->user_id !== auth()->id()) {
            abort(403);
        }

        $request->validate(['message' => 'required|max:2000']);

        $inquiry->messages()->create([
            'user_id' => auth()->id(),
            'message' => $request->message,
        ]);

        return back();
    }
}
```

```php
// app/Http/Controllers/Admin/InquiryController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index()
    {
        $inquiries = Inquiry::with('user')->latest()->paginate(20);
        return view('admin.inquiries.index', compact('inquiries'));
    }

    public function show(Inquiry $inquiry)
    {
        $inquiry->load('messages.user');
        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function sendMessage(Request $request, Inquiry $inquiry)
    {
        $request->validate(['message' => 'required|max:2000']);

        $inquiry->messages()->create([
            'user_id' => auth()->id(),
            'message' => $request->message,
        ]);

        return back();
    }

    public function close(Inquiry $inquiry)
    {
        $inquiry->update(['status' => 'closed']);
        return back()->with('success', '문의가 종료되었습니다.');
    }
}
```

- [ ] **Step 3: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\InquiryController;

Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
Route::post('/inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->name('inquiries.show');
Route::post('/inquiries/{inquiry}/messages', [InquiryController::class, 'sendMessage'])->name('inquiries.messages');

// admin 그룹에 추가
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;

Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('admin.inquiries.index');
Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show'])->name('admin.inquiries.show');
Route::post('/inquiries/{inquiry}/messages', [AdminInquiryController::class, 'sendMessage'])->name('admin.inquiries.messages');
Route::patch('/inquiries/{inquiry}/close', [AdminInquiryController::class, 'close'])->name('admin.inquiries.close');
```

- [ ] **Step 4: 채팅 UI 뷰 작성**

`inquiries/show.blade.php`와 `admin/inquiries/show.blade.php`에 카카오톡 스타일 채팅 UI 구현. 핵심 구조:

```blade
{{-- resources/views/inquiries/show.blade.php --}}
<x-app-layout>
    <div class="max-w-2xl mx-auto py-6 px-4">
        <div class="bg-white rounded-lg border">
            <div class="p-4 border-b flex justify-between items-center">
                <div>
                    <h2 class="font-bold">{{ $inquiry->subject }}</h2>
                    <span class="text-xs {{ $inquiry->status === 'open' ? 'text-green-500' : 'text-gray-500' }}">
                        ● {{ $inquiry->status === 'open' ? '답변 대기중' : '종료됨' }}
                    </span>
                </div>
            </div>

            <div class="h-96 overflow-y-auto p-4 space-y-4" id="messages">
                @foreach($inquiry->messages as $msg)
                    <div class="flex {{ $msg->user_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <div class="{{ $msg->user_id === auth()->id() ? 'bg-blue-500 text-white rounded-br-none' : 'bg-gray-100 rounded-bl-none' }} rounded-2xl px-4 py-2 max-w-xs">
                            @if($msg->user->isAdmin())
                                <span class="text-xs font-bold {{ $msg->user_id === auth()->id() ? 'text-blue-100' : 'text-red-500' }}">관리자</span><br>
                            @endif
                            {{ $msg->message }}
                            <div class="text-xs {{ $msg->user_id === auth()->id() ? 'text-blue-200' : 'text-gray-400' }} mt-1">
                                {{ $msg->created_at->format('H:i') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($inquiry->status === 'open')
                <form method="POST" action="{{ route('inquiries.messages', $inquiry) }}" class="p-4 border-t flex gap-2">
                    @csrf
                    <input type="text" name="message" placeholder="메시지를 입력하세요..." required
                           class="flex-1 rounded-lg border-gray-300 text-sm">
                    <button type="submit" class="bg-blue-500 text-white px-4 rounded-lg text-sm">전송</button>
                </form>
            @else
                <div class="p-4 border-t text-center text-gray-500 text-sm">이 문의는 종료되었습니다.</div>
            @endif
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 5: 테스트 통과 확인**

```bash
php artisan test tests/Feature/InquiryTest.php
```

Expected: 5 tests PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/InquiryController.php app/Http/Controllers/Admin/InquiryController.php resources/views/inquiries/ resources/views/admin/inquiries/ routes/web.php tests/Feature/InquiryTest.php
git commit -m "feat: add chat-style 1:1 inquiry system with admin management"
```

---

## Step 10: 이니시스 결제 연동

### Task 19: PaymentController + 이니시스 연동

**Files:**
- Create: `app/Http/Controllers/PaymentController.php`
- Create: `app/Http/Controllers/Admin/PaymentController.php`
- Create: `resources/views/payments/checkout.blade.php`
- Create: `resources/views/my/payments.blade.php`
- Create: `resources/views/admin/payments/index.blade.php`
- Modify: `routes/web.php`
- Modify: `.env` (이니시스 설정)
- Test: `tests/Feature/PaymentTest.php`

- [ ] **Step 1: 테스트 작성**

```php
// tests/Feature/PaymentTest.php
<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_winner_can_access_checkout(): void
    {
        $winner = User::factory()->create();
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'winner_id' => $winner->id,
            'current_price' => 150000,
        ]);

        $response = $this->actingAs($winner)->get("/payments/{$auction->id}/checkout");
        $response->assertStatus(200);
    }

    public function test_non_winner_cannot_access_checkout(): void
    {
        $other = User::factory()->create();
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'winner_id' => User::factory()->create()->id,
        ]);

        $response = $this->actingAs($other)->get("/payments/{$auction->id}/checkout");
        $response->assertStatus(403);
    }

    public function test_payment_callback_updates_status(): void
    {
        $winner = User::factory()->create();
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'winner_id' => $winner->id,
            'current_price' => 150000,
        ]);

        $payment = Payment::create([
            'auction_id' => $auction->id,
            'user_id' => $winner->id,
            'amount' => 150000,
            'status' => 'pending',
        ]);

        // 이니시스 콜백 시뮬레이션
        $response = $this->post('/payments/callback', [
            'resultCode' => '0000',
            'tid' => 'TEST_TID_123',
            'MOID' => $payment->id,
            'TotPrice' => '150000',
        ]);

        $payment->refresh();
        $this->assertEquals('paid', $payment->status);
        $this->assertEquals('TEST_TID_123', $payment->pg_tid);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_duplicate_callback_is_ignored(): void
    {
        $payment = Payment::create([
            'auction_id' => Auction::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'amount' => 150000,
            'status' => 'paid',
            'pg_tid' => 'EXISTING_TID',
            'paid_at' => now(),
        ]);

        $response = $this->post('/payments/callback', [
            'resultCode' => '0000',
            'tid' => 'ANOTHER_TID',
            'MOID' => $payment->id,
            'TotPrice' => '150000',
        ]);

        // 이미 paid 상태이므로 변경 없음
        $this->assertEquals('EXISTING_TID', $payment->fresh()->pg_tid);
    }
}
```

- [ ] **Step 2: 테스트 실패 확인**

Run: `php artisan test tests/Feature/PaymentTest.php`
Expected: FAIL

- [ ] **Step 3: PaymentController 작성**

```php
// app/Http/Controllers/PaymentController.php
<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function checkout(Auction $auction)
    {
        if ($auction->winner_id !== auth()->id()) {
            abort(403, '낙찰자만 결제할 수 있습니다.');
        }

        $payment = Payment::firstOrCreate(
            ['auction_id' => $auction->id, 'user_id' => auth()->id()],
            ['amount' => $auction->current_price, 'status' => 'pending']
        );

        if ($payment->status === 'paid') {
            return redirect()->route('auctions.show', $auction)
                ->with('success', '이미 결제가 완료되었습니다.');
        }

        return view('payments.checkout', compact('auction', 'payment'));
    }

    public function process(Request $request, Auction $auction)
    {
        // 이니시스 INIStdPay 결제 요청 처리
        // 실제 구현 시 이니시스 SDK 연동
        $payment = Payment::where('auction_id', $auction->id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return view('payments.checkout', compact('auction', 'payment'));
    }

    public function callback(Request $request)
    {
        $paymentId = $request->input('MOID');
        $resultCode = $request->input('resultCode');
        $tid = $request->input('tid');

        $payment = Payment::findOrFail($paymentId);

        // Idempotency: 이미 처리된 결제는 무시
        if ($payment->status === 'paid') {
            return response()->json(['status' => 'already_paid']);
        }

        if ($resultCode === '0000') {
            $payment->update([
                'status' => 'paid',
                'pg_tid' => $tid,
                'paid_at' => now(),
            ]);
            return response()->json(['status' => 'success']);
        }

        $payment->update(['status' => 'failed']);
        return response()->json(['status' => 'failed']);
    }

    public function myPayments()
    {
        $payments = Payment::where('user_id', auth()->id())
            ->with('auction')
            ->latest()
            ->paginate(20);

        return view('my.payments', compact('payments'));
    }
}
```

```php
// app/Http/Controllers/Admin/PaymentController.php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with(['auction', 'user'])->latest()->paginate(20);
        return view('admin.payments.index', compact('payments'));
    }
}
```

- [ ] **Step 4: 라우트 등록**

```php
// routes/web.php — auth 그룹에 추가
use App\Http\Controllers\PaymentController;

Route::get('/payments/{auction}/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
Route::post('/payments/{auction}/process', [PaymentController::class, 'process'])->name('payments.process');
Route::get('/my/payments', [PaymentController::class, 'myPayments'])->name('my.payments');

// 이니시스 콜백은 auth 없이 접근 가능해야 함 (CSRF 제외 필요)
Route::post('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');

// admin 그룹에 추가
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;

Route::get('/payments', [AdminPaymentController::class, 'index'])->name('admin.payments.index');
```

`bootstrap/app.php`에서 `/payments/callback` 라우트를 CSRF 검증에서 제외:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->validateCsrfTokens(except: [
        'payments/callback',
    ]);
})
```

- [ ] **Step 5: 결제 페이지 뷰 작성**

```blade
{{-- resources/views/payments/checkout.blade.php --}}
<x-app-layout>
    <div class="max-w-lg mx-auto py-6 px-4">
        <h1 class="text-2xl font-bold mb-6">결제</h1>

        <div class="bg-white p-6 rounded-lg border">
            <h2 class="font-bold text-lg">{{ $auction->title }}</h2>
            <p class="text-sm text-gray-500 mt-1">경매 #{{ $auction->id }}</p>

            <div class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">낙찰가</span>
                    <span class="font-bold text-lg">₩{{ number_format($payment->amount) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">상태</span>
                    <span class="{{ $payment->status === 'paid' ? 'text-green-500' : 'text-yellow-500' }}">
                        {{ $payment->status === 'paid' ? '결제 완료' : '결제 대기' }}
                    </span>
                </div>
            </div>

            @if($payment->status !== 'paid')
                <div class="mt-6">
                    {{-- 이니시스 INIStdPay 결제 폼 --}}
                    <form id="ini-pay-form" method="POST" action="{{ route('payments.process', $auction) }}">
                        @csrf
                        <input type="hidden" name="goodname" value="{{ $auction->title }}">
                        <input type="hidden" name="price" value="{{ $payment->amount }}">
                        <input type="hidden" name="mid" value="{{ config('services.inicis.mid', 'INIpayTest') }}">
                        <input type="hidden" name="oid" value="{{ $payment->id }}">
                        <button type="submit"
                                class="w-full bg-blue-500 text-white py-3 rounded-lg font-bold hover:bg-blue-600">
                            ₩{{ number_format($payment->amount) }} 결제하기
                        </button>
                    </form>
                    <p class="text-xs text-gray-400 mt-2 text-center">이니시스 결제 연동 (테스트 모드)</p>
                </div>
            @else
                <div class="mt-6 text-center text-green-500 font-bold">결제가 완료되었습니다.</div>
            @endif
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 6: 테스트 통과 확인**

```bash
php artisan test tests/Feature/PaymentTest.php
```

Expected: 4 tests PASS

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/PaymentController.php app/Http/Controllers/Admin/PaymentController.php resources/views/payments/ resources/views/my/payments.blade.php resources/views/admin/payments/ routes/web.php bootstrap/app.php tests/Feature/PaymentTest.php
git commit -m "feat: add Inicis payment integration with checkout and callback"
```

---

## Final: 전체 테스트 실행

### Task 20: 전체 테스트 통과 확인

- [ ] **Step 1: 전체 테스트 실행**

```bash
php artisan test
```

Expected: 모든 테스트 PASS

- [ ] **Step 2: 서버 구동 및 수동 확인**

```bash
php artisan serve &
php artisan reverb:start &
php artisan queue:work &
php artisan schedule:work &
```

체크리스트:
- 회원가입/로그인
- 경매 등록 (다중 이미지)
- 경매 목록 (필터, 검색, 카운트다운)
- 실시간 입찰 (브라우저 2개)
- 자동 입찰
- 즉시구매
- 경매 자동 종료/활성화
- 알림 (인앱)
- 관리자 대시보드
- 카테고리 관리
- Q&A
- 1:1 문의
- 결제

- [ ] **Step 3: Final Commit**

```bash
git add -A
git commit -m "chore: complete live auction bidding platform - all 10 steps implemented"
```
