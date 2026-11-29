import { Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    Circle,
    CloudRain,
    Settings2,
    Thermometer,
} from 'lucide-react';
import { useState } from 'react';
import RoutineCheckController from '@/actions/App/Http/Controllers/Routines/RoutineCheckController';
import { colourClass } from '@/components/school/child-colours';
import { friendlyDate } from '@/components/school/format';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useHouseholdUpdates } from '@/hooks/use-household-updates';
import { useNow } from '@/hooks/use-now';
import { cn } from '@/lib/utils';
import { index as routinesIndex } from '@/routes/routines';
import type { RoutineBoard, RoutineColumn, RoutineView } from '@/types';

/** "12 min left", "1 h 5 min left" */
function timeLeft(iso: string, now: number | null): string | null {
    if (now === null) {
        return null;
    }

    const minutes = Math.max(0, Math.ceil((Date.parse(iso) - now) / 60_000));

    if (minutes < 60) {
        return `${minutes} min left`;
    }

    return `${Math.floor(minutes / 60)} h ${minutes % 60} min left`;
}

function WeatherLine({ weather }: { weather: RoutineView['weather'] }) {
    if (!weather) {
        return null;
    }

    return (
        <span className="flex items-center gap-3 text-sm text-muted-foreground">
            <span className="flex items-center gap-1">
                <Thermometer className="size-4" aria-hidden />
                {Math.round(weather.minTemperature)}
                {Math.round(weather.maxTemperature) !==
                    Math.round(weather.minTemperature) &&
                    `–${Math.round(weather.maxTemperature)}`}{' '}
                °C
            </span>
            <span className="flex items-center gap-1">
                <CloudRain className="size-4" aria-hidden />
                {weather.rainChance}%
            </span>
        </span>
    );
}

/** One child's checklist. Each row is one big button (easy to tap on the Pi screen). */
function Checklist({
    column,
    date,
    readOnly = false,
}: {
    column: RoutineColumn;
    date: string;
    readOnly?: boolean;
}) {
    const [busy, setBusy] = useState<string | null>(null);
    const allDone = column.total > 0 && column.done === column.total;

    const toggle = (key: string) => {
        setBusy(key);
        router.post(
            RoutineCheckController.url(),
            { key, child_id: column.child?.id ?? null, date },
            {
                preserveScroll: true,
                only: ['routines'],
                onFinish: () => setBusy(null),
            },
        );
    };

    return (
        <div className="space-y-2">
            <div className="flex items-center gap-2">
                {column.child && (
                    <span
                        className={cn(
                            'size-3 rounded-full',
                            colourClass(column.child.colour),
                        )}
                        aria-hidden
                    />
                )}
                <span className="font-medium">
                    {column.child?.name ?? 'Everyone'}
                </span>
                {!readOnly && column.total > 0 && (
                    <span
                        className={cn(
                            'ml-auto text-sm tabular-nums',
                            allDone
                                ? 'font-medium text-emerald-600 dark:text-emerald-400'
                                : 'text-muted-foreground',
                        )}
                    >
                        {allDone
                            ? 'All done'
                            : `${column.done}/${column.total}`}
                    </span>
                )}
            </div>

            {column.items.length === 0 ? (
                <p className="text-sm text-muted-foreground">Nothing to do.</p>
            ) : (
                <ul className="space-y-1.5">
                    {column.items.map((item) => (
                        <li key={item.key}>
                            {readOnly ? (
                                <p className="flex items-center gap-2 text-sm">
                                    <Circle
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    {item.label}
                                    {item.detail && (
                                        <span className="text-muted-foreground">
                                            · {item.detail}
                                        </span>
                                    )}
                                </p>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => toggle(item.key)}
                                    disabled={busy === item.key}
                                    aria-pressed={item.checked}
                                    className={cn(
                                        'flex min-h-12 w-full items-center gap-3 rounded-lg border px-3 py-2 text-left transition-colors',
                                        item.checked
                                            ? 'border-emerald-500/40 bg-emerald-500/10'
                                            : 'hover:bg-muted/50',
                                    )}
                                >
                                    {item.checked ? (
                                        <CheckCircle2
                                            className="size-6 shrink-0 text-emerald-600 dark:text-emerald-400"
                                            aria-hidden
                                        />
                                    ) : (
                                        <Circle
                                            className="size-6 shrink-0 text-muted-foreground"
                                            aria-hidden
                                        />
                                    )}
                                    <span
                                        className={cn(
                                            'flex-1',
                                            item.checked &&
                                                'text-muted-foreground line-through',
                                        )}
                                    >
                                        {item.label}
                                    </span>
                                    {item.detail && (
                                        <span
                                            className={cn(
                                                'text-sm',
                                                item.weatherUnknown
                                                    ? 'text-amber-600 dark:text-amber-400'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {item.detail}
                                        </span>
                                    )}
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function Columns({
    routine,
    readOnly = false,
}: {
    routine: RoutineView;
    readOnly?: boolean;
}) {
    return (
        <div
            className={cn(
                'grid gap-6',
                routine.columns.length > 1 && 'md:grid-cols-2',
                routine.columns.length > 2 && 'xl:grid-cols-3',
            )}
        >
            {routine.columns.map((column) => (
                <Checklist
                    key={column.child?.id ?? 'everyone'}
                    column={column}
                    date={routine.date}
                    readOnly={readOnly}
                />
            ))}
        </div>
    );
}

/**
 * Dashboard widget: the routine we're in right now (e.g. "Leave for school", with a checklist
 * per child), moving on by itself when its time is up, and what comes next.
 */
export function NowWidget({ board }: { board: RoutineBoard }) {
    const now = useNow(30_000);
    const { current, next } = board;

    useHouseholdUpdates(current?.endsAtIso ?? next?.startsAtIso ?? null);

    const nextLine = next && (
        <p className="text-sm text-muted-foreground">
            Next:{' '}
            <span className="font-medium text-foreground">{next.name}</span>{' '}
            {next.isToday ? 'at' : `${friendlyDate(next.date)} at`}{' '}
            {next.startsAt}
        </p>
    );

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-2 space-y-0">
                <div className="space-y-1">
                    <CardTitle className="text-xl">
                        {current ? current.name : 'Now'}
                    </CardTitle>
                    {current && (
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                            <span className="text-sm text-muted-foreground">
                                Until {current.endsAt}
                                {timeLeft(current.endsAtIso, now) &&
                                    ` · ${timeLeft(current.endsAtIso, now)}`}
                            </span>
                            <WeatherLine weather={current.weather} />
                        </div>
                    )}
                </div>
                <Link
                    href={routinesIndex()}
                    className="flex min-h-11 items-center gap-1.5 text-sm text-muted-foreground hover:underline"
                >
                    <Settings2 className="size-4" aria-hidden /> Routines
                </Link>
            </CardHeader>

            <CardContent className="space-y-6">
                {current ? (
                    <>
                        <Columns routine={current} />

                        {current.tomorrow && (
                            <div className="space-y-3 rounded-lg bg-muted/40 p-4">
                                <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                                    <p className="font-medium">
                                        For{' '}
                                        {friendlyDate(
                                            current.tomorrow.date,
                                        ).toLowerCase()}
                                        : {current.tomorrow.routine.name} at{' '}
                                        {current.tomorrow.routine.startsAt}
                                    </p>
                                    <WeatherLine
                                        weather={
                                            current.tomorrow.routine.weather
                                        }
                                    />
                                </div>
                                <Columns
                                    routine={current.tomorrow.routine}
                                    readOnly
                                />
                            </div>
                        )}

                        {nextLine}
                    </>
                ) : next ? (
                    nextLine
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No daily routines yet.{' '}
                        <Link href={routinesIndex()} className="underline">
                            Set them up
                        </Link>{' '}
                        to get a checklist here each morning.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
