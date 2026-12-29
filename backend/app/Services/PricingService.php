<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;

/**
 * Server-side price calculation for every pricing method. The website shows the same
 * estimate, but this is the figure saved with the booking request.
 * A total of 0 means "price to be quoted" (price on request / no price set yet).
 */
class PricingService
{
    /** Seasonal multiplier/override for a base amount on a date. */
    private function seasonal(Product $p, ?string $date, float $amount, bool $isBase): float
    {
        if (! $date || $amount <= 0) return $amount;
        $rule = $p->priceRules->first(fn ($r) => $r->is_active && $r->starts_on->toDateString() <= $date && $r->ends_on->toDateString() >= $date);
        if (! $rule) return $amount;
        if ($rule->adjustment === 'percent') return round($amount * (1 + $rule->value / 100), 2);
        return $isBase ? (float) $rule->value : $amount; // a fixed seasonal price replaces the adult / starting price
    }

    /**
     * Prices in the admin are before VAT; the returned total includes VAT (vat = the VAT part).
     * @return array{total: float, vat: float, label: ?string, error: ?string}
     * $o: adult, child, infant, option (group tier / package / ticket option key), addons[], date
     */
    public function quote(Product $p, array $o): array
    {
        $adult = (int) ($o['adult'] ?? 1); $child = (int) ($o['child'] ?? 0); $infant = (int) ($o['infant'] ?? 0);
        $pax = $adult + $child;
        $date = $o['date'] ?? null;
        $option = isset($o['option']) ? (string) $o['option'] : null;
        $label = null;
        $total = 0.0;

        if ($pax < max(1, (int) $p->min_pax)) return ['total' => 0, 'label' => null, 'error' => "Minimum {$p->min_pax} guests for this experience"];
        if ($p->max_pax && $pax > $p->max_pax) return ['total' => 0, 'label' => null, 'error' => "Maximum {$p->max_pax} guests. For larger groups please contact us"];

        switch ($p->pricing_method) {
            case 'per_group':
                $tiers = collect($p->group_prices ?? [])->values();
                if ($tiers->isEmpty()) break;
                $tier = $option !== null ? $tiers->get((int) $option) : null;
                if (! $tier) return ['total' => 0, 'label' => null, 'error' => 'Please choose a vehicle / group size'];
                // Children and infants count towards the vehicle capacity (no extra passenger charge)
                if (! empty($tier['max_pax']) && $pax + $infant > (int) $tier['max_pax']) return ['total' => 0, 'label' => null, 'error' => \App\Models\Product::groupLabel($tier, (int) $option) . " fits up to {$tier['max_pax']} guests. Please choose a larger vehicle"];
                $label = \App\Models\Product::groupLabel($tier, (int) $option);
                $total = $this->seasonal($p, $date, (float) ($tier['price'] ?? 0), false);
                break;

            case 'duration':
                $pkg = collect($p->package_options ?? [])->where('enabled', true)->firstWhere('key', $option);
                if (! $pkg) return ['total' => 0, 'label' => null, 'error' => 'Please choose a tour duration'];
                $label = $pkg['label'];
                $total = $this->seasonal($p, $date, (float) ($pkg['price'] ?? 0), false);
                break;

            case 'per_ticket':
            case 'on_request':
                if ($p->type === 'ticket') {
                    $opts = collect($p->ticket_options ?? [])->where('enabled', true);
                    $opt = $opts->firstWhere('key', $option) ?? ($opts->isEmpty() ? null : false);
                    if ($opt === false) return ['total' => 0, 'label' => null, 'error' => 'Please choose a ticket option'];
                    $label = $opt['label'] ?? null;
                    if ($p->pricing_method === 'on_request') break;
                    $a = (float) ($opt['adult'] ?? 0) ?: (float) $p->price;
                    $c = (float) ($opt['child'] ?? 0) ?: (float) ($p->child_price ?? 0);
                    $i = (float) ($opt['infant'] ?? 0) ?: (float) $p->infant_price;
                    if ($a <= 0) break;
                    $total = $adult * $this->seasonal($p, $date, $a, true) + $child * $c + $infant * $i;
                }
                break;

            default: // per_person
                if ((float) $p->price <= 0) break;
                $childPrice = $p->child_price !== null ? (float) $p->child_price : round($p->price * 0.75);
                $total = $adult * $this->seasonal($p, $date, (float) $p->price, true) + $child * $childPrice + $infant * (float) $p->infant_price;
        }

        // Extras only add to a known price; with "price on request" they are listed for the team
        if ($total > 0) {
            $addons = collect($p->addons ?? [])->whereIn('key', $o['addons'] ?? []);
            $total += $addons->sum(fn ($a) => ($a['per'] ?? 'person') === 'person' ? $a['price'] * $pax : $a['price']);
        }

        $vat = $total > 0 ? round($total * ($p->vatFactor() - 1), 2) : 0.0;
        return ['total' => round($total + $vat, 2), 'vat' => $vat, 'label' => $label, 'error' => null];
    }

    /** @return array{discount: float, error: ?string, coupon: ?Coupon} */
    public function coupon(?string $code, float $total, ?int $productId): array
    {
        if (! $code) return ['discount' => 0, 'error' => null, 'coupon' => null];
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();
        if (! $coupon) return ['discount' => 0, 'error' => 'This coupon code is not valid', 'coupon' => null];
        if ($total <= 0) return ['discount' => 0, 'error' => 'Coupons apply once a price is confirmed. We will apply it when we send your quote.', 'coupon' => $coupon];
        $d = $coupon->discountFor($total, $productId);
        return is_string($d) ? ['discount' => 0, 'error' => $d, 'coupon' => null] : ['discount' => $d, 'error' => null, 'coupon' => $coupon];
    }
}
