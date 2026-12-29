/** Business details from the admin "Site settings" (snapshot in sample.json, live on every request). */
import sample from './sample.json';

type Links = Record<string, string | null | undefined>;
export const site = {
  name: 'Desert Voyagers Tourism',
  tagline: 'Abu Dhabi sightseeing tours, desert experiences & private transportation',
  currency: 'AED',
  ...structuredClone(sample.catalog.site) as {
    legalName: string; phone: string; phoneHref: string; phone2?: string | null; phone2Href?: string | null;
    whatsappNumber: string; whatsapp: string; email: string; hours: string; address: string; poBox?: string | null;
    tradeLicence?: string | null; paymentMethods?: string | null; social: Links; reviewLinks: Links;
    award: { name?: string | null; year?: number | null; href?: string | null; badge?: string | null; note?: string | null };
    bookingNote: string; bookingPoints: string[];
    rating: { average: number; total: number }; sections: Record<string, boolean>; ga4?: string | null; gtm?: string | null; gscVerification?: string | null;
  },
};

/** WhatsApp link with a prefilled message. */
export const waLink = (text: string) => `https://wa.me/${site.whatsappNumber}?text=${encodeURIComponent(text)}`;
