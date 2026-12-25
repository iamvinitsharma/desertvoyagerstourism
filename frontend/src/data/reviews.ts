/** Genuine guest reviews only (managed in the admin). No placeholder reviews or ratings. */
import sample from './sample.json';

export interface Reel { title: string; guest: string; tour: string; tourHref: string; poster: string | null; duration: string; video?: string | null; youtube?: string | null }
export interface Review {
  name: string; country: string; flag: string; date: string; tour: string; tourHref: string;
  rating: number; title: string; text: string; source?: string | null; sourceUrl?: string | null; photo?: string | null;
  profileUrl?: string | null; avatar?: string | null;
}

export const reviews: Review[] = structuredClone(sample.content.reviews) as Review[];
export const reels: Reel[] = structuredClone(sample.content.reels) as Reel[];
export const reviewSummary: { average: number; total: number; breakdown: number[] } = structuredClone(sample.content.reviewSummary);
