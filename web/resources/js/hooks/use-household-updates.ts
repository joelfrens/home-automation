import { router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useEffect } from 'react';

/**
 * Keeps the "Now" widget in step across screens and over time:
 * - when someone ticks an item anywhere, Reverb says so ("RoutineChecked" on the private
 *   "household" channel) and we reload just the routines prop;
 * - at the moment the current routine ends (or the next one starts) we reload, so the widget
 *   moves on by itself;
 * - every minute as a fallback (e.g. if the WebSocket is down).
 */
export function useHouseholdUpdates(switchAt: string | null) {
    useEcho('household', 'RoutineChecked', () => {
        router.reload({ only: ['routines'] });
    });

    useEffect(() => {
        if (!switchAt) {
            return;
        }

        // +1 s so the server is surely past the boundary
        const wait = Date.parse(switchAt) - Date.now() + 1000;

        if (wait <= 0 || wait > 24 * 60 * 60 * 1000) {
            return;
        }

        const timer = window.setTimeout(
            () => router.reload({ only: ['routines'] }),
            wait,
        );

        return () => window.clearTimeout(timer);
    }, [switchAt]);

    useEffect(() => {
        const timer = window.setInterval(
            () => router.reload({ only: ['routines'] }),
            60_000,
        );

        return () => window.clearInterval(timer);
    }, []);
}
