import { format, isValid, parse } from 'date-fns';
import { CalendarDays, ChevronDown, X } from 'lucide-react';
import { useState } from 'react';
import { id as indonesianLocale } from 'react-day-picker/locale';
import { CalendarDropdown } from '@/components/admin/date-time-field';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

const VALUE_FORMAT = 'yyyy-MM-dd';
const YEARS_BEFORE = 5;
const YEARS_AFTER = 10;

type DatePickerProps = {
    /** The selected day as Y-m-d, or null when nothing is picked. */
    value: string | null;
    onValueChange: (value: string | null) => void;
    placeholder?: string;
    id?: string;
    'aria-label'?: string;
    /** The earliest day that can be picked, as Y-m-d. */
    min?: string | null;
    /** The latest day that can be picked, as Y-m-d. */
    max?: string | null;
    className?: string;
};

function parseDay(value: string | null | undefined): Date | undefined {
    if (!value) {
        return undefined;
    }

    const parsed = parse(value, VALUE_FORMAT, new Date());

    return isValid(parsed) ? parsed : undefined;
}

/**
 * The shadcn date picker (Popover + Calendar) for picking a single day as Y-m-d.
 */
export function DatePicker({
    value,
    onValueChange,
    placeholder = 'Pilih tanggal',
    id,
    'aria-label': ariaLabel,
    min,
    max,
    className,
}: DatePickerProps) {
    const [isOpen, setIsOpen] = useState(false);
    const selectedDate = parseDay(value);
    const earliestDate = parseDay(min);
    const latestDate = parseDay(max);
    const currentYear = new Date().getFullYear();
    const disabledDays = [
        ...(earliestDate ? [{ before: earliestDate }] : []),
        ...(latestDate ? [{ after: latestDate }] : []),
    ];

    return (
        <Popover open={isOpen} onOpenChange={setIsOpen}>
            <div className={cn('relative', className)}>
                <PopoverTrigger asChild>
                    <Button
                        id={id}
                        type="button"
                        variant="ghost"
                        aria-label={ariaLabel}
                        data-empty={!selectedDate}
                        className="h-11 w-full justify-start rounded-full bg-background px-3 font-normal shadow-none hover:bg-background data-[empty=true]:text-muted-foreground"
                    >
                        <CalendarDays />
                        <span className="truncate">
                            {selectedDate
                                ? format(selectedDate, 'd MMM yyyy', {
                                      locale: indonesianLocale,
                                  })
                                : placeholder}
                        </span>
                        {!selectedDate && <ChevronDown className="ml-auto" />}
                    </Button>
                </PopoverTrigger>
                {selectedDate && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Hapus tanggal"
                        onClick={() => onValueChange(null)}
                        className="absolute top-1/2 right-1.5 size-8 -translate-y-1/2 rounded-full"
                    >
                        <X />
                    </Button>
                )}
            </div>
            <PopoverContent
                align="start"
                className="w-auto overflow-hidden rounded-xl border-0 p-0"
            >
                <Calendar
                    mode="single"
                    selected={selectedDate}
                    onSelect={(day) => {
                        onValueChange(day ? format(day, VALUE_FORMAT) : null);
                        setIsOpen(false);
                    }}
                    defaultMonth={selectedDate ?? latestDate ?? new Date()}
                    locale={indonesianLocale}
                    captionLayout="dropdown"
                    formatters={{
                        formatMonthDropdown: (month) =>
                            format(month, 'LLLL', { locale: indonesianLocale }),
                    }}
                    startMonth={
                        new Date(
                            Math.min(
                                selectedDate?.getFullYear() ?? currentYear,
                                currentYear - YEARS_BEFORE,
                            ),
                            0,
                        )
                    }
                    endMonth={
                        new Date(
                            Math.max(
                                selectedDate?.getFullYear() ?? currentYear,
                                currentYear + YEARS_AFTER,
                            ),
                            11,
                        )
                    }
                    disabled={
                        disabledDays.length > 0 ? disabledDays : undefined
                    }
                    components={{ Dropdown: CalendarDropdown }}
                />
            </PopoverContent>
        </Popover>
    );
}
