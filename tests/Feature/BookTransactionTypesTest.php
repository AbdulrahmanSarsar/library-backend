<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\BabelShipment;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\ReturnReminderNotification;
use App\Services\AdminReportService;
use App\Services\OrderService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookTransactionTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    private function fixture(): array
    {
        $reader = User::create(['name' => 'Rental Test Reader', 'phone' => '+963991223411', 'password' => 'password-test']);
        $admin = User::create(['name' => 'Rental Test Admin', 'phone' => '+963991223412', 'password' => 'password-test']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $category = Category::create(['name_ar' => 'تصنيف عمليات', 'slug' => 'book-transaction-type-tests']);
        $author = Author::create(['name' => 'Transaction Test Author']);
        $catalog = [
            'description' => 'Description',
            'category_id' => $category->id,
            'author_id' => $author->id,
            'quantity' => 8,
        ];
        $rental = Book::create($catalog + ['title' => 'Book for Rental', 'price' => 1000]);
        $sale = Book::create($catalog + ['title' => 'Book for Sale', 'price' => 4000, 'transaction_type' => 'sale']);

        return [$reader, $admin, $rental, $sale];
    }

    private function payload(array $items): array
    {
        return [
            'items' => $items,
            'payment_method' => 'cash_on_delivery',
            'address_text' => 'Test address',
            'latitude' => 33.5,
            'longitude' => 36.3,
        ];
    }

    public function test_additive_upgrade_preserves_already_populated_books_and_rental_order_lines(): void
    {
        // Separate in-memory connection, pre-feature schema and real rows.
        // Running the actual migration here cannot modify the suite's database.
        $previous = DB::getDefaultConnection();
        config(['database.connections.transaction_upgrade' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
        ]]);
        $connection = DB::connection('transaction_upgrade');
        $schema = $connection->getSchemaBuilder();
        $schema->create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('quantity');
        });
        $schema->create('orders', function (Blueprint $table) {
            $table->id();
        });
        $schema->create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->date('return_date');
            $table->timestamp('returned_at')->nullable();
            $table->unique(['order_id', 'book_id']);
            $table->index(['return_date', 'returned_at']);
        });
        $connection->table('books')->insert(['id' => 42, 'title' => 'Original', 'quantity' => 9]);
        $connection->table('orders')->insert(['id' => 8]);
        $line = [
            'id' => 15, 'order_id' => 8, 'book_id' => 42, 'quantity' => 2,
            'unit_price' => 1250, 'return_date' => '2026-12-19', 'returned_at' => '2026-12-18 12:00:00',
        ];
        $connection->table('order_items')->insert($line);

        try {
            DB::setDefaultConnection('transaction_upgrade');
            Schema::clearResolvedInstance('db.schema');
            $migration = require database_path('migrations/2027_01_01_120100_add_transaction_type_to_books_and_order_items.php');
            $migration->up();

            $book = $connection->table('books')->where('id', 42)->first();
            $this->assertSame('Original', $book->title);
            $this->assertSame(9, (int) $book->quantity);
            $this->assertSame('rent', $book->transaction_type);
            $upgraded = (array) $connection->table('order_items')->where('id', 15)->first();
            $this->assertSame('rent', $upgraded['transaction_type']);
            unset($upgraded['transaction_type']);
            $this->assertEquals($line, $upgraded);

            $connection->table('books')->insert(['id' => 43, 'title' => 'Sale', 'quantity' => 7, 'transaction_type' => 'sale']);
            $connection->table('order_items')->insert([
                'id' => 16, 'order_id' => 8, 'book_id' => 43, 'quantity' => 1, 'unit_price' => 5000,
                'transaction_type' => 'sale', 'return_date' => null,
            ]);
            $this->assertNull($connection->table('order_items')->where('id', 16)->value('return_date'));
        } finally {
            DB::setDefaultConnection($previous);
            Schema::clearResolvedInstance('db.schema');
            DB::purge('transaction_upgrade');
        }
    }

    public function test_existing_books_default_to_rent_and_admin_can_create_and_filter_sale_books(): void
    {
        [, $admin, $rental] = $this->fixture();
        $this->assertSame('rent', $rental->fresh()->transaction_type);
        $legacy = Book::where('title', 'رحلة بين الصفحات')->firstOrFail();
        $this->assertSame('rent', $legacy->transaction_type);
        $this->assertNotNull($legacy->author_id);
        $this->assertNotNull($legacy->description);

        $this->actingAs($admin)->get('/admin/books/create')->assertOk()->assertSee('name="transaction_type"', false);
        $input = [
            'title_ar' => 'Admin Sale Item',
            'description_ar' => 'Description',
            'author_name_ar' => 'New author',
            'category_id' => $rental->category_id,
            'quantity' => 7,
            'price' => 3000,
            'transaction_type' => 'sale',
        ];
        $this->post('/admin/books', $input)->assertRedirect();
        $created = Book::where('title', 'Admin Sale Item')->firstOrFail();
        $this->getJson("/api/v1/books/{$created->id}")->assertOk()->assertJsonPath('data.transaction_type', 'sale');
        $this->get('/admin/books?transaction_type=sale')->assertOk()->assertSee('Admin Sale Item')->assertDontSee('Book for Rental');
        $this->post('/admin/books', array_replace($input, ['transaction_type' => 'other']))->assertSessionHasErrors('transaction_type');
    }

    public function test_return_date_validation_is_based_on_the_actual_book_and_accepts_one_to_thirty_days(): void
    {
        [$reader, , $rental, $sale] = $this->fixture();
        Sanctum::actingAs($reader);
        foreach ([null, today()->toDateString(), today()->addDays(31)->toDateString()] as $date) {
            $this->postJson('/api/v1/orders', $this->payload([[
                'book_id' => $rental->id, 'quantity' => 1, 'return_date' => $date, 'transaction_type' => 'sale',
            ]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.return_date');
        }
        $this->postJson('/api/v1/orders', $this->payload([[
            'book_id' => $sale->id, 'quantity' => 1, 'return_date' => today()->addDays(3)->toDateString(), 'transaction_type' => 'rent',
        ]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.return_date');

        $this->assertSame(0, $reader->orders()->count());
        foreach ([1, 30] as $day) {
            $this->postJson('/api/v1/orders', $this->payload([[
                'book_id' => $rental->id, 'quantity' => 1, 'return_date' => today()->addDays($day)->toDateString(),
            ]]))->assertCreated()->assertJsonPath('data.items.0.transaction_type', 'rent');
        }

        $this->postJson('/api/v1/orders', $this->payload([[
            'book_id' => $sale->id, 'quantity' => 1,
        ]]))->assertCreated()->assertJsonPath('data.items.0.transaction_type', 'sale')
            ->assertJsonPath('data.items.0.return_date', null)->assertJsonPath('data.items.0.days_left', null);
    }

    public function test_mixed_order_snapshots_and_stock_lifecycle_prevent_sale_returns_and_preserve_rentals(): void
    {
        [$reader, $admin, $rental, $sale] = $this->fixture();
        Sanctum::actingAs($reader);
        $date = today()->addDays(3)->toDateString();
        $id = $this->postJson('/api/v1/orders', $this->payload([
            ['book_id' => $rental->id, 'quantity' => 2, 'return_date' => $date],
            ['book_id' => $sale->id, 'quantity' => 1, 'return_date' => null],
        ]))->assertCreated()->assertJsonPath('data.total_price', 6000)->json('data.id');

        $order = Order::findOrFail($id);
        $rentItem = $order->items()->where('book_id', $rental->id)->firstOrFail();
        $saleItem = $order->items()->where('book_id', $sale->id)->firstOrFail();
        $rental->update(['transaction_type' => 'sale', 'price' => 9000]);
        $sale->update(['transaction_type' => 'rent', 'price' => 8000]);
        $this->getJson("/api/v1/orders/{$id}")->assertOk()
            ->assertJsonPath('data.items.0.transaction_type', 'rent')
            ->assertJsonPath('data.items.0.return_date', $date)
            ->assertJsonPath('data.items.1.transaction_type', 'sale')
            ->assertJsonPath('data.items.1.return_date', null)
            ->assertJsonPath('data.items.1.returned_at', null)
            ->assertJsonPath('data.items.1.days_left', null)
            ->assertJsonPath('data.total_price', 6000);
        $this->assertSame(8, $rental->fresh()->quantity);
        $this->assertSame(8, $sale->fresh()->quantity);

        $this->actingAs($admin, 'web');
        $this->patch("/admin/orders/{$id}", ['status' => 'sent'])->assertSessionHas('success');
        $this->patch("/admin/orders/{$id}", ['status' => 'received'])->assertSessionHas('success');
        $this->assertSame(6, $rental->fresh()->quantity);
        $this->assertSame(7, $sale->fresh()->quantity);
        $this->assertSame(2, (int) OrderItem::activeBorrows()->where('order_id', $id)->sum('quantity'));
        $this->get("/admin/orders/{$id}")->assertOk()->assertSee('بيع نهائي')->assertSee($date);

        $this->patch("/admin/orders/{$id}/items/{$saleItem->id}/return")->assertSessionHasErrors('return');
        $this->assertSame(7, $sale->fresh()->quantity);
        $this->assertNull($saleItem->fresh()->returned_at);
        $this->patch("/admin/orders/{$id}/items/{$rentItem->id}/return")->assertSessionHas('success');
        $this->patch("/admin/orders/{$id}/items/{$rentItem->id}/return")->assertSessionHas('success');
        $this->assertSame(8, $rental->fresh()->quantity);
        $this->assertSame(7, $sale->fresh()->quantity);
        $this->assertNotNull($rentItem->fresh()->returned_at);
        $this->assertSame(0, (int) OrderItem::activeBorrows()->where('order_id', $id)->sum('quantity'));
    }

    public function test_reports_and_reminders_distinguish_sale_from_rental_using_order_line_snapshots(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(2));
        [$reader, $admin, $rental, $sale] = $this->fixture();
        $service = app(OrderService::class);
        $order = $service->place($reader, $this->payload([
            ['book_id' => $rental->id, 'quantity' => 2, 'return_date' => today()->addDay()->toDateString()],
            ['book_id' => $sale->id, 'quantity' => 1],
        ]));
        $order = $service->changeStatus($order, OrderStatus::Sent, $admin);
        $service->changeStatus($order, OrderStatus::Received, $reader);
        $service->changePaymentStatus($order, PaymentStatus::Paid, $admin);
        $saleOnly = $service->place($reader, $this->payload([['book_id' => $sale->id, 'quantity' => 1]]));
        $saleOnly = $service->changeStatus($saleOnly, OrderStatus::Sent, $admin);
        $service->changeStatus($saleOnly, OrderStatus::Received, $reader);
        $rental->update(['transaction_type' => 'sale']);
        $sale->update(['transaction_type' => 'rent']);
        $this->travel(2)->days();

        $this->artisan('books:send-return-reminders')->assertSuccessful();
        Notification::assertSentToTimes($reader, ReturnReminderNotification::class, 1);
        Notification::assertSentTo($reader, ReturnReminderNotification::class,
            fn ($notification) => $notification->item->book_id === $rental->id);

        $report = app(AdminReportService::class)->build(null, null);
        $this->assertSame(4, $report['total_books']);
        $this->assertSame(2, $report['unreturned_books']);
        $this->assertSame(2, $report['rental_books']);
        $this->assertSame(2, $report['sale_books']);
        $this->assertSame(2000.0, $report['paid_rent_revenue']);
        $this->assertSame(4000.0, $report['paid_sale_revenue']);
        $this->assertSame(6000.0, $report['paid_revenue']);
        $this->assertSame(2, $report['monthly']->last()['rent_count']);
        $this->assertSame(2, $report['monthly']->last()['sale_count']);

        $this->actingAs($admin, 'web')->get('/admin/orders?overdue=1')->assertOk()->assertSee($order->code)->assertDontSee($saleOnly->code);
        $this->get('/admin/reports')->assertOk()->assertSee('قيمة بنود البيع المدفوعة');
        $this->get('/admin/reports?export=1')->assertOk()->assertSee('نسخ الاستعارة المرسلة أو المستلمة');
        $this->get('/admin/reports/export')->assertDownload();
        $this->delete("/admin/books/{$sale->id}")->assertRedirect(route('admin.books.index'));
        $this->assertSoftDeleted($sale);
        $this->delete("/admin/books/{$rental->id}")->assertSessionHasErrors('book');
    }

    public function test_babel_registration_lock_blocks_conflicting_mutations_without_affecting_no_ops(): void
    {
        [$reader, $admin, $rental] = $this->fixture();
        $service = app(OrderService::class);
        $order = $service->place($reader, $this->payload([[
            'book_id' => $rental->id, 'quantity' => 1, 'return_date' => today()->addDay()->toDateString(),
        ]]));
        $shipment = BabelShipment::create([
            'order_id' => $order->id,
            'submitted_by' => $admin->id,
            'reference' => 'LIB-SYNTHETIC',
            'state' => BabelShipment::SUBMITTING,
            'cod_amount' => 1000,
            'is_new_syp' => true,
            'weight_kg' => 1,
            'pickup_type' => 'pickup',
        ]);
        $this->assertSame(OrderStatus::Preparing, $service->changeStatus($order, OrderStatus::Preparing, $admin)->status);
        $this->assertSame(PaymentStatus::Unpaid, $service->changePaymentStatus($order, PaymentStatus::Unpaid, $admin)->payment_status);
        $this->actingAs($admin, 'web')->patch("/admin/orders/{$order->id}", ['status' => 'sent'])->assertSessionHasErrors('babel');

        $shipment->update(['state' => BabelShipment::UNCERTAIN]);
        $this->patch("/admin/orders/{$order->id}", ['status' => 'preparing', 'payment_status' => 'paid'])->assertSessionHasErrors('babel');
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(8, $rental->fresh()->quantity);

        $shipment->update(['state' => BabelShipment::REGISTERED, 'awb' => 'synthetic-awb']);
        Sanctum::actingAs($reader);
        $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertUnprocessable()->assertJsonValidationErrors('babel');
        $this->actingAs($admin, 'web');
        $this->patch("/admin/orders/{$order->id}", ['status' => 'sent', 'payment_status' => 'paid'])->assertSessionHasErrors('babel');
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(8, $rental->fresh()->quantity);
        $this->patch("/admin/orders/{$order->id}", ['status' => 'sent'])->assertSessionHas('success');
        $this->patch("/admin/orders/{$order->id}", ['status' => 'received', 'payment_status' => 'paid'])->assertSessionHas('success');
        $this->assertSame(OrderStatus::Received, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }
}
