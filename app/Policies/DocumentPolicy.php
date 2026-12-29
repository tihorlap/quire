<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** The only place that decides who can do what with a document. */
class DocumentPolicy
{
    public function view(User $user, Document $document): Response
    {
        return $this->allowRoles($user, $document, ['owner', 'editor', 'viewer']);
    }

    public function update(User $user, Document $document): Response
    {
        return $this->allowRoles($user, $document, ['owner', 'editor']);
    }

    /** Sharing and deleting stay with the owner. */
    public function manage(User $user, Document $document): Response
    {
        return $this->allowRoles($user, $document, ['owner']);
    }

    /** @param  list<string>  $roles */
    private function allowRoles(User $user, Document $document, array $roles): Response
    {
        $role = $document->roleFor($user);

        // Without any access the document looks missing, so its existence is not revealed.
        if ($role === null) {
            return Response::denyAsNotFound();
        }

        return in_array($role, $roles, true)
            ? Response::allow()
            : Response::deny('You do not have permission to do this.');
    }
}
