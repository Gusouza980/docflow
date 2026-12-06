import { usePage } from '@inertiajs/vue3';

const humanize = (value) => String(value).replace(/[_.]/g, ' ').replace(/^./, (char) => char.toUpperCase());

/**
 * Reads the label registry the backend shares with every page (App\Support\Labels).
 * Never translate values in templates: ask here, or use the `*_label` the server sent.
 *
 *   const { label } = useLabels();
 *   label('priority', client.priority)  // "Alta"
 */
export function useLabels() {
    const page = usePage();

    function label(group, value) {
        if (value === null || value === undefined || value === '') {
            return '—';
        }

        return page.props.labels?.[group]?.[value] ?? humanize(value);
    }

    function options(group, { only = null, empty = null } = {}) {
        const entries = Object.entries(page.props.labels?.[group] ?? {})
            .filter(([value]) => only === null || only.includes(value))
            .map(([value, text]) => ({ value, label: text }));

        return empty ? [{ value: '', label: empty }, ...entries] : entries;
    }

    return { label, options };
}
