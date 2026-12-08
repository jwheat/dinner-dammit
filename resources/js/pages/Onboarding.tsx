import type { FormEvent } from 'react';
import { useEffect, useMemo } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { KeyRound, Sparkles } from 'lucide-react';
import { Wordmark } from '@/components/Wordmark';
import { Button } from '@/components/ui/Button';
import { Field, Select, TextInput } from '@/components/ui/Field';
import { FlashMessages } from '@/components/FlashMessages';
import { detectTimezone, listTimezones, timezoneLabel } from '@/lib/timezones';

export default function Onboarding() {
    const timezones = useMemo(() => listTimezones(), []);

    const { data, setData, post, processing, errors } = useForm({
        name: '',
        timezone: 'UTC',
    });

    useEffect(() => {
        const detected = detectTimezone();

        if (detected) {
            setData('timezone', detected);
        }
    }, []);

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/households');
    }

    return (
        <div className="min-h-dvh bg-background">
            <Head title="Set up your Kitchen" />

            <header className="px-4 py-6 sm:px-6">
                <Wordmark />
            </header>

            <main className="mx-auto w-full max-w-2xl px-4 pb-16 sm:px-6">
                <FlashMessages />

                <div className="mb-6">
                    <p className="text-xs font-semibold tracking-[0.16em] text-muted uppercase">
                        First things first
                    </p>
                    <h1 className="mt-2 text-3xl text-ink sm:text-4xl">
                        Build your Kitchen.
                    </h1>
                    <p className="mt-3 max-w-xl text-base leading-relaxed text-muted">
                        A Kitchen is where your household keeps its menu and
                        plans. Give it a name, confirm your timezone, and dinner
                        stops being a group project.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-2xl border border-linen bg-surface p-5 shadow-soft sm:p-6"
                    noValidate
                >
                    <Field
                        id="name"
                        label="Kitchen name"
                        error={errors.name}
                        hint="Household name, street name, or something with a little attitude."
                        required
                    >
                        <TextInput
                            id="name"
                            name="name"
                            autoFocus
                            placeholder="The Wheat Kitchen"
                            value={data.name}
                            error={errors.name}
                            hint="Household name, street name, or something with a little attitude."
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                        />
                    </Field>

                    <Field
                        id="timezone"
                        label="Timezone"
                        error={errors.timezone}
                        hint="Detected from your browser. Used for local meal dates."
                        required
                    >
                        <Select
                            id="timezone"
                            name="timezone"
                            value={data.timezone}
                            error={errors.timezone}
                            hint="Detected from your browser. Used for local meal dates."
                            onChange={(event) =>
                                setData('timezone', event.target.value)
                            }
                        >
                            {timezones.map((timezone) => (
                                <option key={timezone} value={timezone}>
                                    {timezoneLabel(timezone)}
                                </option>
                            ))}
                        </Select>
                    </Field>

                    <Button
                        type="submit"
                        size="lg"
                        className="w-full"
                        disabled={processing}
                    >
                        <Sparkles aria-hidden="true" className="size-4" />
                        {processing ? 'Opening the Kitchen…' : 'Open the Kitchen'}
                    </Button>
                </form>

                <div className="mt-5 flex items-start gap-3 rounded-xl border border-linen bg-linen/35 p-4 text-sm leading-relaxed text-muted">
                    <KeyRound
                        aria-hidden="true"
                        className="mt-0.5 size-4 shrink-0"
                    />
                    <p>
                        Already invited to someone else's Kitchen? Open the
                        invitation link from your email instead of creating one
                        here.
                    </p>
                </div>
            </main>
        </div>
    );
}
