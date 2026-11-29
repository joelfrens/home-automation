/** Daily routines (packages/reminders RoutineBoard), shown in the dashboard's "Now" widget. */
export type RoutineItemView = {
    key: string; // "item:12" or "event:5"
    label: string;
    detail: string | null; // "3 °C", "rain 60%", the event's title, "check the weather"
    checked: boolean;
    weatherUnknown: boolean;
};

export type RoutineColumn = {
    child: { id: number; name: string; colour: string } | null; // null = everyone
    items: RoutineItemView[];
    done: number;
    total: number;
};

export type RoutineView = {
    id: number;
    name: string;
    date: string; // Y-m-d, household date
    startsAt: string; // "07:45"
    endsAt: string;
    endsAtIso: string; // when the widget moves on
    weather: {
        minTemperature: number;
        maxTemperature: number;
        rainChance: number;
    } | null;
    columns: RoutineColumn[];
    tomorrow: { date: string; routine: RoutineView } | null; // evening prep: the next morning's list
};

export type NextRoutine = {
    id: number;
    name: string;
    date: string;
    startsAt: string;
    startsAtIso: string;
    isToday: boolean;
};

export type RoutineBoard = {
    current: RoutineView | null;
    next: NextRoutine | null;
};

/** For the manage page. */
export type RoutineCondition = {
    days?: number[];
    below?: number;
    above?: number;
    rain?: number;
} | null;

export type RoutineItemInput = {
    id?: number | null;
    label: string;
    child_id: number | null;
    condition: RoutineCondition;
};

export type RoutineInput = {
    id?: number;
    name: string;
    child_id: number | null;
    starts_at: string;
    ends_at: string;
    days: number[];
    school_day: boolean;
    prepares_next_morning: boolean;
    active: boolean;
    items: RoutineItemInput[];
};

export type DayOffView = {
    id: number;
    date: string;
    reason: string | null;
    child: string | null; // null = everyone
};
