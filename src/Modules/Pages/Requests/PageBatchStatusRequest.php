<?php

namespace Tagler\Modules\Pages\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\BatchRequest;
use Tagler\Modules\Pages\Concerns\HasPublishSchedule;
use Tagler\Modules\Pages\Enums\PageStatusEnum;

class PageBatchStatusRequest extends BatchRequest
{
    use HasPublishSchedule;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['required', Rule::enum(PageStatusEnum::class)],
            'publish_date' => ['nullable', 'date_format:Y-m-d', Rule::requiredIf(fn (): bool => $this->isScheduled())],
            'publish_time' => ['nullable', 'date_format:H:i', Rule::requiredIf(fn (): bool => $this->isScheduled())],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->isScheduled()) {
                    $this->checkPublishInFuture($validator, __('pages.errors.publish_in_past'));
                }
            },
        ];
    }

    private function isScheduled(): bool
    {
        return $this->enum('status', PageStatusEnum::class) === PageStatusEnum::Scheduled;
    }
}
