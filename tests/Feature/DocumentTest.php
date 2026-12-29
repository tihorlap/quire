<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Support\EditorContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private const RICH = '{"type":"doc","content":[{"type":"heading","attrs":{"level":2},"content":[{"type":"text","text":"Plan"}]},{"type":"paragraph","content":[{"type":"text","text":"Ship "},{"type":"text","marks":[{"type":"bold"}],"text":"today"},{"type":"text","text":" please"}]}]}';

    public function test_formatting_and_spaces_survive_a_save_and_reopen(): void
    {
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/documents')->assertCreated()->assertJsonPath('data.title', 'Untitled document')->json('data.id');

        $this->patchJson("/api/documents/{$id}", ['title' => 'My plan', 'content' => self::RICH, 'version' => 1])
            ->assertOk()->assertJsonPath('data.version', 2);

        $this->getJson("/api/documents/{$id}")->assertOk()
            ->assertJsonPath('data.title', 'My plan')
            ->assertJsonPath('data.content', self::RICH)
            ->assertJsonPath('data.excerpt', 'Plan Ship today please');
    }

    public function test_an_older_version_cannot_overwrite_a_newer_one(): void
    {
        $document = $this->documentFor($owner = User::factory()->create());
        $this->actingAs($owner);

        $this->patchJson("/api/documents/{$document->id}", ['content' => self::RICH, 'version' => 1])->assertOk();
        $this->patchJson("/api/documents/{$document->id}", ['content' => EditorContent::EMPTY, 'version' => 1])
            ->assertConflict()->assertJsonPath('latest.version', 2);

        $this->assertSame(self::RICH, $document->refresh()->content);
    }

    public function test_renaming_does_not_conflict_with_someone_who_is_typing(): void
    {
        $document = $this->documentFor($owner = User::factory()->create());
        $this->actingAs($owner);

        $this->patchJson("/api/documents/{$document->id}", ['title' => 'New name'])->assertOk()->assertJsonPath('data.version', 1);
        $this->patchJson("/api/documents/{$document->id}", ['content' => self::RICH, 'version' => 1])->assertOk();
    }

    public function test_bad_input_is_refused(): void
    {
        $document = $this->documentFor($owner = User::factory()->create());
        $this->actingAs($owner);
        $url = "/api/documents/{$document->id}";

        $this->patchJson($url, ['title' => '  '])->assertJsonValidationErrors('title');
        $this->patchJson($url, ['content' => 'not json', 'version' => 1])->assertJsonValidationErrors('content');
        $this->patchJson($url, ['content' => '{"type":"doc","content":[{"type":"iframe"}]}', 'version' => 1])->assertJsonValidationErrors('content');
        $this->patchJson($url, ['content' => self::RICH])->assertJsonValidationErrors('version');
    }

    public function test_access_follows_the_role(): void
    {
        [$owner, $editor, $viewer, $stranger] = User::factory()->count(4)->create();
        $document = $this->documentFor($owner);
        $url = "/api/documents/{$document->id}";
        $this->actingAs($owner);
        $this->postJson("{$url}/shares", ['email' => $editor->email, 'role' => 'editor'])->assertCreated();
        $this->postJson("{$url}/shares", ['email' => $viewer->email, 'role' => 'viewer'])->assertCreated();

        $this->actingAs($editor);
        $this->patchJson($url, ['content' => self::RICH, 'version' => 1])->assertOk()->assertJsonPath('data.role', 'editor');
        $this->postJson("{$url}/shares", ['email' => $stranger->email, 'role' => 'viewer'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->actingAs($viewer);
        $this->getJson($url)->assertOk()->assertJsonPath('data.role', 'viewer')->assertJsonPath('data.shares', []);
        $this->patchJson($url, ['title' => 'Mine now'])->assertForbidden();

        // A stranger cannot even learn that the document exists.
        $this->actingAs($stranger);
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['title' => 'Mine now'])->assertNotFound();
        $this->getJson('/api/documents')->assertJsonCount(0, 'data');
    }

    public function test_role_changes_and_removal_take_effect_at_once(): void
    {
        [$owner, $guest] = User::factory()->count(2)->create();
        $document = $this->documentFor($owner);
        $url = "/api/documents/{$document->id}";

        $this->actingAs($owner)->postJson("{$url}/shares", ['email' => $guest->email, 'role' => 'editor'])->assertCreated();
        $this->postJson("{$url}/shares", ['email' => $guest->email, 'role' => 'viewer'])->assertOk();
        $this->assertSame(1, $document->shares()->count());
        $this->actingAs($guest)->patchJson($url, ['title' => 'X'])->assertForbidden();

        $this->actingAs($owner)->deleteJson("{$url}/shares/{$guest->id}")->assertOk();
        $this->actingAs($guest)->getJson($url)->assertNotFound();
    }

    public function test_sharing_input_is_checked(): void
    {
        $document = $this->documentFor($owner = User::factory()->create());
        $this->actingAs($owner);
        $url = "/api/documents/{$document->id}/shares";

        $this->postJson($url, ['email' => 'nobody@example.com', 'role' => 'viewer'])->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => $owner->email, 'role' => 'viewer'])->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => $owner->email, 'role' => 'admin'])->assertJsonValidationErrors('role');
    }

    public function test_list_shows_owned_and_shared_documents_without_their_content(): void
    {
        [$owner, $guest] = User::factory()->count(2)->create();
        $this->documentFor($guest);
        $this->documentFor($owner)->shares()->create(['user_id' => $guest->id, 'role' => 'viewer']);

        $response = $this->actingAs($guest)->getJson('/api/documents')->assertOk()->assertJsonCount(2, 'data');

        $this->assertEqualsCanonicalizing(['owner', 'viewer'], $response->json('data.*.role'));
        $this->assertArrayNotHasKey('content', $response->json('data.0'));
    }

    public function test_guests_get_nothing(): void
    {
        $document = $this->documentFor(User::factory()->create());

        $this->getJson('/api/documents')->assertUnauthorized();
        $this->get("/api/documents/{$document->id}")->assertUnauthorized();
        $this->getJson('/api/me')->assertOk()->assertJsonPath('user', null);
    }

    public function test_seeded_accounts_can_log_in(): void
    {
        $this->seed();

        $this->postJson('/api/login', ['email' => 'ben@example.com', 'password' => 'wrong'])->assertJsonValidationErrors('email');
        $this->postJson('/api/login', ['email' => 'ben@example.com', 'password' => 'password'])->assertOk()->assertJsonPath('user.name', 'Ben Carter');
        $this->getJson('/api/documents')->assertJsonCount(2, 'data');
    }

    private function documentFor(User $owner): Document
    {
        return Document::create(['owner_id' => $owner->id, 'title' => 'Draft'])->fresh();
    }
}
