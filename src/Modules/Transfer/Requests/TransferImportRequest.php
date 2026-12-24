<?php

namespace Tagler\Modules\Transfer\Requests;

/**
 * The import replaces the content of the CMS, so the user must confirm it.
 */
class TransferImportRequest extends TransferInspectRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'confirmed' => ['accepted']];
    }
}
