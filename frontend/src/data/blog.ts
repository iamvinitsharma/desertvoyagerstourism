/** Travel guides & blog posts (managed in the admin; snapshot in sample.json). */
import sample from './sample.json';

export interface Post {
  slug: string;
  title: string;
  excerpt: string;
  image: string | null;
  category: string;
  date: string;      // ISO
  readTime: string;
  related: string[]; // tour/ticket hrefs
  body?: { h?: string; p: string[] }[]; // sample posts
  html?: string;                        // posts from the admin (rich text)
  seo?: { title?: string | null; description?: string | null };
}

export const posts: Post[] = structuredClone(sample.content.posts) as Post[];

export const formatDate = (iso: string) => new Date(iso + 'T00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
