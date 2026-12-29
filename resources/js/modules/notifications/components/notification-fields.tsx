import type { InertiaFormProps } from '@inertiajs/react';
import { useState } from 'react';
import type { SelectOption } from '@/components/searchable-list';
import { SearchableMultiList } from '@/components/searchable-multi-list';
import { SelectField } from '@/components/select-field';
import {
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/tailgrids/core/field';
import { Input } from '@/components/tailgrids/core/input';
import { TextArea } from '@/components/tailgrids/core/text-area';
import { TextField } from '@/components/tailgrids/core/text-field';
import { Toggle } from '@/components/tailgrids/core/toggle';
import { useSearch } from '@/hooks/use-search';
import { useTranslations } from '@/hooks/use-translations';
import { MediaPickerField } from '@/modules/media/picker';
import { PushPreview } from '@/modules/notifications/components/push-preview';
import { ErrorMessage } from '@/modules/pages/components/content-form-fields';
import { RichTextEditor } from '@/modules/pages/components/rich-text-editor';
import type { BodyFormatValue } from '@/modules/pages/components/rich-text-editor';
import { subscribersSearch } from '@/routes/notifications';
import {
    NotificationAudienceEnum,
    NotificationChannelEnum,
} from '@/types/generated';

type SubscriberOption = { id: number; label: string };

export type NotificationModel = {
    id: number | null;
    title: string;
    body: string | null;
    body_format: BodyFormatValue;
    push_text: string | null;
    url: string | null;
    image: string | null;
    channels: NotificationChannelEnum[];
    audience: NotificationAudienceEnum;
    subscribers: SubscriberOption[];
};

export type NotificationFormData = {
    title: string;
    body: string;
    body_format: BodyFormatValue;
    push_text: string;
    url: string;
    image: string | null;
    channels: NotificationChannelEnum[];
    audience: NotificationAudienceEnum;
    subscriber_ids: number[];
};

const PUSH_TEXT_LENGTH = 150;

const toOption = (subscriber: SubscriberOption): SelectOption => ({
    value: String(subscriber.id),
    label: subscriber.label,
});

/** The initial `useForm` data of a message. */
export function notificationFormData(
    model: NotificationModel,
): NotificationFormData {
    return {
        title: model.title,
        body: model.body ?? '',
        body_format: model.body_format,
        push_text: model.push_text ?? '',
        url: model.url ?? '',
        image: model.image,
        channels: model.channels,
        audience: model.audience,
        subscriber_ids: model.subscribers.map((subscriber) => subscriber.id),
    };
}

export function NotificationFields({
    form,
    subscribers,
}: {
    form: InertiaFormProps<NotificationFormData>;
    subscribers: SubscriberOption[];
}) {
    const t = useTranslations();
    const [picked, setPicked] = useState(() => subscribers.map(toOption));
    const { loadOptions } = useSearch<SubscriberOption>({
        route: subscribersSearch,
        toOption,
    });
    const { data, errors } = form;
    const hasEmail = data.channels.includes(NotificationChannelEnum.Email);
    const hasPush = data.channels.includes(NotificationChannelEnum.Push);

    return (
        <>
            <TextField
                value={data.title}
                onChange={(value) => form.setData('title', value)}
                invalid={Boolean(errors.title)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('notifications.title_field')}</FieldLabel>
                <Input className="w-full" maxLength={255} />
                <FieldDescription>
                    {t('notifications.title_help')}
                </FieldDescription>
                <FieldError>{errors.title}</FieldError>
            </TextField>

            <fieldset className="flex flex-col gap-2">
                <legend className="mb-2 text-sm font-medium text-title-50">
                    {t('notifications.channels')}
                </legend>
                {Object.values(NotificationChannelEnum).map((channel) => (
                    <Toggle
                        key={channel}
                        label={t(`notifications.channel_names.${channel}`)}
                        checked={data.channels.includes(channel)}
                        onChange={(event) =>
                            form.setData(
                                'channels',
                                Object.values(NotificationChannelEnum).filter(
                                    (item) =>
                                        item === channel
                                            ? event.target.checked
                                            : data.channels.includes(item),
                                ),
                            )
                        }
                    />
                ))}
                <ErrorMessage message={errors.channels} />
            </fieldset>

            {hasEmail && (
                <div className="flex flex-col gap-1.5">
                    <FieldLabel>{t('notifications.body')}</FieldLabel>
                    <RichTextEditor
                        value={data.body}
                        format={data.body_format}
                        onChange={(body, bodyFormat) =>
                            form.setData({
                                ...form.data,
                                body,
                                body_format: bodyFormat,
                            })
                        }
                        invalid={Boolean(errors.body)}
                    />
                    <ErrorMessage message={errors.body} />
                </div>
            )}

            {hasPush && (
                <div className="flex flex-col gap-4">
                    <TextField
                        value={data.push_text}
                        onChange={(value) => form.setData('push_text', value)}
                        invalid={Boolean(errors.push_text)}
                        className="flex w-full flex-col gap-1.5"
                    >
                        <FieldLabel>{t('notifications.push_text')}</FieldLabel>
                        <TextArea rows={2} maxLength={PUSH_TEXT_LENGTH} />
                        <FieldDescription>
                            {t('notifications.push_text_help')}{' '}
                            {data.push_text.length}/{PUSH_TEXT_LENGTH}
                        </FieldDescription>
                        <FieldError>{errors.push_text}</FieldError>
                    </TextField>
                    {(data.title !== '' || data.push_text !== '') && (
                        <PushPreview title={data.title} text={data.push_text} />
                    )}
                </div>
            )}

            <TextField
                type="url"
                value={data.url}
                onChange={(value) => form.setData('url', value)}
                invalid={Boolean(errors.url)}
                className="flex w-full flex-col gap-1.5"
            >
                <FieldLabel>{t('notifications.url')}</FieldLabel>
                <Input className="w-full" placeholder="https://" />
                <FieldDescription>
                    {t('notifications.url_help')}
                </FieldDescription>
                <FieldError>{errors.url}</FieldError>
            </TextField>

            <MediaPickerField
                label={t('notifications.image')}
                value={data.image}
                onChange={(uuid) => form.setData('image', uuid)}
                accept="image/*"
                error={errors.image}
                description={t('notifications.image_help')}
            />

            <SelectField
                label={t('notifications.audience')}
                value={data.audience}
                onChange={(value) =>
                    form.setData('audience', value as NotificationAudienceEnum)
                }
                options={Object.values(NotificationAudienceEnum).map(
                    (value) => ({
                        value,
                        label: t(`notifications.audiences.${value}`),
                    }),
                )}
            />

            {data.audience === NotificationAudienceEnum.Selected && (
                <div className="flex flex-col gap-1.5">
                    <FieldLabel htmlFor="notification-subscribers">
                        {t('subscribers.title')}
                    </FieldLabel>
                    <SearchableMultiList
                        inputId="notification-subscribers"
                        placeholder={t('common.search_placeholder')}
                        loadingMessage={t('common.loading')}
                        noOptionsMessage={t('common.no_options')}
                        loadOptions={loadOptions}
                        value={picked}
                        onChange={(options) => {
                            setPicked(options);
                            form.setData(
                                'subscriber_ids',
                                options.map((option) => Number(option.value)),
                            );
                        }}
                        hasError={Boolean(errors.subscriber_ids)}
                    />
                    <ErrorMessage message={errors.subscriber_ids} />
                </div>
            )}
        </>
    );
}
