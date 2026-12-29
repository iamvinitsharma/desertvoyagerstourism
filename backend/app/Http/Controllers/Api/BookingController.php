<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\TransferRoute;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\Attribution;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Booking requests from the website. No online payment: the team confirms availability
 * (and sends a payment link if the guest asks) on WhatsApp / email.
 * Prices are always recomputed here, never trusted from the browser.
 */
class BookingController extends Controller
{
    /** Visit source the website sends with every form (see Layout.astro: dvAttribution). */
    private const ATTRIBUTION_RULES = ['attribution' => 'nullable|array', 'attribution.*' => 'nullable|string|max:400'];

    public function __construct(private AvailabilityService $availability, private PricingService $pricing) {}

    private const CONTACT_RULES = [
        'name' => 'required|string|max:100', 'email' => 'required|email|max:150',
        'phone' => ['required', 'string', 'max:40', 'regex:/^[+\d][\d\s()-]{6,}$/'],
        'notes' => 'nullable|string|max:2000',
    ];

    private function fail(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $message], $status);
    }

    private function ref(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion on WhatsApp
        do {
            $ref = 'DV-' . collect(range(1, 6))->map(fn () => $chars[random_int(0, strlen($chars) - 1)])->join('');
        } while (Enquiry::where('ref', $ref)->exists());
        return $ref;
    }

    /** Tour, safari, ticket or airport-layover booking request. */
    public function storeEnquiry(Request $request): JsonResponse
    {
        if ($request->filled('website')) return response()->json(['ok' => true, 'ref' => 'DV-OK']); // honeypot

        $v = Validator::make($request->all(), self::CONTACT_RULES + self::ATTRIBUTION_RULES + [
            'slug' => 'required|string', 'date' => 'required|date_format:Y-m-d', 'time' => 'nullable|string|max:10',
            'adult' => 'required|integer|min:1|max:60', 'child' => 'nullable|integer|min:0|max:60', 'infant' => 'nullable|integer|min:0|max:30',
            'option' => 'nullable|string|max:40', 'addons' => 'nullable|array', 'addons.*' => 'string',
            'hotel' => 'nullable|string|max:200', 'coupon' => 'nullable|string|max:40', 'payment_link' => 'nullable|boolean',
            'details' => 'nullable|array', 'details.*' => 'nullable|string|max:200',
            'mode' => 'nullable|string|in:' . implode(',', array_keys(Product::CONFIRMATION)),
        ], ['phone.regex' => 'Please enter a valid phone number.']);
        if ($v->fails()) return $this->fail($v->errors()->first());
        $d = $v->validated();

        $product = Product::with('priceRules')->active()->where('slug', $d['slug'])->first();
        if (! $product) return $this->fail('Experience not found', 404);
        $isTicket = $product->type === 'ticket';
        $isLayover = $product->booking_form === 'layover';

        $status = $this->availability->dayStatus($product, $d['date']);
        if ($status === 'past') return $this->fail('Please choose a later date. Bookings close ' . ($product->cutoff_hours ?: 24) . ' hours before.');
        if ($product->closedOn($d['date'])) {
            return $this->fail('This experience does not run on ' . \Illuminate\Support\Carbon::parse($d['date'])->format('l') . 's. Please choose another date', 409);
        }
        if ($status === 'soldout') return $this->fail('Sorry, that date is fully booked. Please choose another date', 409);

        $slots = $product->time_slots ?? [];
        $time = $d['time'] ?? null;
        if ($slots) {
            if (! in_array($time, $slots, true)) return $this->fail('Please choose a time');
            if (! $this->availability->slotOpen($product, $d['date'], $time)) return $this->fail('That time is too soon to book. Please pick a later time');
            if ($this->availability->slotStatus($product, $d['date'], $time) === 'soldout') return $this->fail('That time is sold out. Please pick another time', 409);
        }

        $details = array_filter($d['details'] ?? [], fn ($x) => $x !== null && $x !== '');
        if ($isLayover) {
            foreach (['arrival_flight' => 'arrival flight number', 'arrival_time' => 'arrival time', 'departure_flight' => 'departure flight number', 'departure_time' => 'departure time'] as $k => $label) {
                if (empty($details[$k])) return $this->fail("Please enter your {$label}");
            }
        }

        $q = $this->pricing->quote($product, $d);
        if ($q['error']) return $this->fail($q['error']);
        $c = $this->pricing->coupon($d['coupon'] ?? null, $q['total'], $product->id);
        if ($c['error'] && ! $c['coupon']) return $this->fail($c['error']);

        if ($q['label']) $details = ['option' => $q['label']] + $details;

        // Which booking option the guest used (must be switched on for this product)
        $allowed = $product->booking_options ?: [$product->confirmation_method];
        $mode = in_array($d['mode'] ?? null, $allowed, true) ? $d['mode'] : $product->confirmation_method;
        $details['confirmation'] = Product::CONFIRMATION[$mode] ?? $mode;
        $total = max(0, $q['total'] - $c['discount']);
        $amountDue = null;
        if ($mode === 'deposit' && $product->deposit_type && (float) $product->deposit_value > 0) {
            $amountDue = $product->deposit_type === 'percent' ? round($total * $product->deposit_value / 100, 2) : (float) $product->deposit_value;
            $details['deposit'] = $product->deposit_type === 'percent' ? rtrim(rtrim(number_format($product->deposit_value, 2), '0'), '.') . '% of the total' : 'AED ' . number_format($product->deposit_value);
        } elseif ($mode === 'full_payment') {
            $amountDue = $total ?: null;
        }
        if ($mode === 'quote') $details['quote'] = 'Quote requested';
        if ($product->payment_deadline) $details['payment_terms'] = $product->payment_deadline;
        if (($q['vat'] ?? 0) > 0) $details['vat'] = 'AED ' . number_format($q['vat'], 2) . ' (' . rtrim(rtrim((string) $product->vat_percent, '0'), '.') . '% VAT included)';
        if ($product->min_departure_pax && ((int) $d['adult'] + (int) ($d['child'] ?? 0)) < $product->min_departure_pax) {
            $details['departure'] = "Subject to minimum departure of {$product->min_departure_pax} guests";
        }
        if (! empty($d['payment_link'])) $details['payment_link'] = 'Yes';

        $enquiry = Enquiry::create([
            'ref' => $this->ref(), 'kind' => $isLayover ? 'layover' : 'product', 'product_id' => $product->id, 'tour_title' => $product->title,
            'date' => $d['date'], 'time_slot' => $slots ? $time : null,
            'adults' => (int) $d['adult'], 'children' => (int) ($d['child'] ?? 0), 'infants' => (int) ($d['infant'] ?? 0),
            'addons' => collect($product->addons ?? [])->whereIn('key', $d['addons'] ?? [])->pluck('label')->values()->all(),
            'estimated_total' => $mode === 'quote' ? 0 : $total, 'amount_due' => $amountDue && $amountDue > 0 ? $amountDue : null,
            'coupon_code' => $c['coupon']?->code, 'discount' => $c['discount'],
            'customer_name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'],
            ...Attribution::fromRequest($d['attribution'] ?? null),
            'hotel' => $d['hotel'] ?? null, 'notes' => $d['notes'] ?? null, 'details' => $details, 'status' => 'request_received',
        ]);
        if ($c['coupon'] && $c['discount'] > 0) $c['coupon']->increment('used_count');

        return response()->json([
            'ok' => true, 'ref' => $enquiry->ref, 'tour' => $product->title,
            'total' => (float) $enquiry->estimated_total, 'discount' => (float) $c['discount'], 'couponNote' => $c['error'],
        ]);
    }

    /** Transfer / chauffeur, customised tour and contact requests. */
    public function storeRequest(Request $request): JsonResponse
    {
        if ($request->filled('website')) return response()->json(['ok' => true, 'ref' => 'DV-OK']);
        $kind = $request->input('kind');
        if (! in_array($kind, ['transfer', 'custom', 'contact'], true)) return $this->fail('Unknown request type');

        $rules = self::CONTACT_RULES + self::ATTRIBUTION_RULES + match ($kind) {
            'transfer' => [
                'service' => 'nullable|string|max:120', 'trip' => 'required|in:one-way,round-trip,hourly,half-day,full-day,full-day-dubai',
                'route_id' => 'nullable|integer', 'vehicle_id' => 'nullable|integer',
                'pickup' => 'required|string|max:200', 'dropoff' => 'nullable|string|max:200',
                'pickup_date' => 'required|date_format:Y-m-d|after_or_equal:today', 'pickup_time' => 'required|date_format:H:i',
                'return_date' => 'nullable|required_if:trip,round-trip|date_format:Y-m-d|after_or_equal:pickup_date', 'return_time' => 'nullable|required_if:trip,round-trip|date_format:H:i',
                'hours' => 'nullable|integer|min:1|max:24',
                'passengers' => 'required|integer|min:1|max:60', 'luggage' => 'nullable|string|max:120', 'flight' => 'nullable|string|max:60',
                'coupon' => 'nullable|string|max:40', 'quote' => 'nullable|boolean',
            ],
            'custom' => [
                'date' => 'nullable|date_format:Y-m-d|after_or_equal:today', 'days' => 'nullable|string|max:40',
                'adult' => 'nullable|integer|min:1|max:200', 'child' => 'nullable|integer|min:0|max:100',
                'interests' => 'nullable|array', 'interests.*' => 'string|max:60', 'budget' => 'nullable|string|max:60',
                'destinations' => 'nullable|string|max:200', 'hotel' => 'nullable|string|max:200', 'country' => 'nullable|string|max:60',
            ],
            'contact' => ['subject' => 'nullable|string|max:150', 'notes' => 'required|string|max:2000'],
        };
        $v = Validator::make($request->all(), $rules, [
            'phone.regex' => 'Please enter a valid phone number.', 'return_date.required_if' => 'Please enter the return date',
            'return_time.required_if' => 'Please enter the return time', 'pickup.required' => 'Please enter the pickup location',
        ]);
        if ($v->fails()) return $this->fail($v->errors()->first());
        $d = $v->validated();

        $base = ['ref' => $this->ref(), 'kind' => $kind, 'customer_name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'],
            'notes' => $d['notes'] ?? null, 'status' => 'request_received'] + Attribution::fromRequest($d['attribution'] ?? null);

        if ($kind === 'transfer') {
            $route = ! empty($d['route_id']) ? TransferRoute::where('is_active', true)->find($d['route_id']) : null;
            $vehicle = ! empty($d['vehicle_id']) ? Vehicle::where('is_active', true)->find($d['vehicle_id']) : null;
            if ($vehicle && $vehicle->seats && $d['passengers'] > $vehicle->seats) {
                return $this->fail("The {$vehicle->name} seats up to {$vehicle->seats} passengers. Please choose a larger vehicle");
            }
            if (in_array($d['trip'], ['one-way', 'round-trip'], true) && empty($d['dropoff'])) return $this->fail('Please enter the drop-off location');

            // Price only when the route has a price for this vehicle (otherwise: quote)
            $total = 0.0;
            if ($vehicle && $route && in_array($d['trip'], ['one-way', 'round-trip'], true)) {
                $p = collect($route->prices ?? [])->first(fn ($x) => (int) ($x['vehicle_id'] ?? 0) === $vehicle->id);
                $total = (float) ($p[$d['trip'] === 'round-trip' ? 'round_trip' : 'one_way'] ?? 0);
                if ($d['trip'] === 'round-trip' && $total <= 0 && ! empty($p['one_way'])) {
                    // Return leg at the reverse route's fare (airport pickups include arrival charges), else the same fare
                    $reverse = \App\Models\TransferRoute::where('is_active', true)->where('from_location', $route->to_location)->where('to_location', $route->from_location)->where('id', '!=', $route->id)->first();
                    $back = collect($reverse?->prices ?? [])->first(fn ($x) => (int) ($x['vehicle_id'] ?? 0) === $vehicle->id);
                    $total = (float) $p['one_way'] + (float) (($back['one_way'] ?? 0) ?: $p['one_way']);
                }
            } elseif ($vehicle && $d['trip'] === 'hourly') {
                $total = (float) $vehicle->hourly_rate * (int) ($d['hours'] ?? 0);
            } elseif ($vehicle && $d['trip'] === 'half-day') {
                $total = (float) $vehicle->half_day_rate;
            } elseif ($vehicle && $d['trip'] === 'full-day') {
                $total = (float) $vehicle->full_day_rate;
            } elseif ($vehicle && $d['trip'] === 'full-day-dubai') {
                $total = (float) $vehicle->full_day_dubai_rate;
            }
            if (! empty($d['quote'])) $total = 0; // "Request a quote" button

            $c = $this->pricing->coupon($d['coupon'] ?? null, $total, null);
            if ($c['error'] && ! $c['coupon']) return $this->fail($c['error']);

            $title = $route ? "Transfer: {$route->label}" : ('Transfer: ' . $d['pickup'] . (! empty($d['dropoff']) ? ' → ' . $d['dropoff'] : ''));
            if (in_array($d['trip'], ['hourly', 'half-day', 'full-day', 'full-day-dubai'], true)) $title = 'Chauffeur service (' . ($d['trip'] === 'full-day-dubai' ? 'full day in Dubai' : str_replace('-', ' ', $d['trip'])) . ')';

            $e = Enquiry::create($base + [
                'tour_title' => $title, 'date' => $d['pickup_date'], 'time_slot' => $d['pickup_time'], 'adults' => $d['passengers'],
                'estimated_total' => max(0, $total - $c['discount']), 'coupon_code' => $c['coupon']?->code, 'discount' => $c['discount'],
                'hotel' => $d['pickup'],
                'details' => array_filter([
                    'service' => $d['service'] ?? null, 'trip' => ucfirst(str_replace('-', ' ', $d['trip'])), 'vehicle' => $vehicle?->name,
                    'pickup' => $d['pickup'], 'dropoff' => $d['dropoff'] ?? null,
                    'pickup_at' => "{$d['pickup_date']} {$d['pickup_time']}",
                    'return_at' => ! empty($d['return_date']) ? trim($d['return_date'] . ' ' . ($d['return_time'] ?? '')) : null,
                    'hours' => $d['hours'] ?? null, 'luggage' => $d['luggage'] ?? null, 'flight' => $d['flight'] ?? null,
                    'quote' => ! empty($d['quote']) || $total <= 0 ? 'Quote requested' : null,
                ]),
            ]);
            if ($c['coupon'] && $c['discount'] > 0) $c['coupon']->increment('used_count');
            return response()->json(['ok' => true, 'ref' => $e->ref, 'total' => (float) $e->estimated_total]);
        }

        if ($kind === 'custom') {
            $e = Enquiry::create($base + [
                'tour_title' => 'Customised tour', 'date' => $d['date'] ?? null, 'adults' => $d['adult'] ?? 1, 'children' => $d['child'] ?? 0,
                'hotel' => $d['hotel'] ?? null,
                'details' => array_filter(['days' => $d['days'] ?? null, 'interests' => $d['interests'] ?? null, 'budget' => $d['budget'] ?? null,
                    'destinations' => $d['destinations'] ?? null, 'country' => $d['country'] ?? null]),
            ]);
            return response()->json(['ok' => true, 'ref' => $e->ref]);
        }

        $e = Enquiry::create($base + ['tour_title' => $d['subject'] ?? 'Website contact form', 'details' => array_filter(['subject' => $d['subject'] ?? null])]);
        return response()->json(['ok' => true, 'ref' => $e->ref]);
    }

    /** Live coupon check for the booking panel. */
    public function checkCoupon(Request $request): JsonResponse
    {
        $code = (string) $request->input('code');
        $total = (float) $request->input('total', 0);
        $productId = $request->filled('slug') ? Product::where('slug', $request->input('slug'))->value('id') : null;
        $c = $this->pricing->coupon($code, $total, $productId);
        if (! $c['coupon']) return $this->fail($c['error'] ?? 'This coupon code is not valid');
        return response()->json(['ok' => true, 'code' => $c['coupon']->code, 'discount' => $c['discount'], 'note' => $c['error'],
            'description' => $c['coupon']->description]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), ['email' => 'required|email|max:150']);
        if ($v->fails()) return $this->fail('Please enter a valid email');
        Subscriber::firstOrCreate(['email' => strtolower($v->validated()['email'])], ['source' => $request->input('source', 'Website')]);
        return response()->json(['ok' => true]);
    }
}
