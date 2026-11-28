import { format, isValid, parse, startOfToday } from 'date-fns';
import { CalendarDays, Check, X } from 'lucide-react';
import type { ChangeEvent, ReactNode } from 'react';
import { useState } from 'react';
import type { DropdownProps } from 'react-day-picker';
import { id as indonesianLocale } from 'react-day-picker/locale';
import { FieldShell } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

const VALUE_FORMAT = "yyyy-MM-dd'T'HH:mm";
const YEARS_BEFORE = 5;
const YEARS_AFTER = 10;
const HOURS = Array.from({ length: 24 }, (_, hour) =>
    String(hour).padStart(2, '0'),
);
const MINUTES = Array.from({ length: 12 }, (_, step) =>
    String(step * 5).padStart(2, '0'),
);

type DateTimeFieldProps = {
    name: string;
    label: string;
    value?: string | null;
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    placeholder?: string;
    /** The time used when a day is picked for the first time, as HH:mm. */
    defaultTime?: string;
    disablePast?: boolean;
};

function parseValue(value: string): Date | undefined {
    if (value === '') {
        return undefined;
    }

    const parsed = parse(value, VALUE_FORMAT, new Date());

    return isValid(parsed) ? parsed : undefined;
}

/**
 * Renders the Calendar's month and year dropdowns with the shadcn Select.
 */
export function CalendarDropdown({
    options = [],
    value,
    onChange,
    'aria-label': ariaLabel,
}: DropdownProps) {
    return (
        <Select
            value={String(value)}
            onValueChange={(nextValue) =>
                onChange?.({
                    target: { value: nextValue },
                } as unknown as ChangeEvent<HTMLSelectElement>)
            }
        >
            <SelectTrigger
                aria-label={ariaLabel}
                className="h-8 w-fit gap-1 border-0 bg-background px-2 text-sm font-medium shadow-none"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent className="max-h-64">
                <SelectGroup>
                    {options.map((option) => (
                        <SelectItem
                            key={option.value}
                            value={String(option.value)}
                            disabled={option.disabled}
                        >
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}

function TimeSelect({
    label,
    value,
    options,
    disabled,
    onChange,
}: {
    label: string;
    value: string;
    options: string[];
    disabled: boolean;
    onChange: (value: string) => void;
}) {
    return (
        <Select value={value} onValueChange={onChange} disabled={disabled}>
            <SelectTrigger
                aria-label={label}
                className="h-9 w-20 border-0 bg-background tabular-nums shadow-none"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent className="max-h-56 min-w-20">
                <SelectGroup>
                    {options.map((option) => (
                        <SelectItem
                            key={option}
                            value={option}
                            className="tabular-nums"
                        >
                            {option}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}

/**
 * A shadcn date and time picker that submits the Y-m-dTH:i value the server already expects.
 */
export function DateTimeField({
    name,
    label,
    value,
    error,
    hint,
    required = false,
    placeholder = 'Pilih tanggal dan jam',
    defaultTime = '00:00',
    disablePast = false,
}: DateTimeFieldProps) {
    const [currentValue, setCurrentValue] = useState(value ?? '');
    const [isOpen, setIsOpen] = useState(false);
    const selectedDate = parseValue(currentValue);
    const hour = selectedDate
        ? format(selectedDate, 'HH')
        : defaultTime.slice(0, 2);
    const minute = selectedDate
        ? format(selectedDate, 'mm')
        : defaultTime.slice(3, 5);
    const minuteOptions = [...new Set([...MINUTES, minute])].sort();
    const currentYear = new Date().getFullYear();
    const firstYear = Math.min(
        selectedDate?.getFullYear() ?? currentYear,
        currentYear - YEARS_BEFORE,
    );
    const lastYear = Math.max(
        selectedDate?.getFullYear() ?? currentYear,
        currentYear + YEARS_AFTER,
    );

    function updateTime(nextHour: string, nextMinute: string): void {
        if (selectedDate) {
            setCurrentValue(
                `${format(selectedDate, 'yyyy-MM-dd')}T${nextHour}:${nextMinute}`,
            );
        }
    }

    return (
        <FieldShell
            name={name}
            label={label}
            error={error}
            hint={hint}
            required={required}
        >
            <input type="hidden" name={name} value={currentValue} />
            <Popover open={isOpen} onOpenChange={setIsOpen}>
                <PopoverTrigger asChild>
                    <Button
                        id={name}
                        type="button"
                        variant="ghost"
                        aria-invalid={Boolean(error)}
                        className={cn(
                            'h-11 w-full justify-start rounded-full bg-background px-3 font-normal shadow-none hover:bg-background',
                            !selectedDate && 'text-muted-foreground',
                        )}
                    >
                        <CalendarDays />
                        <span className="truncate">
                            {selectedDate
                                ? format(selectedDate, 'd MMMM yyyy, HH:mm', {
                                      locale: indonesianLocale,
                                  })
                                : placeholder}
                        </span>
                    </Button>
                </PopoverTrigger>
                <PopoverContent
                    align="start"
                    className="w-auto rounded-xl border-0 p-0"
                >
                    <Calendar
                        mode="single"
                        required
                        selected={selectedDate}
                        onSelect={(day) =>
                            setCurrentValue(
                                `${format(day, 'yyyy-MM-dd')}T${hour}:${minute}`,
                            )
                        }
                        defaultMonth={selectedDate ?? new Date()}
                        locale={indonesianLocale}
                        captionLayout="dropdown"
                        formatters={{
                            formatMonthDropdown: (month) =>
                                format(month, 'LLLL', {
                                    locale: indonesianLocale,
                                }),
                        }}
                        startMonth={new Date(firstYear, 0)}
                        endMonth={new Date(lastYear, 11)}
                        disabled={
                            disablePast ? { before: startOfToday() } : undefined
                        }
                        components={{ Dropdown: CalendarDropdown }}
                    />
                    <div className="flex flex-col gap-3 px-3 pb-3">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-sm font-medium">Jam</span>
                            <div className="flex items-center gap-1.5">
                                <TimeSelect
                                    label="Pilih jam"
                                    value={hour}
                                    options={HOURS}
                                    disabled={!selectedDate}
                                    onChange={(nextHour) =>
                                        updateTime(nextHour, minute)
                                    }
                                />
                                <span className="text-sm text-muted-foreground">
                                    :
                                </span>
                                <TimeSelect
                                    label="Pilih menit"
                                    value={minute}
                                    options={minuteOptions}
                                    disabled={!selectedDate}
                                    onChange={(nextMinute) =>
                                        updateTime(hour, nextMinute)
                                    }
                                />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2">
                            {!required && selectedDate && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => {
                                        setCurrentValue('');
                                        setIsOpen(false);
                                    }}
                                >
                                    <X />
                                    Hapus
                                </Button>
                            )}
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => setIsOpen(false)}
                            >
                                <Check />
                                Selesai
                            </Button>
                        </div>
                    </div>
                </PopoverContent>
            </Popover>
        </FieldShell>
    );
}
