<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Subscriber;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Booking requests from the website (tours and tickets). No online payment:
 * the team confirms availability and payment with the guest on WhatsApp.
 * Prices are always recomputed here — never trusted from the browser.
 */
class BookingController extends Controller
{
    public function __construct(private AvailabilityService $availability) {}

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

    public function storeEnquiry(Request $request): JsonResponse
    {
        if ($request->filled('website')) return response()->json(['ok' => true, 'ref' => 'DV-OK']); // honeypot

        $v = Validator::make($request->all(), [
            'slug' => 'required|string', 'date' => 'required|date_format:Y-m-d', 'time' => 'nullable|string|max:10',
            'adult' => 'required|integer|min:1|max:30', 'child' => 'nullable|integer|min:0|max:30', 'infant' => 'nullable|integer|min:0|max:30',
            'addons' => 'nullable|array', 'addons.*' => 'string',
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150',
            'phone' => ['required', 'string', 'max:40', 'regex:/^[+\d][\d\s()-]{6,}$/'],
            'hotel' => 'nullable|string|max:200', 'notes' => 'nullable|string|max:1000',
        ], ['phone.regex' => 'Please enter a valid phone number.']);
        if ($v->fails()) return $this->fail($v->errors()->first());
        $d = $v->validated();

        $product = Product::active()->where('slug', $d['slug'])->first();
        if (! $product) return $this->fail('Experience not found', 404);
        $isTicket = $product->type === 'ticket';

        $status = $this->availability->dayStatus($product, $d['date']);
        if ($status === 'past') return $this->fail('Please choose a valid future date');
        if ($status === 'soldout') return $this->fail('Sorry, that date is fully booked. Please choose another date', 409);

        $slots = $isTicket ? ($product->time_slots ?? []) : [];
        $time = $d['time'] ?? null;
        if ($slots) {
            if (! in_array($time, $slots, true)) return $this->fail('Please choose a visit time');
            if ($this->availability->slotStatus($product, $d['date'], $time) === 'soldout') {
                return $this->fail('That time slot is sold out. Please pick another time', 409);
            }
        }

        $adult = (int) $d['adult']; $child = (int) ($d['child'] ?? 0); $infant = (int) ($d['infant'] ?? 0);
        $childPrice = $product->child_price ?? round($product->price * ($isTicket ? 0.8 : 0.75));
        $addons = $isTicket ? collect() : collect($product->addons ?? [])->whereIn('key', $d['addons'] ?? []);
        $total = $adult * $product->price + $child * $childPrice + $infant * $product->infant_price
            + $addons->sum(fn ($a) => ($a['per'] ?? 'person') === 'person' ? $a['price'] * ($adult + $child) : $a['price']);

        $enquiry = Enquiry::create([
            'ref' => $this->ref(), 'product_id' => $product->id, 'tour_title' => $product->title,
            'date' => $d['date'], 'time_slot' => $slots ? $time : null,
            'adults' => $adult, 'children' => $child, 'infants' => $infant,
            'addons' => $addons->pluck('label')->values()->all(), 'estimated_total' => $total,
            'customer_name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'],
            'hotel' => $d['hotel'] ?? null, 'notes' => $d['notes'] ?? null, 'status' => 'new',
        ]);
        // TODO: email the team (SiteSetting::notification_email) + customer confirmation.

        return response()->json(['ok' => true, 'ref' => $enquiry->ref, 'tour' => $product->title, 'total' => (float) $total]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), ['email' => 'required|email|max:150']);
        if ($v->fails()) return $this->fail('Please enter a valid email');
        Subscriber::firstOrCreate(['email' => strtolower($v->validated()['email'])], ['source' => $request->input('source', 'Website')]);
        return response()->json(['ok' => true]);
    }
}
