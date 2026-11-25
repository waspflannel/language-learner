import { Form, Head } from '@inertiajs/react';
import StudyController from '@/actions/App/Http/Controllers/Settings/StudyController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { SchedulerBanner } from '@/components/scheduler-banner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as editStudy } from '@/routes/study';
import type { SchedulingStatus } from '@/types/models';

type Props = {
    desiredRetention: number;
    scheduling: SchedulingStatus;
};

export default function Study({ desiredRetention, scheduling }: Props) {
    return (
        <>
            <Head title="Study settings" />

            <h1 className="sr-only">Study settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Scheduler"
                    description="Reviews are scheduled by an RWKV memory model that reads your whole review history, words and letters together."
                />

                <div className="flex items-center gap-3 sticker px-4 py-3">
                    <span
                        aria-hidden
                        className={
                            scheduling.online
                                ? 'size-4 rounded-full border-2 border-ink bg-mint'
                                : 'size-4 rounded-full border-2 border-ink bg-coral'
                        }
                    />
                    <p className="font-bold">
                        {scheduling.online
                            ? 'RWKV scheduler is running'
                            : 'RWKV scheduler is not reachable'}
                    </p>
                </div>

                <SchedulerBanner status={scheduling} />
            </div>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Desired retention"
                    description="The chance you still remember a card when it comes back. Higher means more reviews; 90% is a good default."
                />

                <Form
                    {...StudyController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="desired_retention">
                                    Desired retention (0.75 to 0.97)
                                </Label>
                                <Input
                                    id="desired_retention"
                                    name="desired_retention"
                                    type="number"
                                    min={0.75}
                                    max={0.97}
                                    step={0.01}
                                    defaultValue={desiredRetention}
                                    required
                                    className="mt-1 block w-full"
                                />
                                <InputError
                                    className="mt-2"
                                    message={errors.desired_retention}
                                />
                            </div>

                            <Button disabled={processing}>
                                Save retention
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Study.layout = {
    breadcrumbs: [
        {
            title: 'Study settings',
            href: editStudy(),
        },
    ],
};
