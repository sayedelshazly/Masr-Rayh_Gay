import { Children, Fragment, isValidElement, useEffect, useId, useMemo, useRef, useState } from 'react';

/**
 * Themed dropdown that replaces the browser's native <select>.
 * Drop-in: same props (value, onChange, id, required, disabled, className, aria-label)
 * and the same <option> children. onChange receives { target: { value } } like a
 * native event, so existing handlers keep working unchanged.
 * tone="dark" (public site, navy + gold) or tone="light" (admin, sand + ink).
 */
function readOptions(children) {
    const out = [];
    const walk = (nodes) => {
        Children.forEach(nodes, (child) => {
            if (!isValidElement(child)) return;
            if (child.type === Fragment) return walk(child.props.children);
            if (child.type !== 'option') return;
            const text = Children.toArray(child.props.children).join('');
            out.push({
                value: String(child.props.value ?? text),
                label: text,
                disabled: !!child.props.disabled,
            });
        });
    };
    walk(children);
    return out;
}

const TONES = {
    dark: {
        panel: 'border-gold-500/40 bg-nile-950 text-sand-100 shadow-[0_18px_40px_-8px_rgba(0,0,0,0.65)]',
        active: 'bg-gold-500/15 text-gold-300',
        selected: 'text-gold-300',
        idle: 'text-sand-100/85',
        disabled: 'text-sand-100/30',
        chevron: 'text-gold-500',
        button: 'hover:border-gold-500/60',
        divider: 'border-sand-100/5',
    },
    light: {
        panel: 'border-gold/50 bg-white text-ink shadow-[0_18px_40px_-8px_rgba(11,31,46,0.25)]',
        active: 'bg-ivory text-lapis-deep',
        selected: 'text-gold-deep',
        idle: 'text-ink',
        disabled: 'text-ink/30',
        chevron: 'text-gold-deep',
        button: 'hover:border-gold',
        divider: 'border-sand/60',
    },
};

export default function Select({
    value,
    onChange,
    children,
    className = '',
    id,
    disabled = false,
    required = false,
    tone = 'dark',
    name,
    'aria-label': ariaLabel,
}) {
    const autoId = useId();
    const buttonId = id || `select-${autoId}`;
    const listId = `${buttonId}-list`;
    const options = useMemo(() => readOptions(children), [children]);
    const current = String(value ?? '');
    const selectedIndex = options.findIndex((o) => o.value === current);
    const selected = selectedIndex >= 0 ? options[selectedIndex] : null;
    const t = TONES[tone] || TONES.dark;

    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const [openUp, setOpenUp] = useState(false);
    const wrapRef = useRef(null);
    const buttonRef = useRef(null);
    const listRef = useRef(null);
    const typed = useRef({ text: '', at: 0 });

    const firstEnabled = (from, step) => {
        for (let i = from; i >= 0 && i < options.length; i += step) if (!options[i].disabled) return i;
        return -1;
    };

    const openList = () => {
        if (disabled) return;
        const rect = buttonRef.current?.getBoundingClientRect();
        if (rect) {
            const below = window.innerHeight - rect.bottom;
            setOpenUp(below < 260 && rect.top > below);
        }
        setActive(selectedIndex >= 0 ? selectedIndex : firstEnabled(0, 1));
        setOpen(true);
    };

    const choose = (index) => {
        const option = options[index];
        if (!option || option.disabled) return;
        setOpen(false);
        buttonRef.current?.focus();
        if (option.value !== current) onChange?.({ target: { value: option.value, name } });
    };

    useEffect(() => {
        if (!open) return undefined;
        const close = (event) => {
            if (!wrapRef.current?.contains(event.target)) setOpen(false);
        };
        document.addEventListener('pointerdown', close);
        return () => document.removeEventListener('pointerdown', close);
    }, [open]);

    useEffect(() => {
        if (!open || active < 0) return;
        listRef.current?.querySelector(`[data-index="${active}"]`)?.scrollIntoView({ block: 'nearest' });
    }, [open, active]);

    const move = (from, step) => {
        const next = firstEnabled(from + step, step);
        if (next >= 0) setActive(next);
    };

    const onKeyDown = (event) => {
        if (disabled) return;
        const key = event.key;
        if (!open) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key)) {
                event.preventDefault();
                openList();
            }
            return;
        }
        if (key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            setOpen(false);
        } else if (key === 'Tab') {
            setOpen(false);
        } else if (key === 'ArrowDown') {
            event.preventDefault();
            move(active, 1);
        } else if (key === 'ArrowUp') {
            event.preventDefault();
            move(active, -1);
        } else if (key === 'Home') {
            event.preventDefault();
            setActive(firstEnabled(0, 1));
        } else if (key === 'End') {
            event.preventDefault();
            setActive(firstEnabled(options.length - 1, -1));
        } else if (key === 'Enter' || key === ' ') {
            event.preventDefault();
            choose(active);
        } else if (key.length === 1) {
            const now = Date.now();
            typed.current.text = now - typed.current.at > 700 ? key.toLowerCase() : typed.current.text + key.toLowerCase();
            typed.current.at = now;
            const hit = options.findIndex((o) => !o.disabled && o.label.toLowerCase().startsWith(typed.current.text));
            if (hit >= 0) setActive(hit);
        }
    };

    return (
        <div ref={wrapRef} className={`relative ${open ? 'z-40' : ''}`}>
            <button
                ref={buttonRef}
                id={buttonId}
                type="button"
                role="combobox"
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-controls={listId}
                aria-label={ariaLabel}
                aria-required={required || undefined}
                disabled={disabled}
                onClick={() => (open ? setOpen(false) : openList())}
                onKeyDown={onKeyDown}
                className={`${className} ${t.button} flex items-center justify-between gap-3 text-start disabled:cursor-not-allowed disabled:opacity-60`}
            >
                <span className="min-w-0 flex-1 truncate">{selected ? selected.label : '\u00A0'}</span>
                <svg
                    aria-hidden="true"
                    viewBox="0 0 20 20"
                    className={`h-4 w-4 shrink-0 transition-transform duration-200 ${t.chevron} ${open ? 'rotate-180' : ''}`}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M5 7.5l5 5 5-5" />
                </svg>
            </button>
            {name && <input type="hidden" name={name} value={current} />}
            {open && (
                <ul
                    ref={listRef}
                    id={listId}
                    role="listbox"
                    aria-label={ariaLabel}
                    tabIndex={-1}
                    className={`absolute inset-x-0 z-50 max-h-64 overflow-y-auto overscroll-contain rounded-md border py-1 ${t.panel} ${
                        openUp ? 'bottom-full mb-1.5' : 'top-full mt-1.5'
                    }`}
                >
                    {options.map((option, index) => {
                        const isSelected = index === selectedIndex;
                        return (
                            <li
                                key={`${option.value}-${index}`}
                                role="option"
                                data-index={index}
                                aria-selected={isSelected}
                                aria-disabled={option.disabled || undefined}
                                onPointerEnter={() => !option.disabled && setActive(index)}
                                onClick={() => choose(index)}
                                className={`flex cursor-pointer items-center justify-between gap-3 border-b px-3.5 py-2.5 text-sm last:border-b-0 ${t.divider} ${
                                    option.disabled ? `cursor-not-allowed ${t.disabled}` : index === active ? t.active : isSelected ? t.selected : t.idle
                                } ${isSelected ? 'font-bold' : 'font-medium'}`}
                            >
                                <span className="min-w-0 flex-1">{option.label}</span>
                                {isSelected && (
                                    <svg aria-hidden="true" viewBox="0 0 20 20" className="h-4 w-4 shrink-0 text-gold-500" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                        <path d="M4.5 10.5l3.5 3.5 7.5-8" />
                                    </svg>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
