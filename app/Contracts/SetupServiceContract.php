<?php

namespace App\Contracts;

use App\Models\User;

interface SetupServiceContract
{
    /**
     * True as soon as the application has a user. The setup screen is then closed for good.
     */
    public function isCompleted(): bool;

    /**
     * Proves that the visitor of the setup screen can also reach the server. `tagler:setup:token` shows it.
     */
    public function token(): string;

    /**
     * The settings the setup screen asks for: the "General" tab of the settings page, with the same descriptors.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(): array;

    /**
     * Saves the settings and the modules, and creates the first user with the Admin role. All of it is saved, or nothing.
     *
     * @param  array<string, mixed>  $payload  The validated data of SetupRequest
     */
    public function complete(array $payload): User;
}
