<?php

namespace App\Adapters\In\Http\Controllers;

use App\Application\ManageRoles;
use App\Core\InvalidPolicy;
use App\Core\Role;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final readonly class RoleController
{
    public function __construct(private ManageRoles $roles) {}

    public function index(Request $request): Response|View
    {
        $id = $request->user()->id;
        $data = $this->roles->export($id) + ['permissions' => $this->roles->catalog($id)];

        return $request->is('api/*') ? response()->json(['data' => $data]) : view('roles', $data);
    }

    public function save(Request $request, ?string $code = null): Response
    {
        $data = $request->validate([
            'code' => $code === null ? ['required', 'string'] : ['missing'],
            'name' => ['required', 'string'],
            'permissions' => [$request->is('api/*') ? 'present' : 'sometimes', 'array', 'list'],
        ]);
        $role = new Role($code ?? $data['code'], $data['name'], $data['permissions'] ?? []);
        $this->roles->save($request->user()->id, $role, $code === null);

        return $request->is('api/*')
            ? response()->json(['data' => $role->toArray()], $code === null ? 201 : 200)
            : to_route('roles.index')->with('status', 'Role disimpan.');
    }

    public function destroy(Request $request, string $code): Response
    {
        $this->roles->remove($request->user()->id, $code);

        return $request->is('api/*') ? response()->noContent() : to_route('roles.index')->with('status', 'Role dihapus.');
    }

    public function export(Request $request): Response
    {
        return response()->json($this->roles->export($request->user()->id), 200, [
            'Content-Disposition' => 'attachment; filename="roles.v1.json"',
        ], JSON_PRETTY_PRINT);
    }

    public function import(Request $request): Response
    {
        if ($request->is('api/*')) {
            $json = $request->getContent();
        } else {
            $request->validate(['document' => ['required', 'file', 'max:1024']]);
            $json = $request->file('document')->get();
        }
        if (strlen($json) > 1048576) {
            throw new InvalidPolicy('Ukuran JSON maksimal 1 MiB.');
        }
        try {
            $document = json_decode($json, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new InvalidPolicy('JSON tidak valid.');
        }
        if (! is_object($document) || ! is_array($document->roles ?? null)) {
            throw new InvalidPolicy('Dokumen role tidak valid.');
        }
        // Preserve the distinction between an empty JSON object and an empty list.
        $document->roles = array_map(fn ($row) => is_object($row) ? (array) $row : null, $document->roles);
        $this->roles->import($request->user()->id, (array) $document);

        return $request->is('api/*') ? response()->noContent() : to_route('roles.index')->with('status', 'Role diimpor.');
    }
}
