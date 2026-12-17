/**
 * Availability for the calendar (browser) and booking checks.
 * Every date / time is available unless the admin has a rule for it (sold out / few left / closed).
 * Without a live connection (static preview) nothing is marked sold out: no invented figures.
 */
export type DayStatus = 'available' | 'limited' | 'soldout' | 'past';
export type SlotStatus = 'available' | 'limited' | 'soldout';

export const isoDate = (d: Date) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
export const MAX_DAYS_AHEAD = 180;

/** Live rules from the admin. */
export interface LiveAvailability { mode: 'live'; minNoticeDays: number; days: Record<string, string>; slots: Record<string, string> }

export function makeChecker(_slug: string, live: LiveAvailability | null) {
  return {
    day(iso: string, minIso: string): DayStatus {
      if (iso < minIso) return 'past';
      return (live?.days[iso] as DayStatus) ?? 'available';
    },
    slot(iso: string, slot: string): SlotStatus {
      if (live?.days[iso] === 'soldout') return 'soldout';
      return (live?.slots[`${iso}|${slot}`] as SlotStatus) ?? 'available';
    },
  };
}
