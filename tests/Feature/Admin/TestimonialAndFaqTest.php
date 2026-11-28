<?php

use App\Enums\FaqCategory;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

test('non admins cannot manage testimonials or faqs', function (string $routeName) {
    $this->actingAs(User::factory()->create())->get(route($routeName))->assertForbidden();
})->with(['admin.testimonials.index', 'admin.faqs.index']);

test('admins can create a testimonial with a photo in several languages', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.testimonials.store'), [
            'name' => '  Putri  ',
            'role' => ['id' => 'Manajer Produk', 'en' => ''],
            'quote' => ['id' => 'Ringkasannya padat.', 'en' => 'Dense and useful.', 'ms' => ''],
            'avatar' => UploadedFile::fake()->image('putri.png'),
            'rating' => '5',
            'is_active' => '1',
            'sort_order' => '2',
        ])
        ->assertRedirect();

    $testimonial = Testimonial::query()->sole();

    expect($testimonial->name)->toBe('Putri')
        ->and($testimonial->role)->toBe(['id' => 'Manajer Produk'])
        ->and($testimonial->quote)->toBe(['id' => 'Ringkasannya padat.', 'en' => 'Dense and useful.'])
        ->and($testimonial->rating)->toBe(5)
        ->and($testimonial->sort_order)->toBe(2);
    Storage::disk('public')->assertExists($testimonial->avatar_path);
});

test('testimonials need a quote and a valid rating', function (array $payload, string $field, string $message) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.testimonials.store'), ['name' => 'Afif', 'quote' => ['id' => '', 'en' => '', 'ms' => ''], ...$payload])
        ->assertSessionHasErrors([$field => $message]);

    expect(Testimonial::query()->count())->toBe(0);
})->with([
    'no quote' => [[], 'quote.id', 'Isi testimoni minimal dalam satu bahasa.'],
    'rating above five' => [['quote' => ['id' => 'Bagus'], 'rating' => '6'], 'rating', 'Kolom rating harus bernilai antara 1 sampai 5.'],
]);

test('removing a testimonial photo deletes the file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('testimonials/lama.png', 'x');
    $testimonial = Testimonial::query()->create(['name' => 'Ghaza', 'quote' => ['id' => 'Mantap'], 'avatar_path' => 'testimonials/lama.png']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.testimonials.update', $testimonial), ['name' => 'Ghaza', 'quote' => ['id' => 'Mantap'], 'remove_avatar' => '1', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect($testimonial->refresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing('testimonials/lama.png');
});

test('the api lists active testimonials in order and in the language', function () {
    Testimonial::query()->create(['name' => 'Kedua', 'quote' => ['id' => 'Dua', 'en' => 'Two'], 'role' => ['en' => 'Engineer'], 'sort_order' => 2]);
    Testimonial::query()->create(['name' => 'Pertama', 'quote' => ['en' => 'Only English'], 'sort_order' => 1, 'rating' => 4]);
    Testimonial::query()->create(['name' => 'Mati', 'quote' => ['id' => 'Tersembunyi'], 'is_active' => false]);

    $this->getJson(route('api.v1.testimonials.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Pertama')
        ->assertJsonPath('data.0.quote', 'Only English')
        ->assertJsonPath('data.0.rating', 4)
        ->assertJsonPath('data.1.quote', 'Dua')
        ->assertJsonPath('data.1.role', 'Engineer');
});

test('admins can create a membership faq', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.faqs.store'), [
            'category' => 'membership',
            'question' => ['id' => 'Beneran seumur hidup?', 'en' => ''],
            'answer' => ['id' => 'Ya, sekali bayar.', 'en' => ''],
            'is_active' => '1',
        ])
        ->assertRedirect();

    $faq = Faq::query()->sole();

    expect($faq->category)->toBe(FaqCategory::Membership)
        ->and($faq->question)->toBe(['id' => 'Beneran seumur hidup?'])
        ->and($faq->answer)->toBe(['id' => 'Ya, sekali bayar.']);

    $this->get(route('admin.faqs.index', ['category' => 'membership']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/faqs/index')->has('faqs.data', 1)->where('faqs.data.0.category.label', 'Membership'));
});

test('faq questions and answers come in pairs', function (array $question, array $answer, string $field, string $message) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.faqs.store'), ['category' => 'general', 'question' => $question, 'answer' => $answer])
        ->assertSessionHasErrors([$field => $message]);

    expect(Faq::query()->count())->toBe(0);
})->with([
    'answer without question' => [['id' => 'Tanya'], ['id' => 'Jawab', 'en' => 'Answer'], 'question.en', 'Pertanyaan wajib diisi bila jawaban diisi.'],
    'question without answer' => [['id' => 'Tanya'], ['id' => ''], 'answer.id', 'Jawaban wajib diisi bila pertanyaan diisi.'],
    'nothing filled' => [['id' => ''], ['id' => ''], 'question.id', 'Isi pertanyaan minimal dalam satu bahasa.'],
]);

test('the api lists active faqs and can filter by category', function () {
    Faq::query()->create(['category' => FaqCategory::Membership, 'question' => ['id' => 'Bayar?'], 'answer' => ['id' => 'QRIS']]);
    Faq::query()->create(['category' => FaqCategory::General, 'question' => ['id' => 'Apa itu Readora?'], 'answer' => ['id' => 'Aplikasi ringkasan']]);
    Faq::query()->create(['category' => FaqCategory::General, 'question' => ['id' => 'Draf'], 'answer' => ['id' => 'Draf'], 'is_active' => false]);

    $this->getJson(route('api.v1.faqs.index'))->assertJsonCount(2, 'data')->assertJsonPath('data.0.category', 'general');

    $this->getJson(route('api.v1.faqs.index', ['category' => 'membership']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.question', 'Bayar?')
        ->assertJsonPath('data.0.answer', 'QRIS');

    $this->getJson(route('api.v1.faqs.index', ['category' => 'promo']))->assertUnprocessable();
});
