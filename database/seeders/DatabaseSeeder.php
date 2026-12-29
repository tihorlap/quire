<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\User;
use App\Support\EditorContent;
use Illuminate\Database\Seeder;

/** Demo accounts for reviewers. Safe to run again: it never overwrites documents. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = collect(['Asha Rao', 'Ben Carter', 'Chen Li'])->mapWithKeys(function (string $name) {
            $key = strtolower(strtok($name, ' '));

            return [$key => User::firstOrCreate(['email' => "{$key}@example.com"], ['name' => $name, 'password' => 'password'])];
        });

        if (Document::exists()) {
            return;
        }

        $plan = $this->document($users['asha'], 'Launch plan', [
            $this->block('heading', 'Launch plan', ['level' => 1]),
            $this->block('paragraph', 'Ben can edit this document. Chen can only read it.'),
            $this->block('heading', 'Before launch', ['level' => 2]),
            ['type' => 'bulletList', 'content' => array_map(
                fn (string $text) => ['type' => 'listItem', 'content' => [$this->block('paragraph', $text)]],
                ['Finish the pricing page', 'Test sign-up on a phone', 'Write the announcement'],
            )],
        ]);
        $plan->shares()->createMany([
            ['user_id' => $users['ben']->id, 'role' => 'editor'],
            ['user_id' => $users['chen']->id, 'role' => 'viewer'],
        ]);

        $notes = $this->document($users['ben'], 'Interview notes', [
            $this->block('heading', 'Interview notes', ['level' => 1]),
            $this->block('paragraph', 'Ben owns this document and shared it with Asha as a viewer.'),
        ]);
        $notes->shares()->create(['user_id' => $users['asha']->id, 'role' => 'viewer']);
    }

    /** @param  list<array<string, mixed>>  $blocks */
    private function document(User $owner, string $title, array $blocks): Document
    {
        $content = json_encode(['type' => 'doc', 'content' => $blocks], JSON_THROW_ON_ERROR);

        return Document::create([
            'owner_id' => $owner->id,
            'updated_by' => $owner->id,
            'title' => $title,
            'content' => $content,
            'excerpt' => EditorContent::excerpt($content),
        ]);
    }

    /** @return array<string, mixed> */
    private function block(string $type, string $text, array $attrs = []): array
    {
        return ['type' => $type, ...($attrs ? ['attrs' => $attrs] : []), 'content' => [['type' => 'text', 'text' => $text]]];
    }
}
