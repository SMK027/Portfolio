<x-app-layout>
    <x-slot name="title">{{ $link->exists ? 'Modifier le lien' : 'Nouveau lien recruteur' }}</x-slot>
    <x-slot name="header">{{ $link->exists ? 'Modifier le lien : '.$link->label : 'Nouveau lien recruteur' }}</x-slot>

    <form method="POST" action="{{ $link->exists ? route('admin.recruiter-links.update', $link) : route('admin.recruiter-links.store') }}" class="space-y-6">
        @csrf
        @if ($link->exists) @method('PUT') @endif

        <x-admin.section title="Destinataire">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="label" label="Entreprise / destinataire" :value="$link->label" required maxlength="150" />
                <x-form.select name="internship_contact_id" label="Contact du suivi de stage" :options="$contacts" :value="$link->internship_contact_id" placeholder="— Aucun —" />
            </div>
            <x-form.textarea name="message" label="Message personnalisé" :value="$link->message" rows="5" maxlength="3000" help="Affiché en haut de la page (facultatif)." />
        </x-admin.section>

        <x-admin.section title="Contenu" description="Sans sélection, les trois derniers projets publics sont présentés.">
            <fieldset>
                <legend class="form-label">Projets phares (6 max.)</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($projects as $id => $title)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="project_ids[]" value="{{ $id }}" @checked(in_array($id, old('project_ids', $link->project_ids ?? []))) class="rounded border-slate-300 text-primary-600">
                            {{ $title }}
                        </label>
                    @endforeach
                </div>
                @error('project_ids')<p class="form-error">{{ $message }}</p>@enderror
            </fieldset>
            <x-form.checkbox name="includes_cv" label="Permettre le téléchargement du CV sans code" :checked="old('includes_cv', $link->includes_cv)" />
        </x-admin.section>

        <x-admin.section title="Validité">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="expires_at" type="date" label="Expire le" :value="$link->expires_at?->toDateString()" help="Facultatif." />
                <x-form.checkbox name="is_active" label="Lien actif" :checked="old('is_active', $link->is_active)" class="sm:pt-7" />
            </div>
        </x-admin.section>

        <x-admin.form-actions :cancel="$link->exists ? route('admin.recruiter-links.show', $link) : route('admin.recruiter-links.index')" />
    </form>
</x-app-layout>
