import { Search } from 'lucide-react';
import { Input } from '@/components/ui/input';

export function ListSearch({ value, onChange, label }: { value: string; onChange: (value: string) => void; label: string }) {
    return (
        <div className="relative">
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input type="search" value={value} onChange={(event) => onChange(event.target.value)} placeholder={`${label}…`} aria-label={label} className="pl-9" />
        </div>
    );
}
