<x-admin-layout :title="'Editar · '.$page->title" :breadcrumbs="[
    ['name' => $page->section->project->client->name, 'href' => route('admin.clients.show', $page->section->project->client->getRouteKey())],
    ['name' => $page->section->project->name, 'href' => route('admin.projects.show', $page->section->project->id)],
    ['name' => 'Contenido', 'href' => route('admin.projects.content', $page->section->project->id)],
    ['name' => $page->tituloDeMenu()],
]">
    {{-- El editor ocupa todo el alto disponible: sin tarjeta alrededor --}}
    <livewire:content.page-editor :page="$page" />

    <livewire:content.page-form />
    <livewire:content.historial-pagina :page="$page" />
    <livewire:content.comentarios-pagina :page="$page" />
    <livewire:content.capturas :page="$page" />
</x-admin-layout>
