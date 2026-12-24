<?php

return [
    /*
     * The progress file, the newest export and the temporary files of an import.
     */
    'path' => storage_path('app/private/transfer'),

    /*
     * The largest zip the import page accepts. The `tagler:import` command has no limit.
     */
    'max_upload_megabytes' => (int) env('TRANSFER_MAX_UPLOAD_MEGABYTES', 2048),
];
