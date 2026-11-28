<x-admin-layout :title="'Contenido · '.$project->name" :breadcrumbs="[
    ['name' => 'Clientes', 'href' => route('admin.clients.index')],
    ['name' => $project->client->name, 'href' => route('admin.clients.show', $project->client->getRouteKey())],
    ['name' => $project->name, 'href' => route('admin.projects.show', $project->id)],
    ['name' => 'Contenido'],
]">
    <livewire:content.structure :project="$project" />

    @can('editContent', $project)
        <livewire:content.section-form />
        <livewire:content.category-form />
        <livewire:content.page-form />
        <livewire:content.traer-paginas :project="$project" />
        <livewire:content.etiquetas :project="$project" />
    @endcan
</x-admin-layout>
