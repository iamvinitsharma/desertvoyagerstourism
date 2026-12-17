/**
 * SAMPLE reviews & reels — placeholders until real ones are added in the admin.
 * Do NOT launch with these: replace with genuine guest reviews/videos (with permission).
 * Reels accept either an uploaded MP4 (`video`) or a YouTube/Shorts id (`youtube`).
 */

export interface Reel {
  title: string;
  guest: string;
  tour: string;
  tourHref: string;
  poster: string | null;
  duration: string;
  video?: string | null;   // uploaded MP4 (admin)
  youtube?: string | null; // YouTube / Shorts video id
}

export interface Review {
  name: string;
  country: string;
  flag: string;
  date: string;
  tour: string;
  tourHref: string;
  rating: number;
  title: string;
  text: string;
}

const img = (f: string) => `/images/tours/${f}`;
// Desert Voyagers' own YouTube video, used for every sample reel until real reels are uploaded.
const OWN_VIDEO = 'pgq0S8YABu0';

export const reels: Reel[] = [
  { title: 'Dune bashing at sunset', guest: 'Family from UK', tour: 'Evening Desert Safari', tourHref: '/tours/evening-desert-safari', poster: img('image-for-half-day-desert-safari.png'), duration: '0:32', youtube: OWN_VIDEO },
  { title: 'Our first camel ride', guest: 'Couple from India', tour: 'Morning Desert Safari', tourHref: '/tours/morning-desert-safari', poster: img('image-for-morning-desert-safari.png'), duration: '0:24', youtube: OWN_VIDEO },
  { title: 'Inside the Grand Mosque', guest: 'Friends from Germany', tour: 'Abu Dhabi City Tour', tourHref: '/tours/full-day-abu-dhabi-city-tour', poster: img('pexels-tommy-milanese-7891838-scaled.webp'), duration: '0:41', youtube: OWN_VIDEO },
  { title: 'Dubai Fountain at night', guest: 'Family from Saudi Arabia', tour: 'Modern Dubai Tour', tourHref: '/tours/modern-dubai-tour', poster: img('dubai-mall-fountain-show-jpg.webp'), duration: '0:28', youtube: OWN_VIDEO },
  { title: 'Night at the Bedouin camp', guest: 'Couple from France', tour: 'Overnight Desert Safari', tourHref: '/tours/overnight-desert-safari', poster: img('image-for-overnight-desert-safari1-jpg.webp'), duration: '0:30', youtube: OWN_VIDEO },
];

export const reviewSummary = { average: 0, total: 0, breakdown: [0, 0, 0, 0, 0] }; // set from genuine reviews in the admin

// No sample reviews: only genuine reviews published in the admin are shown.
export const reviews: Review[] = [];
