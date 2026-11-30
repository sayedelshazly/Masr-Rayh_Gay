import { usePage } from '@inertiajs/react';

/**
 * Starting values for the spam shield (see RejectSpam on the server).
 * Spread them into a form's initial data:
 *     useForm({ name: '', ...spamFields(usePage().props) })
 */
export function spamFields(props) {
    return { website: '', form_token: props.formToken ?? '' };
}

/**
 * The hidden "website" field. People never see it (it is moved far off
 * screen and skipped by the Tab key), but bots fill every field they
 * find, which gives them away. Render it once inside each public form:
 *     <SpamTrap value={data.website} onChange={(v) => setData('website', v)} />
 */
export default function SpamTrap({ value, onChange }) {
    return (
        <div aria-hidden="true" style={{ position: 'absolute', left: '-10000px', top: 'auto', width: 1, height: 1, overflow: 'hidden' }}>
            <label>
                Website
                <input
                    type="text"
                    name="website"
                    tabIndex={-1}
                    autoComplete="off"
                    value={value ?? ''}
                    onChange={(event) => onChange(event.target.value)}
                />
            </label>
        </div>
    );
}
