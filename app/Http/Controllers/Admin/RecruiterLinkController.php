<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternshipContact;
use App\Models\Project;
use App\Models\RecruiterLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Liens recruteur : création, suivi des ouvertures et révocation. */
class RecruiterLinkController extends Controller
{
    public function index(): View
    {
        return view('admin.recruiter-links.index', [
            'links' => RecruiterLink::with('contact')->withCount('views')->withSum('views', 'duration')->latest()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $link = new RecruiterLink(['includes_cv' => true, 'is_active' => true]);
        if ($contact = InternshipContact::find($request->integer('contact'))) {
            $link->fill(['label' => $contact->company, 'internship_contact_id' => $contact->id]);
        }

        return $this->form($link);
    }

    public function store(Request $request): RedirectResponse
    {
        $link = RecruiterLink::create($this->validated($request));

        return redirect()->route('admin.recruiter-links.show', $link)->with('success', 'Lien créé : copiez-le et joignez-le à votre candidature.');
    }

    public function show(RecruiterLink $link): View
    {
        return view('admin.recruiter-links.show', ['link' => $link->load('contact', 'views')]);
    }

    public function edit(RecruiterLink $link): View
    {
        return $this->form($link);
    }

    public function update(Request $request, RecruiterLink $link): RedirectResponse
    {
        $link->update($this->validated($request));

        return redirect()->route('admin.recruiter-links.show', $link)->with('success', 'Lien mis à jour.');
    }

    public function destroy(RecruiterLink $link): RedirectResponse
    {
        $link->delete();

        return redirect()->route('admin.recruiter-links.index')->with('success', 'Lien supprimé : il ne fonctionne plus.');
    }

    private function form(RecruiterLink $link): View
    {
        return view('admin.recruiter-links.form', [
            'link'     => $link,
            'contacts' => InternshipContact::orderBy('company')->pluck('company', 'id'),
            'projects' => Project::whereIn('status', [Project::PUBLIC, Project::UNLISTED])->latestFirst()->pluck('title', 'id'),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label'                 => ['required', 'string', 'max:150'],
            'internship_contact_id' => ['nullable', 'integer', 'exists:internship_contacts,id'],
            'message'               => ['nullable', 'string', 'max:3000'],
            'project_ids'           => ['nullable', 'array', 'max:6'],
            'project_ids.*'         => ['integer', 'exists:projects,id'],
            'expires_at'            => ['nullable', 'date', 'after:today'],
        ]);

        return [
            ...$data,
            'project_ids' => array_values(array_map('intval', $data['project_ids'] ?? [])) ?: null,
            'expires_at'  => filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at'])->endOfDay() : null,
            'includes_cv' => $request->boolean('includes_cv'),
            'is_active'   => $request->boolean('is_active'),
        ];
    }
}
