import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import RoutineController from '@/actions/App/Http/Controllers/Routines/RoutineController';
import InputError from '@/components/input-error';
import { friendlyDate } from '@/components/school/format';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { index } from '@/routes/routines';
import type {
    Child,
    DayOffView,
    RoutineCondition,
    RoutineInput,
    RoutineItemInput,
} from '@/types';

type Props = {
    routines: RoutineInput[];
    children: Child[];
    daysOff: DayOffView[];
};

const selectClass =
    'border-input h-9 rounded-md border bg-transparent px-2 text-base shadow-xs md:text-sm dark:bg-input/30';

const WEEKDAYS = [
    { iso: 1, short: 'Mon' },
    { iso: 2, short: 'Tue' },
    { iso: 3, short: 'Wed' },
    { iso: 4, short: 'Thu' },
    { iso: 5, short: 'Fri' },
    { iso: 6, short: 'Sat' },
    { iso: 7, short: 'Sun' },
];

/** Weekday toggle chips (big enough to tap). */
function DayChips({
    value,
    onChange,
}: {
    value: number[];
    onChange: (days: number[]) => void;
}) {
    return (
        <div className="flex flex-wrap gap-1.5">
            {WEEKDAYS.map((day) => {
                const on = value.includes(day.iso);

                return (
                    <button
                        key={day.iso}
                        type="button"
                        aria-pressed={on}
                        onClick={() =>
                            onChange(
                                on
                                    ? value.filter((d) => d !== day.iso)
                                    : [...value, day.iso].sort((a, b) => a - b),
                            )
                        }
                        className={cn(
                            'min-h-9 min-w-11 rounded-md border px-2 text-sm',
                            on
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:bg-muted/50',
                        )}
                    >
                        {day.short}
                    </button>
                );
            })}
        </div>
    );
}

type ConditionType = 'always' | 'days' | 'below' | 'above' | 'rain';

const conditionType = (c: RoutineCondition): ConditionType =>
    c?.days?.length
        ? 'days'
        : c?.below !== undefined
          ? 'below'
          : c?.above !== undefined
            ? 'above'
            : c?.rain !== undefined
              ? 'rain'
              : 'always';

const DEFAULTS: Record<ConditionType, RoutineCondition> = {
    always: null,
    days: { days: [1] },
    below: { below: 5 },
    above: { above: 22 },
    rain: { rain: 50 },
};

/** "When" for one item: always, on some weekdays, or depending on the weather. */
function ConditionField({
    value,
    onChange,
}: {
    value: RoutineCondition;
    onChange: (condition: RoutineCondition) => void;
}) {
    const type = conditionType(value);
    const number = (key: 'below' | 'above' | 'rain') =>
        value?.[key] ?? DEFAULTS[type]?.[key] ?? 0;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <select
                aria-label="When"
                className={selectClass}
                value={type}
                onChange={(e) =>
                    onChange(DEFAULTS[e.target.value as ConditionType])
                }
            >
                <option value="always">Always</option>
                <option value="days">Only on…</option>
                <option value="below">Colder than…</option>
                <option value="above">Warmer than…</option>
                <option value="rain">Rain likely</option>
            </select>

            {type === 'days' && (
                <DayChips
                    value={value?.days ?? []}
                    onChange={(days) => onChange({ days })}
                />
            )}

            {(type === 'below' || type === 'above') && (
                <span className="flex items-center gap-1.5 text-sm">
                    <Input
                        type="number"
                        inputMode="numeric"
                        aria-label="Degrees"
                        className="w-20"
                        value={number(type)}
                        onChange={(e) =>
                            onChange({ [type]: Number(e.target.value) })
                        }
                    />
                    °C
                </span>
            )}

            {type === 'rain' && (
                <span className="flex items-center gap-1.5 text-sm">
                    chance ≥
                    <Input
                        type="number"
                        inputMode="numeric"
                        aria-label="Rain chance"
                        className="w-20"
                        min={0}
                        max={100}
                        value={number('rain')}
                        onChange={(e) =>
                            onChange({ rain: Number(e.target.value) })
                        }
                    />
                    %
                </span>
            )}
        </div>
    );
}

const blankRoutine = (): RoutineInput => ({
    name: '',
    child_id: null,
    starts_at: '07:45',
    ends_at: '08:45',
    days: [1, 2, 3, 4, 5],
    school_day: true,
    prepares_next_morning: false,
    active: true,
    items: [{ label: '', child_id: null, condition: null }],
});

/** One routine: its window, days and checklist. Saves everything in one go. */
function RoutineEditor({
    routine,
    childrenList,
    onDone,
}: {
    routine: RoutineInput;
    childrenList: Child[];
    onDone?: () => void;
}) {
    const form = useForm<RoutineInput>(routine);
    const isNew = routine.id === undefined;

    const setItem = (i: number, item: RoutineItemInput) =>
        form.setData(
            'items',
            form.data.items.map((it, j) => (j === i ? item : it)),
        );

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onDone?.() };

        if (isNew) {
            form.post(RoutineController.store.url(), options);
        } else {
            form.put(RoutineController.update.url(routine.id!), options);
        }
    };

    const errors = form.errors as Partial<Record<string, string>>;
    const itemErrors = Object.entries(errors)
        .filter(([key]) => key.startsWith('items'))
        .map(([, message]) => message);

    return (
        <form onSubmit={save} className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-[1fr_auto_auto]">
                <div className="grid gap-2">
                    <Label htmlFor={`name-${routine.id ?? 'new'}`}>Name</Label>
                    <Input
                        id={`name-${routine.id ?? 'new'}`}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        placeholder="Leave for school"
                        required
                    />
                    <InputError message={errors.name} />
                </div>
                <div className="grid gap-2">
                    <Label>From</Label>
                    <Input
                        type="time"
                        value={form.data.starts_at}
                        onChange={(e) =>
                            form.setData('starts_at', e.target.value)
                        }
                        required
                    />
                </div>
                <div className="grid gap-2">
                    <Label>Until</Label>
                    <Input
                        type="time"
                        value={form.data.ends_at}
                        onChange={(e) =>
                            form.setData('ends_at', e.target.value)
                        }
                        required
                    />
                    <InputError message={errors.ends_at} />
                </div>
            </div>

            <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
                <DayChips
                    value={form.data.days}
                    onChange={(days) => form.setData('days', days)}
                />
                {childrenList.length > 0 && (
                    <select
                        aria-label="Who"
                        className={selectClass}
                        value={form.data.child_id ?? ''}
                        onChange={(e) =>
                            form.setData(
                                'child_id',
                                e.target.value ? Number(e.target.value) : null,
                            )
                        }
                    >
                        <option value="">Every child</option>
                        {childrenList.map((child) => (
                            <option key={child.id} value={child.id}>
                                Only {child.name}
                            </option>
                        ))}
                    </select>
                )}
            </div>
            <InputError message={errors.days} />

            <div className="flex flex-wrap gap-x-6 gap-y-3">
                {(
                    [
                        ['school_day', 'School days only (hidden on days off)'],
                        [
                            'prepares_next_morning',
                            "Show tomorrow's first list (evening prep)",
                        ],
                        ['active', 'Active'],
                    ] as const
                ).map(([key, label]) => (
                    <label
                        key={key}
                        className="flex min-h-9 items-center gap-2 text-sm"
                    >
                        <Checkbox
                            checked={form.data[key]}
                            onCheckedChange={(checked) =>
                                form.setData(key, checked === true)
                            }
                        />
                        {label}
                    </label>
                ))}
            </div>

            <fieldset className="space-y-2">
                <legend className="mb-2 text-sm font-medium">Checklist</legend>
                {form.data.items.map((item, i) => (
                    <div
                        key={item.id ?? `new-${i}`}
                        className="flex flex-wrap items-center gap-2 rounded-lg border p-2"
                    >
                        <Input
                            aria-label="Item"
                            className="min-w-40 flex-1"
                            value={item.label}
                            placeholder="Water bottle"
                            onChange={(e) =>
                                setItem(i, { ...item, label: e.target.value })
                            }
                            required
                        />
                        {form.data.child_id === null &&
                            childrenList.length > 1 && (
                                <select
                                    aria-label="For"
                                    className={selectClass}
                                    value={item.child_id ?? ''}
                                    onChange={(e) =>
                                        setItem(i, {
                                            ...item,
                                            child_id: e.target.value
                                                ? Number(e.target.value)
                                                : null,
                                        })
                                    }
                                >
                                    <option value="">Everyone</option>
                                    {childrenList.map((child) => (
                                        <option key={child.id} value={child.id}>
                                            {child.name}
                                        </option>
                                    ))}
                                </select>
                            )}
                        <ConditionField
                            value={item.condition}
                            onChange={(condition) =>
                                setItem(i, { ...item, condition })
                            }
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Remove item"
                            onClick={() =>
                                form.setData(
                                    'items',
                                    form.data.items.filter((_, j) => j !== i),
                                )
                            }
                        >
                            <X className="size-4" />
                        </Button>
                    </div>
                ))}
                {itemErrors.length > 0 && (
                    <InputError message={itemErrors[0]} />
                )}
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        form.setData('items', [
                            ...form.data.items,
                            { label: '', child_id: null, condition: null },
                        ])
                    }
                >
                    <Plus className="size-4" /> Add item
                </Button>
            </fieldset>

            <div className="flex flex-wrap gap-2">
                <Button disabled={form.processing}>
                    {isNew ? 'Add routine' : 'Save'}
                </Button>
                {form.recentlySuccessful && !isNew && (
                    <span className="self-center text-sm text-muted-foreground">
                        Saved
                    </span>
                )}
                {isNew && onDone && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Cancel
                    </Button>
                )}
                {!isNew && (
                    <Button
                        type="button"
                        variant="ghost"
                        className="ml-auto text-destructive"
                        onClick={() =>
                            router.delete(
                                RoutineController.destroy.url(routine.id!),
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Trash2 className="size-4" /> Delete
                    </Button>
                )}
            </div>
        </form>
    );
}

function DaysOff({
    daysOff,
    childrenList,
}: {
    daysOff: DayOffView[];
    childrenList: Child[];
}) {
    const form = useForm<{
        date: string;
        child_id: number | null;
        reason: string;
    }>({ date: '', child_id: null, reason: '' });

    return (
        <Card>
            <CardHeader>
                <CardTitle>Days off</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p className="text-sm text-muted-foreground">
                    INSET days, holidays, a sick day: school routines are hidden
                    on these dates.
                </p>
                {daysOff.length > 0 && (
                    <ul className="space-y-1">
                        {daysOff.map((day) => (
                            <li
                                key={day.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <span className="font-medium">
                                    {friendlyDate(day.date)}
                                </span>
                                <span className="text-muted-foreground">
                                    {day.child ?? 'Everyone'}
                                    {day.reason && ` · ${day.reason}`}
                                </span>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="ml-auto"
                                    aria-label="Remove day off"
                                    onClick={() =>
                                        router.delete(
                                            RoutineController.destroyDayOff.url(
                                                day.id,
                                            ),
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <X className="size-4" />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(RoutineController.storeDayOff.url(), {
                            preserveScroll: true,
                            onSuccess: () => form.reset(),
                        });
                    }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        type="date"
                        aria-label="Date"
                        className="w-44"
                        value={form.data.date}
                        onChange={(e) => form.setData('date', e.target.value)}
                        required
                    />
                    {childrenList.length > 0 && (
                        <select
                            aria-label="Who"
                            className={selectClass}
                            value={form.data.child_id ?? ''}
                            onChange={(e) =>
                                form.setData(
                                    'child_id',
                                    e.target.value
                                        ? Number(e.target.value)
                                        : null,
                                )
                            }
                        >
                            <option value="">Everyone</option>
                            {childrenList.map((child) => (
                                <option key={child.id} value={child.id}>
                                    {child.name}
                                </option>
                            ))}
                        </select>
                    )}
                    <Input
                        aria-label="Reason"
                        placeholder="INSET day"
                        className="w-44"
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                    <Button disabled={form.processing}>Add</Button>
                </form>
                <InputError message={form.errors.date} />
            </CardContent>
        </Card>
    );
}

export default function Routines({ routines, children, daysOff }: Props) {
    const [adding, setAdding] = useState(false);

    return (
        <>
            <Head title="Routines" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <div>
                    <h1 className="text-xl font-semibold">Daily routines</h1>
                    <p className="text-sm text-muted-foreground">
                        Checklists that appear on the dashboard during their
                        time, then move on by themselves.
                    </p>
                </div>

                {routines.length === 0 && !adding && (
                    <Card>
                        <CardContent className="flex flex-wrap items-center gap-3 pt-6">
                            <p className="flex-1 text-sm text-muted-foreground">
                                Start with a typical school day (morning,
                                pickup, after school, evening prep, bedtime) and
                                change it to fit.
                            </p>
                            <Button
                                onClick={() =>
                                    router.post(
                                        RoutineController.starters.url(),
                                    )
                                }
                            >
                                Add starter routines
                            </Button>
                        </CardContent>
                    </Card>
                )}

                {routines.map((routine) => (
                    <Card key={routine.id}>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {routine.name}{' '}
                                <span className="font-normal text-muted-foreground">
                                    {routine.starts_at}–{routine.ends_at}
                                    {!routine.active && ' · off'}
                                </span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <RoutineEditor
                                routine={routine}
                                childrenList={children}
                            />
                        </CardContent>
                    </Card>
                ))}

                {adding ? (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                New routine
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <RoutineEditor
                                routine={blankRoutine()}
                                childrenList={children}
                                onDone={() => setAdding(false)}
                            />
                        </CardContent>
                    </Card>
                ) : (
                    <Button
                        variant="outline"
                        className="w-fit"
                        onClick={() => setAdding(true)}
                    >
                        <Plus className="size-4" /> New routine
                    </Button>
                )}

                <DaysOff daysOff={daysOff} childrenList={children} />
            </div>
        </>
    );
}

Routines.layout = {
    breadcrumbs: [{ title: 'Routines', href: index() }],
};
