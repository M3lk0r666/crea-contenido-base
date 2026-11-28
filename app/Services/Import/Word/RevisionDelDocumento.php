<?php

namespace App\Services\Import\Word;

/** El resultado de revisar un .docx contra el contrato. */
class RevisionDelDocumento
{
    public function __construct(
        public readonly string $titulo,
        /** Si el título salió del estilo «Título» o del nombre del archivo. */
        public readonly bool $tituloPropio,
        /** @var array<int, Hallazgo> */
        public readonly array $hallazgos,
        /** @var array<int, array{nombre: string, paginas: array<int, array<string, mixed>>}> */
        public readonly array $arbol,
        /** @var array{total: int, distintas: int, aprovechables: int, descartadas: int} */
        public readonly array $imagenes,
    ) {}

    public function sirve(): bool
    {
        return $this->errores() === [];
    }

    /** @return array<int, Hallazgo> */
    public function errores(): array
    {
        return array_values(array_filter($this->hallazgos, fn (Hallazgo $h) => $h->impideImportar()));
    }

    /** @return array<int, Hallazgo> */
    public function deNivel(string $nivel): array
    {
        return array_values(array_filter($this->hallazgos, fn (Hallazgo $h) => $h->nivel === $nivel));
    }

    public function totalDePaginas(): int
    {
        return array_sum(array_map(fn (array $s) => count($s['paginas']), $this->arbol));
    }
}
