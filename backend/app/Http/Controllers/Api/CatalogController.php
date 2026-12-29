<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\TransferRoute;
use App\Models\TransportService;
use App\Models\Vehicle;
use App\Models\Post;
use App\Models\Product;
use App\Models\Reel;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Read-only data for the Astro website. Response shapes mirror the website's
 * TypeScript types (frontend/src/data/*.ts) so pages don't need to change.
 */
class CatalogController extends Controller
{
    public static function media(?string $path): ?string
    {
        if (! $path) return null;
        return str_starts_with($path, 'http') ? $path : Storage::disk('public')->url($path);
    }

    public static function productUrl(Product $p): string
    {
        return '/' . ($p->type === 'ticket' ? 'tickets' : 'tours') . '/' . $p->slug;
    }

    public function catalog(): JsonResponse
    {
        $cats = Category::with('children')->active()->orderBy('sort_order')->get();
        $activeIds = $cats->pluck('id');
        $products = Product::with(['category.parent', 'categories.parent', 'priceRules'])->active()->orderBy('sort_order')->get()
            // a product is visible if at least one of its categories (main or extra) is active
            ->filter(fn (Product $p) => $this->productCategories($p)->contains(fn ($c) => $c->is_active && (! $c->parent || $c->parent->is_active)));
        $counts = [];
        foreach ($products as $p) foreach ($this->productCategories($p)->pluck('slug')->unique() as $slug) $counts[$slug] = ($counts[$slug] ?? 0) + 1;

        $mapCat = fn (Category $c) => [
            'slug' => $c->slug, 'name' => $c->name, 'icon' => $c->icon, 'blurb' => $c->blurb, 'description' => $c->description,
            'color' => $c->color, 'image' => self::media($c->image), 'imageAlt' => $c->image_alt ?: $c->name,
            'href' => $c->link_url ?: "/category/{$c->slug}", 'parent' => $c->parent_id ? optional($cats->firstWhere('id', $c->parent_id))->slug : null,
            'showInMenu' => (bool) $c->show_in_menu, 'count' => $counts[$c->slug] ?? 0, 'sort' => (int) $c->sort_order,
            'seo' => ['title' => $c->seo_title, 'description' => $c->seo_description],
        ];
        $categories = $cats->filter(fn ($c) => ! $c->parent_id || $activeIds->contains($c->parent_id))->map($mapCat)->values();

        return response()->json([
            'categories' => $categories,
            'products' => $products->map(fn (Product $p) => $this->product($p))->values(),
            'site' => $this->site(),
            'transport' => $this->transport(),
        ])->header('Cache-Control', 'public, max-age=30');
    }

    /** Main category + extra categories + the parents of any subcategories. */
    private function productCategories(Product $p)
    {
        $all = collect([$p->category])->merge($p->categories)->filter();
        return $all->merge($all->pluck('parent')->filter())->unique('id')->values();
    }

    private function product(Product $p): array
    {
        $isTicket = $p->type === 'ticket';
        // Admin prices are before VAT; the website always shows VAT-inclusive prices.
        $vf = $p->vatFactor();
        $v = fn ($n) => round((float) $n * $vf, 2);
        $onRequest = $p->pricing_method === 'on_request' || (float) $p->price <= 0;
        $base = $v($p->price);
        $child = $p->child_price !== null ? $v($p->child_price) : ($onRequest ? 0 : round($base * ($isTicket ? 0.8 : 0.75)));
        $galleryRaw = collect($p->gallery ?? []);
        $alts = collect($p->gallery_alt ?? [])->values();
        $gallery = $galleryRaw->map(fn ($g, $i) => ['src' => self::media($g), 'alt' => $alts[$i] ?? $p->title])->filter(fn ($g) => $g['src'])->values();
        $cover = self::media($p->cover_image) ?? ($gallery[0]['src'] ?? null);
        if ($cover && ! $gallery->contains(fn ($g) => $g['src'] === $cover)) $gallery->prepend(['src' => $cover, 'alt' => $p->cover_image_alt ?: $p->title]);

        // Lowest real price for "From AED …"
        $from = match ($p->pricing_method) {
            'per_group' => collect($p->group_prices ?? [])->pluck('price')->filter(fn ($v) => (float) $v > 0)->min() ?: (float) $p->price,
            'duration' => collect($p->package_options ?? [])->where('enabled', true)->pluck('price')->filter(fn ($v) => (float) $v > 0)->min() ?: (float) $p->price,
            default => (float) $p->price,
        };
        $from = $v($from);
        $onRequest = $p->pricing_method === 'on_request' || $from <= 0;

        return [
            'slug' => $p->slug,
            'type' => $p->type,
            'title' => $p->title,
            'category' => $p->category?->slug,
            'categories' => $this->productCategories($p)->pluck('slug')->values()->all(),
            'location' => $p->location ?? '',
            'image' => $cover,
            'imageAlt' => $p->cover_image_alt ?: $p->title,
            'duration' => $p->duration ?? '',
            'timing' => $p->timing,
            'price' => $onRequest ? 0 : $from,
            'onRequest' => $onRequest,
            'vatIncluded' => (float) $p->vat_percent > 0,
            // e.g. "Up to 4 guests" under a private group price
            'priceNote' => $p->pricing_method === 'per_group'
                ? (($t = collect($p->group_prices ?? [])->filter(fn ($g) => (float) ($g['price'] ?? 0) > 0)->sortBy('price')->first()) && ! empty($t['max_pax']) ? "Up to {$t['max_pax']} guests" : null)
                : null,
            'oldPrice' => null,
            'rating' => (float) $p->rating,
            'reviews' => (int) $p->reviews_count,
            'badge' => null,
            'featured' => (bool) $p->is_featured,
            'featuredOrder' => (int) $p->featured_order,
            'pickup' => (bool) $p->hotel_pickup,
            'instant' => false,
            'style' => $p->tour_style,
            'pricing' => $p->pricing_method,
            'bookingForm' => $p->booking_form,
            'highlights' => array_values($p->highlights ?? []),
            'details' => [
                'gallery' => $gallery->take(12)->pluck('src')->all(),
                'galleryAlt' => $gallery->take(12)->pluck('alt')->all(),
                'overview' => collect(preg_split("/\n\s*\n/", (string) $p->overview))->map('trim')->filter()->values()->all(),
                'features' => $p->features ?? [],
                'inclusions' => array_values($p->inclusions ?? []),
                'exclusions' => array_values($p->exclusions ?? []),
                'itinerary' => collect($p->itinerary ?? [])->map(fn ($s) => [
                    'kind' => $s['kinds'][0] ?? $s['kind'] ?? 'guided', 'kinds' => array_values($s['kinds'] ?? [$s['kind'] ?? 'guided']),
                    'time' => $s['time'] ?? '', 'title' => $s['title'] ?? '', 'text' => $s['text'] ?? '',
                ])->values()->all(),
                'itineraryNote' => $p->itinerary_note,
                'pickup' => ($p->pickup_areas || $p->hotel_pickup) ? ['areas' => $p->pickup_areas ?? '', 'time' => $p->pickup_time ?? '', 'note' => $p->pickup_note] : null,
                'info' => array_values($p->good_to_know ?? []),
                'dressCode' => $p->dress_code,
                'cancellation' => array_values($p->cancellation ?? []),
                'faqs' => $p->faqs ?? [],
                'language' => $p->languages ?? 'English',
                'groupType' => $p->group_type ?? (Product::STYLES[$p->tour_style] ?? ''),
                'prices' => [
                    ['key' => 'adult', 'label' => 'Adult', 'sub' => 'Age 12+', 'price' => $base],
                    ['key' => 'child', 'label' => 'Child', 'sub' => 'Age 3–11', 'price' => $child],
                    ['key' => 'infant', 'label' => 'Infant', 'sub' => 'Under 3', 'price' => $v($p->infant_price)],
                ],
                'groupPrices' => $p->pricing_method === 'per_group' ? collect($p->group_prices ?? [])->map(fn ($g, $i) => [
                    'key' => (string) $i, 'label' => \App\Models\Product::groupLabel($g, $i), 'vehicle' => $g['vehicle'] ?? null,
                    'maxPax' => (int) ($g['max_pax'] ?? 0), 'price' => $v($g['price'] ?? 0),
                ])->values()->all() : [],
                'packages' => $p->pricing_method === 'duration' ? collect($p->package_options ?? [])->where('enabled', true)->map(fn ($o) => [
                    'key' => $o['key'], 'label' => $o['label'], 'hours' => $o['hours'] ?? null, 'price' => $v($o['price'] ?? 0),
                ])->values()->all() : [],
                'ticketOptions' => $isTicket ? collect($p->ticket_options ?? [])->where('enabled', true)->map(fn ($o) => [
                    'key' => $o['key'], 'label' => $o['label'],
                    'adult' => $v($o['adult'] ?? 0), 'child' => $v($o['child'] ?? 0), 'infant' => $v($o['infant'] ?? 0),
                ])->values()->all() : [],
                'seasonal' => $p->priceRules->where('is_active', true)->map(fn ($r) => [
                    'from' => $r->starts_on->toDateString(), 'to' => $r->ends_on->toDateString(), 'type' => $r->adjustment, 'value' => $r->adjustment === 'fixed' ? $v($r->value) : (float) $r->value,
                ])->values()->all(),
                'addons' => collect($p->addons ?? [])->map(fn ($a) => [
                    'key' => $a['key'], 'label' => $a['label'], 'sub' => $a['sub'] ?? null,
                    'price' => $v($a['price'] ?? 0), 'per' => $a['per'] ?? 'person',
                ])->values()->all(),
                'timeSlots' => array_values($p->time_slots ?? []),
                'minGuests' => max(1, (int) $p->min_pax),
                'maxGuests' => $p->max_pax ? (int) $p->max_pax : null,
                'minDeparture' => $p->min_departure_pax ? (int) $p->min_departure_pax : null,
                'closedWeekdays' => array_values(array_map('intval', $p->closed_weekdays ?? [])),
                'vat' => (float) $p->vat_percent ?: null,
                'related' => array_values($p->related_products ?? []),
                'minNoticeDays' => (int) $p->min_notice_days,
                'cutoffHours' => (int) $p->cutoff_hours,
                'confirmation' => $p->confirmation_method,
                'bookingOptions' => array_values(array_intersect(array_keys(Product::CONFIRMATION), $p->booking_options ?: [$p->confirmation_method])),
                'deposit' => $p->deposit_type && (float) $p->deposit_value > 0 ? ['type' => $p->deposit_type, 'value' => (float) $p->deposit_value] : null,
                'paymentDeadline' => $p->payment_deadline,
                'freeCancellationHours' => $p->free_cancellation_hours !== null ? (int) $p->free_cancellation_hours : null,
                'paymentLink' => (bool) $p->payment_link_on_request,
            ],
            'seo' => ['title' => $p->seo_title, 'description' => $p->seo_description],
        ];
    }

    private function transport(): array
    {
        $vehicles = Vehicle::where('is_active', true)->orderBy('sort_order')->get();
        return [
            'services' => TransportService::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($s) => [
                'slug' => $s->slug, 'title' => $s->title, 'summary' => $s->summary, 'description' => $s->description,
                'icon' => $s->icon, 'image' => self::media($s->image), 'pricing' => $s->pricing,
            ])->values(),
            'vehicles' => $vehicles->map(fn ($v) => [
                'id' => $v->id, 'slug' => $v->slug, 'name' => $v->name, 'class' => $v->vehicle_class, 'seats' => $v->seats, 'luggage' => $v->luggage,
                'description' => $v->description, 'features' => $v->features ?? [], 'services' => $v->services ?? [],
                'exterior' => collect($v->exterior_images ?? [])->map(fn ($i) => self::media($i))->values(),
                'interior' => collect($v->interior_images ?? [])->map(fn ($i) => self::media($i))->values(),
                'rates' => ['hourly' => (float) $v->hourly_rate, 'halfDay' => (float) $v->half_day_rate, 'fullDay' => (float) $v->full_day_rate,
                    'fullDayDubai' => (float) $v->full_day_dubai_rate, 'extraHour' => (float) $v->extra_hour_rate],
            ])->values(),
            'routes' => TransferRoute::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($r) => [
                'id' => $r->id, 'from' => $r->from_location, 'to' => $r->to_location, 'duration' => $r->duration,
                'prices' => collect($r->prices ?? [])->filter(fn ($x) => $vehicles->contains('id', (int) ($x['vehicle_id'] ?? 0)))->map(fn ($x) => [
                    'vehicleId' => (int) $x['vehicle_id'], 'oneWay' => (float) ($x['one_way'] ?? 0), 'roundTrip' => (float) ($x['round_trip'] ?? 0),
                ])->values(),
            ])->values(),
        ];
    }

    private function site(): array
    {
        $s = SiteSetting::current();
        $wa = preg_replace('/\D+/', '', (string) $s->whatsapp);
        $tel = fn ($n) => $n ? 'tel:' . preg_replace('/[^\d+]/', '', (string) $n) : null;

        return [
            'name' => 'Desert Voyagers Tourism',
            'legalName' => $s->company_name,
            'phone' => $s->phone,
            'phoneHref' => $tel($s->phone),
            'phone2' => $s->phone_2,
            'phone2Href' => $tel($s->phone_2),
            'whatsappNumber' => $wa,
            'whatsapp' => "https://wa.me/{$wa}?text=" . rawurlencode('Hi Desert Voyagers, I would like to book a tour'),
            'email' => $s->email,
            'hours' => $s->hours,
            'address' => $s->address,
            'poBox' => $s->po_box,
            'tradeLicence' => $s->trade_licence,
            'paymentMethods' => $s->payment_methods,
            'social' => ['facebook' => $s->facebook, 'instagram' => $s->instagram, 'youtube' => $s->youtube],
            'reviewLinks' => ['tripadvisor' => $s->tripadvisor_url, 'google' => $s->google_reviews_url],
            'award' => ['name' => $s->award_name, 'year' => $s->award_year, 'note' => $s->award_note, 'href' => $s->award_url ?: $s->tripadvisor_url, 'badge' => self::media($s->award_badge)],
            'bookingNote' => $s->booking_note ?: SiteSetting::DEFAULT_BOOKING_NOTE,
            'bookingPoints' => array_values(array_filter($s->booking_points ?: SiteSetting::DEFAULT_BOOKING_POINTS)),
            'rating' => ['average' => (float) $s->rating_average, 'total' => (int) $s->rating_total],
            'sections' => collect(SiteSetting::SECTIONS)->mapWithKeys(fn ($l, $k) => [$k => $s->sectionOn($k)]),
            'ga4' => $s->ga4_id,
            'gtm' => $s->gtm_id,
            'gscVerification' => $s->gsc_verification,
        ];
    }

    public function content(): JsonResponse
    {
        $reviews = Review::with('product')->where('is_published', true)->where('is_featured', true)
            ->orderByDesc('review_date')->limit(12)->get()->map(fn (Review $r) => [
                'name' => $r->name, 'country' => $r->country ?? '', 'flag' => '',
                'date' => $r->review_date?->format('M Y') ?? '', 'rating' => (int) $r->rating,
                'title' => $r->title ?? '', 'text' => $r->text,
                'tour' => $r->product?->title ?? '', 'tourHref' => $r->product ? self::productUrl($r->product) : '#',
                'source' => $r->source, 'sourceUrl' => $r->source_url, 'photo' => self::media($r->photo),
                'profileUrl' => $r->profile_url, 'avatar' => self::media($r->avatar),
            ])->values();

        $reels = Reel::with('product')->where('is_published', true)->orderBy('sort_order')->get()->map(fn (Reel $r) => [
            'title' => $r->title, 'guest' => $r->guest ?? '', 'duration' => $r->duration ?? '',
            'poster' => self::media($r->poster), 'video' => self::media($r->video), 'youtube' => $r->youtube_id,
            'tour' => $r->product?->title ?? '', 'tourHref' => $r->product ? self::productUrl($r->product) : '/tours',
        ])->values();

        $products = Product::active()->get()->keyBy('id');
        $posts = Post::where('is_published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')->get()->map(fn (Post $p) => [
                'slug' => $p->slug, 'title' => $p->title, 'excerpt' => $p->excerpt ?? '',
                'image' => self::media($p->cover_image), 'category' => $p->category ?? 'Travel',
                'date' => ($p->published_at ?? $p->created_at)->toDateString(), 'readTime' => $p->read_time ?? '',
                'html' => (string) $p->body,
                'related' => collect($p->related_products ?? [])->map(fn ($id) => $products->get($id))->filter()
                    ->map(fn ($prod) => self::productUrl($prod))->values()->all(),
                'seo' => ['title' => $p->seo_title, 'description' => $p->seo_description],
            ])->values();

        $s = SiteSetting::current();

        return response()->json([
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($b) => [
                'eyebrow' => $b->eyebrow, 'title' => $b->title, 'subtitle' => $b->subtitle, 'image' => self::media($b->image), 'imageAlt' => $b->image_alt ?: $b->title,
                'buttons' => collect([[$b->button1_label, $b->button1_url], [$b->button2_label, $b->button2_url]])->filter(fn ($x) => $x[0] && $x[1])->map(fn ($x) => ['label' => $x[0], 'href' => $x[1]])->values(),
            ])->values(),
            'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get()->groupBy('page')->map(fn ($g) => $g->map(fn ($f) => ['q' => $f->question, 'a' => $f->answer])->values()),
            'pages' => Page::where('is_active', true)->get()->mapWithKeys(fn ($pg) => [$pg->slug => [
                'title' => $pg->title, 'heading' => $pg->heading ?: $pg->title, 'html' => (string) $pg->body,
                'seo' => ['title' => $pg->seo_title, 'description' => $pg->seo_description],
            ]]),
            'redirects' => Redirect::where('is_active', true)->get()->mapWithKeys(fn ($r) => [rtrim($r->from_path, '/') ?: '/' => ['to' => $r->to_path, 'status' => (int) $r->status_code]]),
            'reviews' => $reviews,
            'reviewSummary' => ['average' => (float) ($s->rating_average ?? 0), 'total' => (int) ($s->rating_total ?? 0), 'breakdown' => $this->breakdown()],
            'reels' => $reels,
            'posts' => $posts,
        ])->header('Cache-Control', 'public, max-age=30');
    }

    /** % of published reviews per star (5★..1★). */
    private function breakdown(): array
    {
        $counts = Review::where('is_published', true)->selectRaw('rating, count(*) c')->groupBy('rating')->pluck('c', 'rating');
        $total = max(1, $counts->sum());
        return collect([5, 4, 3, 2, 1])->map(fn ($n) => (int) round(($counts[$n] ?? 0) / $total * 100))->all();
    }

    public function availability(string $slug, AvailabilityService $svc): JsonResponse
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        return response()->json($svc->overrides($product))->header('Cache-Control', 'no-cache');
    }
}
