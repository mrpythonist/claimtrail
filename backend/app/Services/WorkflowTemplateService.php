<?php

namespace App\Services;

use App\ClaimCategory;
use App\Models\Organization;
use App\Models\User;
use App\Models\Workflow;
use App\WorkflowTrigger;
use Illuminate\Validation\ValidationException;

/**
 * Built-in workflow templates (v2.1.2 expense recovery,
 * v3.0.0 regional, v3.1.0 segment).
 *
 * A template is a ready-made workflow, defined in
 * config/expense-workflows.php (one per charge category),
 * config/regional-workflows.php (one per region), or
 * config/segment-workflows.php (one per transportation
 * segment). Installing one creates an ordinary workflow the
 * organization can then edit, deactivate, or delete like any
 * other: the template is only a starting point. An
 * organization installs a template at most once while the
 * installed workflow stays active; deactivating or deleting
 * it frees the template to install again. The template_key on
 * the workflow records where it came from, so the list
 * endpoint can mark installed templates.
 */
class WorkflowTemplateService
{
    /**
     * Every built-in template, enriched with labels.
     *
     * @return array<int, array<string, mixed>>
     */
    public function templates(): array
    {
        $templates = [];

        foreach (config('expense-workflows', []) as $key => $template) {
            $templates[] = $this->present($key, $template, 'expense');
        }

        foreach (config('regional-workflows', []) as $key => $template) {
            $templates[] = $this->present($key, $template, 'regional');
        }

        foreach (config('segment-workflows', []) as $key => $template) {
            $templates[] = $this->present($key, $template, 'segment');
        }

        return $templates;
    }

    /**
     * Every segment template, enriched with labels.
     *
     * @return array<int, array<string, mixed>>
     */
    public function segmentTemplates(): array
    {
        $templates = [];

        foreach (config('segment-workflows', []) as $key => $template) {
            $templates[] = $this->present($key, $template, 'segment');
        }

        return $templates;
    }

    /**
     * Every regional template, enriched with labels.
     *
     * @return array<int, array<string, mixed>>
     */
    public function regionalTemplates(): array
    {
        $templates = [];

        foreach (config('regional-workflows', []) as $key => $template) {
            $templates[] = $this->present($key, $template, 'regional');
        }

        return $templates;
    }

    /**
     * One built-in template by key, enriched with labels, or
     * null when the key is unknown.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $key): ?array
    {
        $template = config('expense-workflows.'.$key);

        if (is_array($template)) {
            return $this->present($key, $template, 'expense');
        }

        $template = config('regional-workflows.'.$key);

        if (is_array($template)) {
            return $this->present($key, $template, 'regional');
        }

        $template = config('segment-workflows.'.$key);

        if (is_array($template)) {
            return $this->present($key, $template, 'segment');
        }

        return null;
    }

    /**
     * The raw template definition by key, or null.
     *
     * @return array<string, mixed>|null
     */
    public function definition(string $key): ?array
    {
        $template = config('expense-workflows.'.$key);

        if (is_array($template)) {
            return $template;
        }

        $template = config('regional-workflows.'.$key);

        if (is_array($template)) {
            return $template;
        }

        $template = config('segment-workflows.'.$key);

        return is_array($template) ? $template : null;
    }

    /**
     * Whether the organization already has an active workflow
     * installed from this template.
     */
    public function isInstalled(Organization $organization, string $key): bool
    {
        return Workflow::forOrganization($organization->getKey())
            ->where('template_key', $key)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Install a template as a workflow for the organization.
     *
     * The caller validates the template definition against the
     * workflow rules first (the controller does); this method
     * only enforces the install rules: the template must exist,
     * it must not already be installed and active, and its name
     * must not collide with an existing workflow name.
     *
     * @param  array<string, mixed>  $validated  the validated workflow definition
     *
     * @throws ValidationException
     */
    public function install(Organization $organization, string $key, User $actor, array $validated): Workflow
    {
        if ($this->definition($key) === null) {
            throw ValidationException::withMessages([
                'template' => 'Unknown workflow template: '.$key.'.',
            ]);
        }

        if ($this->isInstalled($organization, $key)) {
            throw ValidationException::withMessages([
                'template' => 'This template is already installed for this organization.',
            ]);
        }

        $nameCollision = Workflow::forOrganization($organization->getKey())
            ->where('name', $validated['name'])
            ->exists();

        if ($nameCollision) {
            throw ValidationException::withMessages([
                'name' => 'A workflow named "'.$validated['name'].'" already exists. Rename or delete it first.',
            ]);
        }

        return Workflow::create(array_merge($validated, [
            'organization_id' => $organization->getKey(),
            'template_key' => $key,
            'created_by' => $actor->getKey(),
            'updated_by' => $actor->getKey(),
        ]));
    }

    /**
     * The API shape for one template, with labels resolved.
     *
     * @param  array<string, mixed>  $template
     *
     * @return array<string, mixed>
     */
    protected function present(string $key, array $template, string $scope = 'expense'): array
    {
        $category = ClaimCategory::tryFrom((string) ($template['claim_category'] ?? ''));
        $trigger = WorkflowTrigger::tryFrom((string) ($template['trigger'] ?? ''));

        $presented = [
            'key' => $key,
            'name' => $template['name'],
            'description' => $template['description'],
            'scope' => $scope,
            'claim_category' => $template['claim_category'],
            'claim_category_label' => $category?->label() ?? $template['claim_category'],
            'trigger' => $template['trigger'],
            'trigger_label' => $trigger?->label() ?? $template['trigger'],
            'conditions' => $template['conditions'] ?? [],
            'steps' => $template['steps'] ?? [],
        ];

        // Regional templates carry the region they belong to
        // and the operational differences that make them
        // regional: the representative country, the currency
        // amounts are normally recorded in, and the notes
        // stating the evidence and notice window.
        if ($scope === 'regional') {
            $presented['region'] = $template['region'] ?? null;
            $presented['country'] = $template['country'] ?? null;
            $presented['currency'] = $template['currency'] ?? null;
            $presented['region_notes'] = $template['region_notes'] ?? null;
        }

        // Segment templates carry the segment they belong to
        // and the operational differences that make them
        // segment-specific: the evidence and notice window.
        if ($scope === 'segment') {
            $presented['segment'] = $template['segment'] ?? null;
            $presented['segment_notes'] = $template['segment_notes'] ?? null;
        }

        return $presented;
    }
}
