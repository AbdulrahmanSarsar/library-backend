<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fixture(): array
    {
        $admin = User::create(['name' => 'Library Admin', 'phone' => '+963990112345', 'password' => 'password-test']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $reader = User::create(['name' => 'Library Reader', 'phone' => '+963990112346', 'password' => 'password-test']);
        $category = Category::create(['name_ar' => 'تصنيف اختبار', 'name_en' => 'Test category', 'slug' => 'admin-test-category']);
        $author = Author::create(['name' => 'Library Author']);
        $book = Book::create(['title' => 'Library Book', 'description' => 'Description', 'category_id' => $category->id, 'author_id' => $author->id, 'quantity' => 4, 'price' => 2500]);

        return [$admin, $reader, $category, $author, $book];
    }

    private function order(User $reader, Book $book): Order
    {
        return app(OrderService::class)->place($reader, [
            'items' => [['book_id' => $book->id, 'quantity' => 2, 'return_date' => today()->addDays(3)->toDateString()]],
            'payment_method' => 'cash_on_delivery', 'address_text' => 'Test address', 'latitude' => 33.5, 'longitude' => 36.3,
        ]);
    }

    public function test_admin_pages_and_authentication(): void
    {
        [$admin, $reader, , , $book] = $this->fixture();
        $order = $this->order($reader, $book);
        $this->get('/admin/login')->assertOk()->assertSee('name="phone"', false);
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->actingAs($reader)->get('/admin/books')->assertForbidden();
        $this->actingAs($reader)->post('/admin/books', [])->assertForbidden();
        $this->post('/admin/logout')->assertForbidden();
        auth()->logout();
        $this->post('/admin/login', ['phone' => '0990112346', 'password' => 'password-test'])->assertSessionHasErrors('phone');
        $this->post('/admin/login', ['phone' => '0990112345', 'password' => 'password-test'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        foreach (['/admin/dashboard', '/admin/books', '/admin/books/create', "/admin/books/{$book->id}", "/admin/books/{$book->id}/edit", '/admin/categories-authors', '/admin/borrowers', '/admin/reports', '/admin/reports?export=1', '/admin/orders', "/admin/orders/{$order->id}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/search?q=Library')->assertOk()->assertSee('Library Book')->assertSee('Library Reader');
        $this->get('/admin/books?q=Library+Book')->assertSee('Library Book')->assertSee('Library Author');
        $this->get('/admin/orders?q=Library+Reader')->assertSee($order->code);
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_catalog_edit_and_book_upload_link_to_live_api(): void
    {
        [$admin, , $category, $author, $book] = $this->fixture();
        Storage::fake('public');
        $this->actingAs($admin);
        $this->post('/admin/categories', ['name_ar' => 'تصنيف جديد', 'name_en' => 'New category'])->assertRedirect();
        $new = Category::where('name_en', 'New category')->firstOrFail();
        $this->patch("/admin/categories/{$new->id}", ['name_ar' => 'تصنيف محدّث', 'name_en' => 'Updated category'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $new->id, 'name_en' => 'Updated category']);
        $this->post('/admin/authors', ['name' => 'Second Author'])->assertRedirect();
        $second = Author::where('name', 'Second Author')->firstOrFail();
        $this->patch("/admin/authors/{$second->id}", ['name' => 'Updated Author'])->assertRedirect();
        $this->assertDatabaseHas('authors', ['id' => $second->id, 'name' => 'Updated Author']);
        $file = UploadedFile::fake()->createWithContent('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jv8sAAAAASUVORK5CYII='));
        $payload = ['title_ar' => 'New Web Book', 'title_en' => 'English web book', 'description_ar' => 'Description', 'description_en' => 'English description', 'author_name_ar' => 'New Author',
            'category_id' => $new->id, 'quantity' => 3, 'price' => '88.50', 'isbn' => 'ABC', 'publish_year' => 2000];
        $this->post('/admin/books', $payload + ['cover' => $file])->assertRedirect();
        $created = Book::where('title', 'New Web Book')->firstOrFail();
        $this->assertSame('New Author', $created->author->name);
        Storage::disk('public')->assertExists($created->cover_path);
        $this->getJson("/api/v1/books/{$created->id}")->assertOk()->assertJsonPath('data.title', 'New Web Book')->assertJsonPath('data.price', 88.5)->assertJsonPath('data.is_favorite', false);
        $this->withHeader('Accept-Language', 'en')->getJson("/api/v1/books/{$created->id}")->assertOk()->assertJsonPath('data.title', 'English web book');
        $this->withHeader('Accept-Language', 'ar');
        $this->getJson('/api/v1/books')->assertOk();
        $this->getJson("/api/v1/categories/{$new->id}/books")->assertOk();
        $this->getJson('/api/v1/search?q=New+Web')->assertOk();
        $this->put("/admin/books/{$created->id}", array_replace($payload, ['quantity' => 5, 'original_quantity' => 3]))->assertRedirect(route('admin.books.show', $created));
        $this->assertSame(5, $created->fresh()->quantity);
        $this->put("/admin/books/{$created->id}", array_replace($payload, ['quantity' => 4, 'original_quantity' => 3]))->assertSessionHasErrors('quantity');
        $this->assertSame(5, $created->fresh()->quantity);
        $this->delete("/admin/categories/{$category->id}")->assertSessionHasErrors('category');
        $this->delete("/admin/authors/{$author->id}")->assertSessionHasErrors('author');
        $this->delete("/admin/books/{$book->id}")->assertRedirect(route('admin.books.index'));
        $this->assertSoftDeleted($book);
    }

    public function test_web_dispatch_payment_and_return_preserve_stock(): void
    {
        [$admin,$reader,,, $book] = $this->fixture();
        $order = $this->order($reader, $book);
        $other = $this->order($reader, $book);
        $item = $order->items()->firstOrFail();
        $this->actingAs($admin);
        $this->delete("/admin/books/{$book->id}")->assertSessionHasErrors('book');
        $this->patch("/admin/orders/{$order->id}/items/{$item->id}/return")->assertSessionHasErrors('return');
        $this->patch("/admin/orders/{$order->id}", ['status' => 'sent', 'payment_status' => 'paid'])->assertSessionHas('success');
        $this->assertSame(2, $book->fresh()->quantity);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->patch("/admin/orders/{$order->id}", ['status' => 'received'])->assertSessionHas('success');
        $this->assertSame(OrderStatus::Received, $order->fresh()->status);
        $this->patch("/admin/orders/{$other->id}/items/{$item->id}/return")->assertNotFound();
        $this->patch("/admin/orders/{$order->id}/items/{$item->id}/return")->assertSessionHas('success');
        $this->patch("/admin/orders/{$order->id}/items/{$item->id}/return")->assertSessionHas('success');
        $this->assertSame(4, $book->fresh()->quantity);
        $this->assertNotNull($item->fresh()->returned_at);
        $this->get('/admin/reports?period=day')->assertOk()->assertSee('5,000.00');
    }
}
