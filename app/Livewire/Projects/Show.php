<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Models\ProjectNote;
use Livewire\Component;

class Show extends Component
{
    public Project $project;

    public bool $showNoteModal = false;

    public string $noteContent = '';

    public function mount(Project $project): void
    {
        $this->project = $project->load(['director.manager', 'manager', 'websites', 'clients']);
    }

    public function openNoteModal(): void
    {
        $this->noteContent = '';
        $this->showNoteModal = true;
        $this->resetErrorBag();
    }

    public function saveNote(): void
    {
        $this->validate([
            'noteContent' => 'required|string|min:2|max:5000',
        ]);

        ProjectNote::create([
            'project_id' => $this->project->id,
            'user_id' => auth()->id(),
            'content' => $this->noteContent,
        ]);

        $this->showNoteModal = false;
        $this->noteContent = '';

        // Dispatch to NotesSection to refresh the list of notes
        $this->dispatch('note-added')->to('projects.notes-section');

        session()->flash('message', 'Note successfully added.');
    }

    public function render()
    {
        $canPartners = config('features.partners') && auth()->user()->can('manage_partners');

        $links = $this->project->clients->map(fn ($c) => [
            'name' => $c->name,
            'main' => (int) $c->id === (int) $this->project->client_id,
            'model' => $canPartners ? \App\Services\Partners\PartnerModel::forLink($this->project, $c) : null,
            'rate' => $canPartners ? \App\Services\Partners\PartnerModel::percentRate($this->project, $c) : null,
        ]);

        return view('livewire.projects.show', [
            'links' => $links,
            'canPartners' => $canPartners,
            'clientPrice' => $canPartners
                ? app(\App\Services\Partners\ClientPricing::class)->forProject($this->project, $this->project->company_country, $this->project->director_country)
                : null,
        ]);
    }
}
