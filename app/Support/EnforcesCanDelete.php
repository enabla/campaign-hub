<?php

namespace App\Support;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Filament 5 decides whether a Delete button works from getDeleteAuthorizationResponse(),
 * which only reads model policies. This project has no policies, so an overridden
 * canDelete() was ignored. This trait makes the resource's own canDelete() the rule.
 */
trait EnforcesCanDelete
{
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::canDelete($record)
            ? Response::allow()
            : Response::deny('You are not allowed to delete this record.');
    }
}
