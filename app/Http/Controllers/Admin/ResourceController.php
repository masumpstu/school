<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Record;
use App\Support\Fields;
use App\Support\Perm;
use App\Support\Resources;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Generic CRUD engine for every simple module defined in App\Support\Resources. */
class ResourceController extends Controller
{
    protected function def(Request $request): array
    {
        $def = Resources::get((string) $request->route('resource'));
        abort_if(! $def, 404);
        return $def;
    }

    protected function query(array $def, Request $request)
    {
        $q = Record::for($def['table']);
        foreach ($def['fixed'] as $k => $v) {
            $q->where($k, $v);
        }
        if (! empty($def['scope'])) {
            ($def['scope'])($q, $request->user());
        }
        return $q;
    }

    public function index(Request $request)
    {
        $def = $this->def($request);
        $q = $this->query($def, $request);
        $fields = $def['fields'];

        if ($s = trim((string) $request->input('q'))) {
            $searchable = array_keys(array_filter($fields, fn ($f) => Fields::has($f, 'search')));
            $q->where(function ($w) use ($searchable, $s) {
                foreach ($searchable as $col) {
                    $w->orWhere($col, 'like', '%'.$s.'%');
                }
            });
        }
        foreach ($fields as $name => $f) {
            if (Fields::has($f, 'filter') && $request->filled('f_'.$name)) {
                $q->where($name, $request->input('f_'.$name));
            }
        }
        $dateField = collect($fields)->filter(fn ($f) => in_array(Fields::kind($f), ['date', 'datetime']) && Fields::has($f, 'list'))->keys()->first();
        if ($dateField && $request->filled('from')) {
            $q->whereDate($dateField, '>=', $request->input('from'));
        }
        if ($dateField && $request->filled('to')) {
            $q->whereDate($dateField, '<=', $request->input('to'));
        }

        $sort = $request->input('sort');
        if ($sort && (isset($fields[$sort]) || $sort === 'id')) {
            $q->orderBy($sort, $request->input('dir') === 'asc' ? 'asc' : 'desc');
        } else {
            $q->orderBy($def['order'][0], $def['order'][1]);
        }

        $columns = array_filter($fields, fn ($f) => Fields::has($f, 'list'));

        if ($request->filled('export')) {
            $rows = $q->limit(10000)->get();
            $maps = Fields::relationMaps($columns, $rows);
            if ($request->input('export') === 'excel') {
                $data = $rows->map(fn ($r) => array_map(fn ($n) => Fields::text($columns[$n], $r->{$n}, $maps, $n), array_keys($columns)))->all();
                return Xlsx::download(\Illuminate\Support\Str::slug($def['title']).'-'.date('Ymd').'.xlsx', array_map(fn ($f) => __($f['label']), array_values($columns)), $data);
            }
            return view('admin.resource.print', compact('def', 'rows', 'columns', 'maps'));
        }

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100], true) ? (int) $request->input('per_page') : 25;
        $rows = $q->paginate($perPage)->withQueryString();
        $maps = Fields::relationMaps($columns, $rows->items());
        $filters = [];
        foreach ($fields as $name => $f) {
            if (Fields::has($f, 'filter') && empty($f['ajax'])) {
                $filters[$name] = ['label' => $f['label'], 'options' => Fields::options($f, $name)];
            }
        }
        $user = $request->user();
        $can = [
            'create' => $def['create'] && Perm::allows($user, $def['perm'], 'create'),
            'edit' => $def['edit'] && Perm::allows($user, $def['perm'], 'edit'),
            'delete' => $def['delete'] && Perm::allows($user, $def['perm'], 'delete'),
        ];
        return view('admin.resource.index', compact('def', 'rows', 'columns', 'maps', 'filters', 'can', 'dateField'));
    }

    public function create(Request $request)
    {
        $def = $this->def($request);
        abort_unless($def['create'], 404);
        $row = null;
        return view('admin.resource.form', ['def' => $def, 'row' => $row, 'options' => $this->formOptions($def)]);
    }

    public function edit(Request $request, $resource, $id)
    {
        $def = $this->def($request);
        $row = $this->query($def, $request)->findOrFail($id);
        abort_if(isset($def['editable']) && ! ($def['editable'])($row), 403, __('This entry was created automatically and cannot be edited here.'));
        return view('admin.resource.form', ['def' => $def, 'row' => $row, 'options' => $this->formOptions($def)]);
    }

    protected function formOptions(array $def): array
    {
        $o = [];
        foreach ($def['fields'] as $name => $f) {
            if (in_array(Fields::kind($f), ['select', 'rel', 'fo'], true)) {
                $o[$name] = Fields::options($f, $name);
            }
        }
        return $o;
    }

    public function store(Request $request)
    {
        $def = $this->def($request);
        abort_unless($def['create'], 404);
        return $this->save($request, $def, null);
    }

    public function update(Request $request, $resource, $id)
    {
        $def = $this->def($request);
        $row = $this->query($def, $request)->findOrFail($id);
        abort_if(isset($def['editable']) && ! ($def['editable'])($row), 403);
        return $this->save($request, $def, $row);
    }

    protected function save(Request $request, array $def, $row)
    {
        $isUpdate = $row !== null;
        $validated = $request->validate(Fields::rules($def, $isUpdate), [], collect($def['fields'])->map(fn ($f) => __($f['label']))->all());
        $data = [];
        foreach ($def['fields'] as $name => $f) {
            if (Fields::has($f, $isUpdate ? 'noedit' : 'nocreate')) {
                continue;
            }
            $kind = Fields::kind($f);
            if ($kind === 'bool') {
                $data[$name] = $request->boolean($name);
            } elseif (in_array($kind, ['image', 'file'], true)) {
                if ($request->hasFile($name)) {
                    $data[$name] = store_upload($request->file($name), $def['key'], $kind === 'image' ? 'image' : 'any');
                } elseif ($request->boolean('remove_'.$name)) {
                    $data[$name] = null;
                }
            } elseif ($kind === 'password') {
                if (filled($validated[$name] ?? null)) {
                    $data[$name] = bcrypt($validated[$name]);
                }
            } else {
                $v = $validated[$name] ?? null;
                if ($v === null && ! (SchemaColumn::nullable($def['table'], $name))) {
                    $v = SchemaColumn::default($def['table'], $name);
                }
                $data[$name] = $v;
            }
        }
        foreach ($def['fixed'] as $k => $v) {
            $data[$k] = $v;
        }
        try {
            $saved = DB::transaction(function () use ($def, $data, $row, $request) {
                if (! empty($def['saving'])) {
                    $data = ($def['saving'])($data, $row, $request);
                }
                if ($row) {
                    $row->fill($data)->save();
                } else {
                    $row = Record::make($def['table'])->fill($data);
                    $row->save();
                }
                if (! empty($def['saved'])) {
                    ($def['saved'])($row, $request);
                }
                return $row;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        activity(($isUpdate ? 'Updated ' : 'Created ').$def['title'], '#'.$saved->id);
        $to = $request->input('_after') === 'new' ? t_url('r/'.$def['key'].'/create') : t_url('r/'.$def['key']);
        return redirect($to)->with('success', __(':item saved successfully.', ['item' => __($def['title'])]));
    }

    public function destroy(Request $request, $resource, $id)
    {
        $def = $this->def($request);
        abort_unless($def['delete'], 404);
        $row = $this->query($def, $request)->findOrFail($id);
        abort_if(isset($def['editable']) && ! ($def['editable'])($row), 403);
        try {
            $this->deleteRow($def, $row);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', __('This record is in use and cannot be deleted.'));
        }
        return back()->with('success', __('Deleted successfully.'));
    }

    public function bulkDestroy(Request $request)
    {
        $def = $this->def($request);
        $ids = array_filter((array) $request->input('ids'), 'is_numeric');
        $n = 0;
        $errors = [];
        foreach ($this->query($def, $request)->whereIn('id', $ids)->get() as $row) {
            try {
                if (isset($def['editable']) && ! ($def['editable'])($row)) {
                    continue;
                }
                $this->deleteRow($def, $row);
                $n++;
            } catch (\RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return back()->with($errors ? 'error' : 'success', __(':n item(s) deleted.', ['n' => $n]).($errors ? ' '.implode(' ', array_unique($errors)) : ''));
    }

    protected function deleteRow(array $def, $row): void
    {
        DB::transaction(function () use ($def, $row) {
            if (! empty($def['deleting'])) {
                ($def['deleting'])($row);
            }
            $row->delete();
            if (! empty($def['deleted'])) {
                ($def['deleted'])($row);
            }
        });
        activity('Deleted '.$def['title'], '#'.$row->id);
    }

    public function action(Request $request, $resource, $id, $action)
    {
        $def = $this->def($request);
        $a = $def['actions'][$action] ?? null;
        abort_if(! $a || empty($a['run']), 404);
        $row = $this->query($def, $request)->findOrFail($id);
        if (isset($a['when']) && ! ($a['when'])($row)) {
            return back()->with('error', __('This action is not available.'));
        }
        try {
            $msg = ($a['run'])($row);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', is_string($msg) ? $msg : __('Done.'));
    }

    /** JSON search used by remote selects: /lookup/{table}?q= */
    public function lookup(Request $request, $table)
    {
        $q = trim((string) $request->input('q'));
        $out = [];
        switch ($table) {
            case 'students':
                $rows = \App\Models\Student::with('enrollment.schoolClass', 'enrollment.section')
                    ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('name_bn', 'like', "%$q%")->orWhere('sid', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
                    ->where('status', 'active')->orderBy('name')->limit(20)->get();
                foreach ($rows as $s) {
                    $out[] = ['id' => $s->id, 'text' => $s->name.' ('.$s->sid.')', 'sub' => trim(($s->enrollment?->label() ?? '').' · '.__('Roll').': '.($s->enrollment?->roll ?? '-'))];
                }
                break;
            case 'employees':
                $rows = \App\Models\Employee::with('designation')
                    ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('emp_id', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
                    ->orderBy('name')->limit(20)->get();
                foreach ($rows as $e) {
                    $out[] = ['id' => $e->id, 'text' => $e->name.' ('.$e->emp_id.')', 'sub' => $e->designation?->name];
                }
                break;
            case 'guardians':
                $rows = \App\Models\Guardian::when($q, fn ($w) => $w->where(fn ($x) => $x->where('father_name', 'like', "%$q%")->orWhere('mother_name', 'like', "%$q%")->orWhere('guardian_name', 'like', "%$q%")->orWhere('father_phone', 'like', "%$q%")->orWhere('mother_phone', 'like', "%$q%")->orWhere('guardian_phone', 'like', "%$q%")))->limit(20)->get();
                foreach ($rows as $g) {
                    $out[] = ['id' => $g->id, 'text' => $g->displayName().' · '.$g->primaryPhone(), 'sub' => trim(($g->father_name ? __('Father').': '.$g->father_name : '').' '.($g->mother_name ? __('Mother').': '.$g->mother_name : ''))];
                }
                break;
            default:
                abort(404);
        }
        return response()->json($out);
    }
}
